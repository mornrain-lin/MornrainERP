<?php

namespace App\Services\Inventory;

use App\Models\Bom;
use App\Models\Product;
use App\Models\PurchaseRequisition;
use App\Models\PurchaseRequisitionItem;
use App\Models\WarehouseStock;
use Illuminate\Support\Facades\DB;

/**
 * MRP 物料需求计划
 *
 * 净需求 = 毛需求（独立需求 + 工单展开） − 现有库存 − 安全库存 − 已计划
 * 结果为正是缺料：生成/追加请购行（convert 走既有审批流）
 */
class MrpService
{
    /** 展开成品工单到物料毛需求（单层展开，递归防环） */
    public function explode(array $demands, int $depth = 0): array
    {
        if ($depth > 5) {
            return [];
        }
        $gross = [];
        foreach ($demands as $d) {
            $productId = is_array($d) ? ($d['product_id'] ?? $d[0]) : $d;
            $qty = is_array($d) ? ($d['qty'] ?? $d[1]) : 0;
            $gross[$productId] = ($gross[$productId] ?? 0) + $qty;

            $bom = Bom::where('product_id', $productId)->where('is_active', true)->first();
            if (! $bom) {
                continue;
            }
            foreach ($bom->items as $item) {
                $need = (float) $qty * (float) $item->qty_per * (1 + (float) $item->scrap_rate / 100);
                $exploded = $this->explode([[$item->material_product_id, $need]], $depth + 1);
                foreach ($exploded as $pid => $q) {
                    $gross[$pid] = ($gross[$pid] ?? 0) + $q;
                }
            }
        }

        return $gross;
    }

    /**
     * MRP 运算：汇总毛需求 → 减库存与安全库存 → 净需求落请购单
     *
     * @return array{proposed: array<int, array>, requisition_id: int|null}
     */
    public function run(array $independentDemands, ?int $userId = null): array
    {
        $gross = $this->explode($independentDemands);

        $proposed = [];
        foreach ($gross as $productId => $needQty) {
            $product = Product::find($productId);
            if (! $product) {
                continue;
            }
            $stock = (float) (WarehouseStock::where('product_id', $productId)->sum('stock') ?? 0);
            $safety = (float) $product->safety_stock;
            $net = $needQty - $stock - $safety;
            if ($net <= 0.005) {
                continue;
            }
            $proposed[] = [
                'product_id' => $productId,
                'sku' => $product->sku,
                'name' => $product->name,
                'gross' => $needQty,
                'stock' => $stock,
                'safety' => $safety,
                'net' => $net,
            ];
        }

        if (! $proposed) {
            return ['proposed' => [], 'requisition_id' => null];
        }

        return DB::transaction(function () use ($proposed, $userId) {
            $req = PurchaseRequisition::create([
                'requisition_no' => $this->nextReqNo(),
                'department' => 'MRP',
                'applicant_id' => $userId,
                'status' => PurchaseRequisition::STATUS_DRAFT,
                'created_by' => $userId,
                'remark' => 'MRP 自动生成',
            ]);
            foreach ($proposed as $p) {
                $product = Product::find($p['product_id']);
                $req->items()->create([
                    'product_id' => $p['product_id'],
                    'sku' => $product->sku,
                    'product_name' => $product->name,
                    'quantity' => (int) ceil($p['net']),
                    'unit_cost' => (float) $product->cost_price,
                ]);
            }

            return ['proposed' => $proposed, 'requisition_id' => $req->id];
        });
    }

    protected function nextReqNo(): string
    {
        $last = PurchaseRequisition::orderByDesc('requisition_no')->value('requisition_no');

        return 'MRP'.date('Ymd').str_pad((int) substr($last ?? 'MRP'.date('Ymd').'0000', -4) + 1, 4, '0', STR_PAD_LEFT);
    }
}
