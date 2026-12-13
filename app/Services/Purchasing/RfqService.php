<?php

namespace App\Services\Purchasing;

use App\Models\SupplierRfq;
use App\Models\SupplierRfqItem;
use Illuminate\Support\Facades\DB;

/**
 * 询价比价（供应商 RFQ）
 *
 *  - open → compared（比价）→ awarded（定标：中标方标记，其余 cancelled）
 *  - 比价口径：报价总价、单价、承诺交期三维
 *  - 定标约束：仅 open/compared 状态可定标，同单不可自中
 */
class RfqService
{
    public function createRfq(array $data, ?int $userId = null): SupplierRfq
    {
        return DB::transaction(function () use ($data, $userId) {
            $rfq = SupplierRfq::create([
                'rfq_no' => $this->nextRfqNo(),
                'supplier_id' => $data['supplier_id'],
                'title' => $data['title'],
                'expected_total' => $data['expected_total'] ?? 0,
                'status' => SupplierRfq::STATUS_OPEN,
                'user_id' => $userId,
                'remark' => $data['remark'] ?? null,
            ]);
            foreach ($data['items'] ?? [] as $item) {
                $rfq->items()->create([
                    'product_id' => $item['product_id'],
                    'qty' => $item['qty'],
                    'quoted_price' => $item['quoted_price'],
                    'delivery_days' => $item['delivery_days'] ?? null,
                    'remark' => $item['remark'] ?? null,
                ]);
            }

            return $rfq->fresh(['items']);
        });
    }

    /** 添加一轮报价（向同一供应商再询价追加明细，或新供应商另立新单） */
    public function addQuote(SupplierRfq $rfq, array $items): SupplierRfq
    {
        if ($rfq->status === SupplierRfq::STATUS_AWARDED || $rfq->status === SupplierRfq::STATUS_CANCELLED) {
            throw new \RuntimeException('已定标或已取消的询价单不可再报价');
        }
        foreach ($items as $item) {
            $rfq->items()->create([
                'product_id' => $item['product_id'],
                'qty' => $item['qty'],
                'quoted_price' => $item['quoted_price'],
                'delivery_days' => $item['delivery_days'] ?? null,
                'remark' => $item['remark'] ?? null,
            ]);
        }

        return $rfq->fresh(['items']);
    }

    /** 比价视图：各明细行跨供应商最低价（同 SKU 取最低 quoted_price） */
    public function compare(array $rfqs): array
    {
        $rows = [];
        foreach ($rfqs as $rfq) {
            foreach ($rfq->items as $item) {
                $key = $item->product_id;
                if (! isset($rows[$key])) {
                    $rows[$key] = [
                        'product_id' => $item->product_id,
                        'product_name' => $item->product?->name,
                        'sku' => $item->product?->sku,
                        'qty' => $item->qty,
                        'best_price' => (float) $item->quoted_price,
                        'best_rfq_id' => $rfq->id,
                        'best_supplier_name' => $rfq->supplier?->name,
                        'quotes' => [],
                    ];
                }
                $rows[$key]['quotes'][] = [
                    'rfq_id' => $rfq->id,
                    'supplier_name' => $rfq->supplier?->name,
                    'quoted_price' => (float) $item->quoted_price,
                    'delivery_days' => $item->delivery_days,
                    'rfq_total' => $rfq->quotedTotal(),
                ];
                if ((float) $item->quoted_price < $rows[$key]['best_price']) {
                    $rows[$key]['best_price'] = (float) $item->quoted_price;
                    $rows[$key]['best_rfq_id'] = $rfq->id;
                    $rows[$key]['best_supplier_name'] = $rfq->supplier?->name;
                }
            }
        }

        return array_values($rows);
    }

    /** 定标：中标 RFQ 标记 awarded，其余同题 RFQ cancelled */
    public function award(SupplierRfq $winner, ?int $userId = null): SupplierRfq
    {
        if (! in_array($winner->status, [SupplierRfq::STATUS_OPEN, SupplierRfq::STATUS_COMPARED], true)) {
            throw new \RuntimeException('仅 open / compared 状态可定标');
        }

        return DB::transaction(function () use ($winner, $userId) {
            $winner->update([
                'status' => SupplierRfq::STATUS_AWARDED,
                'awarded_rfq_id' => $winner->id,
            ]);
            SupplierRfq::where('rfq_no', 'like', 'RFQ'.date('Ymd').'%')
                ->where('id', '!=', $winner->id)
                ->whereIn('status', [SupplierRfq::STATUS_OPEN, SupplierRfq::STATUS_COMPARED])
                ->update(['status' => SupplierRfq::STATUS_CANCELLED]);

            return $winner->fresh(['items']);
        });
    }

    protected function nextRfqNo(): string
    {
        $last = SupplierRfq::orderByDesc('rfq_no')->value('rfq_no');

        return 'RFQ'.date('Ymd').str_pad((int) substr($last ?? 'RFQ'.date('Ymd').'0000', -4) + 1, 4, '0', STR_PAD_LEFT);
    }
}
