<?php

namespace Mornrain\ErpPremium\Services\Mes;

use Mornrain\ErpPremium\Models\MesMaterialIssue;
use Mornrain\ErpPremium\Models\MesOperation;
use Mornrain\ErpPremium\Models\MesQcRecord;
use Mornrain\ErpPremium\Models\MesWorkOrder;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\Inventory\StockService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * MES 制造执行服务
 *
 *  - 生产工单：草稿 → 待开工 → 生产中 → 已完成 / 已取消
 *  - 工序报工：逐道工序累计完成量，done_qty 达 planned_qty 自动标记完成
 *  - 生产领料 / 退料：经 StockService 唯一入口联动 products.stock（允许负库存）
 *  - 质检：记录抽检合格 / 不合格，可判定整体结果
 *  - 完工入库：完成时按 produced_qty 将成品入库（TYPE_MES_FINISH）
 */
class MesService
{
    public function __construct(private StockService $stock) {}

    public function createWorkOrder(User $user, array $data): MesWorkOrder
    {
        return DB::transaction(function () use ($user, $data) {
            $wo = MesWorkOrder::create([
                'work_no' => MesWorkOrder::nextNo(),
                'product_id' => $data['product_id'],
                'plan_qty' => $data['plan_qty'],
                'produced_qty' => 0,
                'status' => MesWorkOrder::STATUS_DRAFT,
                'priority' => $data['priority'] ?? MesWorkOrder::PRIORITY_NORMAL,
                'workshop' => $data['workshop'] ?? null,
                'start_at' => $data['start_at'] ?? null,
                'due_at' => $data['due_at'] ?? null,
                'remark' => $data['remark'] ?? null,
                'created_by' => $user->id,
            ]);

            $this->syncOperations($wo, $data['operations'] ?? []);

            return $wo;
        });
    }

    public function updateWorkOrder(MesWorkOrder $wo, array $data): MesWorkOrder
    {
        if (! $wo->isEditable()) {
            throw new RuntimeException('仅草稿 / 待开工状态可修改');
        }

        $wo->update([
            'product_id' => $data['product_id'],
            'plan_qty' => $data['plan_qty'],
            'priority' => $data['priority'] ?? $wo->priority,
            'workshop' => $data['workshop'] ?? null,
            'start_at' => $data['start_at'] ?? null,
            'due_at' => $data['due_at'] ?? null,
            'remark' => $data['remark'] ?? null,
        ]);

        $this->syncOperations($wo, $data['operations'] ?? []);

        return $wo;
    }

    /** 草稿 → 待开工 */
    public function submit(MesWorkOrder $wo): MesWorkOrder
    {
        if ($wo->status !== MesWorkOrder::STATUS_DRAFT) {
            throw new RuntimeException('仅草稿可提交开工');
        }
        if ($wo->plan_qty <= 0) {
            throw new RuntimeException('计划产量必须大于 0');
        }

        $wo->update(['status' => MesWorkOrder::STATUS_PENDING]);

        return $wo;
    }

    /** 待开工 → 生产中 */
    public function start(MesWorkOrder $wo): MesWorkOrder
    {
        if ($wo->status !== MesWorkOrder::STATUS_PENDING) {
            throw new RuntimeException('仅待开工可开工');
        }

        $wo->update([
            'status' => MesWorkOrder::STATUS_IN_PROGRESS,
            'started_at' => now(),
        ]);

        return $wo;
    }

    /** 生产中 → 已完成（按 produced_qty 入库成品） */
    public function complete(MesWorkOrder $wo, int $producedQty): MesWorkOrder
    {
        if ($wo->status !== MesWorkOrder::STATUS_IN_PROGRESS) {
            throw new RuntimeException('仅生产中的工单可完工');
        }
        if ($producedQty <= 0) {
            throw new RuntimeException('完工数量必须大于 0');
        }

        return DB::transaction(function () use ($wo, $producedQty) {
            $wo->produced_qty = $producedQty;
            $wo->status = MesWorkOrder::STATUS_COMPLETED;
            $wo->finished_at = now();
            $wo->save();

            // 成品入库：经验收的实际产量
            $this->stock->adjust(
                $wo->product,
                $producedQty,
                StockMovement::TYPE_MES_FINISH,
                "工单 {$wo->work_no} 完工入库",
                null,
                auth()->id(),
            );

            // 工序随工单整体标记完成
            foreach ($wo->operations as $op) {
                if ($op->status !== MesOperation::STATUS_DONE) {
                    $op->update([
                        'done_qty' => $op->planned_qty,
                        'status' => MesOperation::STATUS_DONE,
                        'finished_at' => now(),
                    ]);
                }
            }

            return $wo;
        });
    }

    /** 完工前撤回为生产中（可调整产量重新完工） */
    public function reopen(MesWorkOrder $wo): MesWorkOrder
    {
        if ($wo->status !== MesWorkOrder::STATUS_COMPLETED) {
            throw new RuntimeException('仅已完工工单可撤回');
        }

        return DB::transaction(function () use ($wo) {
            // 冲销已入库成品
            $this->stock->adjust(
                $wo->product,
                -1 * $wo->produced_qty,
                StockMovement::TYPE_MES_FINISH,
                "工单 {$wo->work_no} 撤回冲销",
                null,
                auth()->id(),
            );

            $wo->status = MesWorkOrder::STATUS_IN_PROGRESS;
            $wo->finished_at = null;
            $wo->save();

            return $wo;
        });
    }

