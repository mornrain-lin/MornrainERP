<?php

namespace App\Services\Finance;

use App\Models\Bom;
use App\Models\CostVariance;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

/**
 * 标准成本核算服务
 *
 *  - 采购价格差异 = (实际单价 − 标准单价) × 实际数量（正 = 不利）
 *  - 领料用量差异 = (实际用量 − 标准用量) × 标准单价
 *  - 工单成本滚算：按 BOM 标准成本 × 完工数量得出完工成本，差异落表
 */
class CostingService
{
    /** 采购价格差异（按采购行实际价与标准成本比对） */
    public function recordPurchaseVariance(Product $product, float $actualQty, float $actualPrice, ?string $note = null): CostVariance
    {
        $standard = (float) $product->standard_cost;
        $variance = ($actualPrice - $standard) * $actualQty;

        return CostVariance::create([
            'variance_no' => $this->nextNo('CV'),
            'source_type' => 'purchase',
            'source_id' => 0,
            'product_id' => $product->id,
            'variance_type' => CostVariance::TYPE_PRICE,
            'standard_qty' => $actualQty,
            'actual_qty' => $actualQty,
            'standard_price' => $standard,
            'actual_price' => $actualPrice,
            'variance_amount' => $variance,
            'note' => $note,
        ]);
    }

    /** 领料用量差异（实际用量 vs BOM 标准用量 × 标准单价） */
    public function recordUsageVariance(Product $product, float $actualQty, float $standardQty, float $standardPrice, ?string $note = null): CostVariance
    {
        $variance = ($actualQty - $standardQty) * $standardPrice;

        return CostVariance::create([
            'variance_no' => $this->nextNo('CV'),
            'source_type' => 'mes_issue',
            'source_id' => 0,
            'product_id' => $product->id,
            'variance_type' => CostVariance::TYPE_USAGE,
            'standard_qty' => $standardQty,
            'actual_qty' => $actualQty,
            'standard_price' => $standardPrice,
            'actual_price' => $standardPrice,
            'variance_amount' => $variance,
            'note' => $note,
        ]);
    }

    /** 工单完工成本滚算：BOM 标准成本合计 × 完工数量 */
    public function rollupWorkOrderCost(Bom $bom, int $producedQty): array
    {
        $standardUnitCost = 0.0;
        foreach ($bom->items as $item) {
            $qty = (float) $item->qty_per * (1 + (float) $item->scrap_rate / 100);
            $standardUnitCost += $qty * (float) $item->material->standard_cost;
        }

        return [
            'bom_id' => $bom->id,
            'produced_qty' => $producedQty,
            'standard_unit_cost' => $standardUnitCost,
            'total_cost' => $standardUnitCost * $producedQty,
        ];
    }

    /** 差异汇总（按商品聚合不利差异） */
    public function varianceSummary(string $period = null): array
    {
        $q = CostVariance::query()->selectRaw('variance_type, COUNT(*) as cnt, COALESCE(SUM(variance_amount),0) as total')
            ->groupBy('variance_type');
        if ($period) {
            $q->whereMonth('created_at', (int) substr($period, 5, 2));
        }

        return $q->get()->mapWithKeys(fn ($r) => [$r->variance_type => ['cnt' => (int) $r->cnt, 'total' => (float) $r->total]])->all();
    }

    protected function nextNo(string $prefix): string
    {
        $last = CostVariance::where('variance_no', 'like', $prefix.'%')->orderByDesc('variance_no')->value('variance_no');

        return $prefix.date('Ymd').str_pad((int) substr($last ?? $prefix.'0', -4) + 1, 4, '0', STR_PAD_LEFT);
    }
}
