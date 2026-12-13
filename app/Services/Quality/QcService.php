<?php

namespace App\Services\Quality;

use App\Models\QcInspection;
use App\Models\QcInspectionItem;
use Illuminate\Support\Facades\DB;

/**
 * 独立质检（IQC 来料检 / OQC 出货检）
 *
 *  - 判定：合格+不合格 必须等于抽检数；整体结果 pass/fail/conditional
 *  - 处置：release 放行 / return 退货 / conditional 让步接收；fail 不得 release
 *  - 一次合格率按已判定单统计
 */
class QcService
{
    public function createInspection(array $data, ?int $userId = null): QcInspection
    {
        return DB::transaction(function () use ($data, $userId) {
            $inspection = QcInspection::create([
                'inspection_no' => $this->nextInspectionNo(),
                'type' => $data['type'],
                'product_id' => $data['product_id'],
                'supplier_id' => $data['supplier_id'] ?? null,
                'purchase_order_id' => $data['purchase_order_id'] ?? null,
                'sale_order_id' => $data['sale_order_id'] ?? null,
                'sample_qty' => $data['sample_qty'],
                'result' => QcInspection::RESULT_PENDING,
                'disposition' => QcInspection::DISPOSITION_HOLD,
                'inspector' => $data['inspector'] ?? null,
                'user_id' => $userId,
                'remark' => $data['remark'] ?? null,
            ]);

            foreach ($data['items'] ?? [] as $item) {
                $inspection->items()->create([
                    'item_name' => $item['item_name'],
                    'standard' => $item['standard'] ?? null,
                    'result' => QcInspectionItem::RESULT_PENDING,
                    'remark' => $item['remark'] ?? null,
                ]);
            }

            return $inspection->fresh(['items']);
        });
    }

    /** 录入判定：明细结果与整体结果联动 */
    public function judge(QcInspection $inspection, array $data): QcInspection
    {
        return DB::transaction(function () use ($inspection, $data) {
            $pass = (int) $data['pass_qty'];
            $fail = (int) $data['fail_qty'];
            if ($pass + $fail !== (int) $inspection->sample_qty) {
                throw new \RuntimeException('合格 + 不合格 必须等于抽检总数');
            }

            foreach ($inspection->items as $item) {
                $itemResult = $data['item_result'][$item->id] ?? QcInspectionItem::RESULT_PASS;
                $item->update(['result' => $itemResult]);
            }

            $failItems = $inspection->items->where('result', QcInspectionItem::RESULT_FAIL)->count();
            $result = $data['result'] ?? (($fail > 0 || $failItems > 0) ? QcInspection::RESULT_FAIL : QcInspection::RESULT_PASS);

            $inspection->update([
                'pass_qty' => $pass,
                'fail_qty' => $fail,
                'result' => $result,
                'disposition' => $data['disposition'] ?? $this->defaultDisposition($result),
                'inspector' => $data['inspector'] ?? $inspection->inspector,
                'inspected_at' => now(),
            ]);

            return $inspection->fresh(['items']);
        });
    }

    /** 处置约束：fail 单不允许 release */
    public function setDisposition(QcInspection $inspection, string $disposition): QcInspection
    {
        if ($inspection->result === QcInspection::RESULT_FAIL && $disposition === QcInspection::DISPOSITION_RELEASE) {
            throw new \RuntimeException('不合格单不得直接放行，请走退货或让步接收');
        }
        $inspection->update(['disposition' => $disposition]);

        return $inspection->fresh();
    }

    private function defaultDisposition(string $result): string
    {
        return match ($result) {
            QcInspection::RESULT_PASS => QcInspection::DISPOSITION_RELEASE,
            QcInspection::RESULT_FAIL => QcInspection::DISPOSITION_RETURN,
            QcInspection::RESULT_CONDITIONAL => QcInspection::DISPOSITION_CONDITIONAL,
            default => QcInspection::DISPOSITION_HOLD,
        };
    }

    protected function nextInspectionNo(): string
    {
        $last = QcInspection::orderByDesc('inspection_no')->value('inspection_no');

        return 'QC'.date('Ymd').str_pad((int) substr($last ?? 'QC'.date('Ymd').'0000', -4) + 1, 4, '0', STR_PAD_LEFT);
    }
}