    public function cancel(MesWorkOrder $wo): MesWorkOrder
    {
        if (in_array($wo->status, [MesWorkOrder::STATUS_COMPLETED, MesWorkOrder::STATUS_CANCELLED], true)) {
            throw new RuntimeException('已完工 / 已取消工单不可再取消');
        }

        $wo->update(['status' => MesWorkOrder::STATUS_CANCELLED]);

        return $wo;
    }

    /** 工序报工：累计完成量，达计划量自动完成 */
    public function reportOperation(MesOperation $op, int $doneQty, ?string $worker = null): MesOperation
    {
        if ($doneQty <= 0) {
            throw new RuntimeException('报工数量必须大于 0');
        }
        if ($op->workOrder->status !== MesWorkOrder::STATUS_IN_PROGRESS) {
            throw new RuntimeException('仅生产中的工单可报工');
        }

        return DB::transaction(function () use ($op, $doneQty, $worker) {
            $op->done_qty += $doneQty;
            $op->worker = $worker ?? $op->worker;

            if ($op->status === MesOperation::STATUS_PENDING) {
                $op->status = MesOperation::STATUS_DOING;
                $op->started_at = $op->started_at ?? now();
            }
            if ($op->planned_qty > 0 && $op->done_qty >= $op->planned_qty) {
                $op->status = MesOperation::STATUS_DONE;
                $op->finished_at = now();
            }
            $op->save();

            return $op;
        });
    }

    /** 生产领料：物料出库（允许负库存） */
    public function issueMaterial(MesWorkOrder $wo, int $productId, int $quantity, User $operator, ?string $remark = null): MesMaterialIssue
    {
        if ($quantity <= 0) {
            throw new RuntimeException('领料数量必须大于 0');
        }
        if (! in_array($wo->status, [MesWorkOrder::STATUS_PENDING, MesWorkOrder::STATUS_IN_PROGRESS], true)) {
            throw new RuntimeException('仅待开工 / 生产中的工单可领料');
        }

        return DB::transaction(function () use ($wo, $productId, $quantity, $operator, $remark) {
            $product = Product::findOrFail($productId);

            $issue = MesMaterialIssue::create([
                'work_order_id' => $wo->id,
                'product_id' => $productId,
                'type' => MesMaterialIssue::TYPE_ISSUE,
                'quantity' => $quantity,
                'operator_id' => $operator->id,
                'remark' => $remark,
            ]);

            $this->stock->adjust(
                $product,
                -1 * $quantity,
                StockMovement::TYPE_MES_ISSUE,
                "工单 {$wo->work_no} 领料 {$product->name}",
                null,
                $operator->id,
            );

            return $issue;
        });
    }

    /** 生产退料：物料回库 */
    public function returnMaterial(MesWorkOrder $wo, int $productId, int $quantity, User $operator, ?string $remark = null): MesMaterialIssue
    {
        if ($quantity <= 0) {
            throw new RuntimeException('退料数量必须大于 0');
        }

        return DB::transaction(function () use ($wo, $productId, $quantity, $operator, $remark) {
            $product = Product::findOrFail($productId);

            $return = MesMaterialIssue::create([
                'work_order_id' => $wo->id,
                'product_id' => $productId,
                'type' => MesMaterialIssue::TYPE_RETURN,
                'quantity' => $quantity,
                'operator_id' => $operator->id,
                'remark' => $remark,
            ]);

            $this->stock->adjust(
                $product,
                $quantity,
                StockMovement::TYPE_MES_RETURN,
                "工单 {$wo->work_no} 退料 {$product->name}",
                null,
                $operator->id,
            );

            return $return;
        });
    }

    /** 质检记录 */
    public function recordQc(MesWorkOrder $wo, array $data): MesQcRecord
    {
        if ($wo->status !== MesWorkOrder::STATUS_IN_PROGRESS) {
            throw new RuntimeException('仅生产中的工单可录入质检');
        }
        if ((int) $data['pass_qty'] + (int) $data['fail_qty'] !== (int) $data['checked_qty']) {
            throw new RuntimeException('合格 + 不合格 必须等于 抽检总数');
        }

        return MesQcRecord::create([
            'work_order_id' => $wo->id,
            'checked_qty' => $data['checked_qty'],
            'pass_qty' => $data['pass_qty'],
            'fail_qty' => $data['fail_qty'],
            'result' => $data['result'] ?? MesQcRecord::RESULT_PASS,
            'inspector' => $data['inspector'] ?? null,
            'remark' => $data['remark'] ?? null,
        ]);
    }

    /** 同步工序：以提交步骤重建（仅草稿/待开工允许） */
    private function syncOperations(MesWorkOrder $wo, array $steps): void
    {
        if (! $wo->isEditable()) {
            return;
        }

        $wo->operations()->delete();

        $stepNo = 1;
        foreach ($steps as $step) {
            $name = trim((string) ($step['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            MesOperation::create([
                'work_order_id' => $wo->id,
                'step_no' => $stepNo++,
                'name' => $name,
                'planned_qty' => (int) ($step['planned_qty'] ?? $wo->plan_qty),
                'done_qty' => 0,
                'status' => MesOperation::STATUS_PENDING,
            ]);
        }
    }
}
