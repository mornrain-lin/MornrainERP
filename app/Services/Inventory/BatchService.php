<?php

namespace App\Services\Inventory;

use App\Models\BatchLot;
use App\Models\BatchMovement;
use App\Models\WarehouseStock;
use Illuminate\Support\Facades\DB;

/**
 * 批次追溯 / FEFO 发料（SAP MM 批次管理口径）
 *
 *  - 收货：按 PO 明细登记批次（batch_no、生产日期、效期）
 *  - 发料：FEFO（效期近 → 远）选批，扣减 remaining_qty 并记出库流水
 *  - 追溯：批次 → 采购单 → 供应商；批次 → 出库单，链路完整可查
 *  - 过期：效期早于今天置 expired
 */
class BatchService
{
    /** 收货登记批次（按采购单明细） */
    public function receive(array $data, ?int $userId = null): BatchLot
    {
        return DB::transaction(function () use ($data, $userId) {
            $batch = BatchLot::create([
                'batch_no' => $data['batch_no'],
                'product_id' => $data['product_id'],
                'supplier_id' => $data['supplier_id'] ?? null,
                'purchase_order_id' => $data['purchase_order_id'] ?? null,
                'received_qty' => $data['received_qty'],
                'remaining_qty' => $data['received_qty'],
                'production_date' => $data['production_date'] ?? null,
                'expiry_date' => $data['expiry_date'] ?? null,
                'status' => BatchLot::STATUS_ACTIVE,
                'remark' => $data['remark'] ?? null,
            ]);

            BatchMovement::create([
                'batch_id' => $batch->id,
                'movement_type' => BatchMovement::TYPE_IN,
                'quantity' => $data['received_qty'],
                'order_id' => $data['purchase_order_id'] ?? null,
                'user_id' => $userId,
                'occurred_at' => now(),
                'remark' => '采购收货',
            ]);

            if (! empty($data['warehouse_id'])) {
                $this->syncStock((int) $data['warehouse_id'], $batch->product_id, (int) $data['received_qty']);
            }

            return $batch->fresh(['product', 'supplier', 'movements']);
        });
    }

    /** FEFO 发料：跨批扣减，返回实际消耗的批次明细 */
    public function issue(int $productId, int $qty, ?int $orderId = null, ?int $warehouseId = null, ?int $userId = null): array
    {
        return DB::transaction(function () use ($productId, $qty, $orderId, $warehouseId, $userId) {
            $lots = BatchLot::fefoPick($productId, $qty);            $total = 0;
            $consumed = [];
            foreach ($lots as $lot) {
                if ($total >= $qty) {
                    break;
                }
                $take = min((int) $lot->remaining_qty, $qty - $total);
                $lot->update([
                    'remaining_qty' => (int) $lot->remaining_qty - $take,
                    'status' => $lot->remaining_qty - $take <= 0
                        ? BatchLot::STATUS_DEPLETED : BatchLot::STATUS_ACTIVE,
                ]);
                BatchMovement::create([
                    'batch_id' => $lot->id,
                    'movement_type' => BatchMovement::TYPE_OUT,
                    'quantity' => $take,
                    'order_id' => $orderId,
                    'user_id' => $userId,
                    'occurred_at' => now(),
                    'remark' => 'FEFO 发料',
                ]);
                $total += $take;
                $consumed[] = $lot->fresh();
            }

            if ($total < $qty) {
                throw new \RuntimeException("批次可用量不足：需 {$qty}，仅 {$total}");
            }

            if ($warehouseId) {
                $this->syncStock($warehouseId, $productId, -$qty);
            }

            return $consumed;
        });
    }

    /** 批次追溯：批次号 → 采购 → 供应商 → 领用去向 */
    public function trace(BatchLot $batch): array
    {
        return [
            'batch' => $batch->fresh(['product', 'supplier']),
            'purchase' => $batch->purchaseOrder()->first()?->fresh(['supplier']),
            'in' => $batch->movements()->where('movement_type', BatchMovement::TYPE_IN)->get(),
            'out' => $batch->movements()->where('movement_type', BatchMovement::TYPE_OUT)
                ->orderByDesc('occurred_at')->get(),
            'stock' => WarehouseStock::where('product_id', $batch->product_id)
                ->with('warehouse')->get(),
        ];
    }

    /** 效期巡检：过期批次置 expired */
    public function expireScan(): int
    {
        $affected = BatchLot::where('status', BatchLot::STATUS_ACTIVE)
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '<', now()->toDateString())
            ->update(['status' => BatchLot::STATUS_EXPIRED]);

        return $affected;
    }

    /** 批次总览（效期预警排序） */
    public function lots(string $status = ''): \Illuminate\Database\Eloquent\Collection
    {
        return BatchLot::with(['product', 'supplier'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderByRaw('expiry_date IS NULL')
            ->orderBy('expiry_date')
            ->orderByDesc('id')
            ->paginate(30);
    }

    protected function syncStock(int $warehouseId, int $productId, int $delta): void
    {
        $stock = WarehouseStock::firstOrCreate(
            ['warehouse_id' => $warehouseId, 'product_id' => $productId],
            ['warehouse_id' => $warehouseId, 'product_id' => $productId, 'stock' => 0, 'safety_stock' => 0],
        );
        $stock->stock = max(0, (int) $stock->stock + $delta);
        $stock->save();
    }
}
