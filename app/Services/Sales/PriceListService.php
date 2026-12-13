<?php

namespace App\Services\Sales;

use App\Models\CustomerPriceItem;
use Illuminate\Support\Facades\DB;

/**
 * 客户价格清单（SAP 条件记录口径的轻量版）
 *
 *  - 阶梯价：同一客户同一商品多档 min_qty，取 ≤ 数量的最高档
 *  - 生效期校验：valid_from/valid_to 窗口外视为无效
 *  - 无清单时回退商品标准售价
 */
class PriceListService
{
    /** 命中价格：阶梯命中 → 清单价；未命中 → 商品价 */
    public function resolvePrice(float $qty, int $customerId, int $productId, ?float $fallback = null): float
    {
        $tier = CustomerPriceItem::resolve($qty, $customerId, $productId);
        if ($tier && $this->inWindow($tier)) {
            return (float) $tier->price;
        }

        return $fallback ?? (float) \App\Models\Product::find($productId)?->price ?? 0.0;
    }

    /** 维护阶梯（同客户同商品同档位覆盖） */
    public function upsertTier(int $customerId, int $productId, float $minQty, float $price, ?array $window = null): CustomerPriceItem
    {
        return DB::transaction(function () use ($customerId, $productId, $minQty, $price, $window) {
            $tier = CustomerPriceItem::where('customer_id', $customerId)
                ->where('product_id', $productId)
                ->where('min_qty', $minQty)
                ->first();
            if ($tier) {
                $tier->update([
                    'price' => $price,
                    'valid_from' => $window['valid_from'] ?? null,
                    'valid_to' => $window['valid_to'] ?? null,
                    'is_active' => true,
                ]);

                return $tier->fresh();
            }

            return CustomerPriceItem::create([
                'customer_id' => $customerId,
                'product_id' => $productId,
                'min_qty' => $minQty,
                'price' => $price,
                'valid_from' => $window['valid_from'] ?? null,
                'valid_to' => $window['valid_to'] ?? null,
                'is_active' => true,
            ]);
        });
    }

    /** 某客户全清单（按商品分组、阶梯升序） */
    public function listForCustomer(int $customerId): array
    {
        return CustomerPriceItem::where('customer_id', $customerId)
            ->where('is_active', true)
            ->orderBy('product_id')->orderBy('min_qty')
            ->get()
            ->groupBy('product_id')
            ->map(fn ($tiers, $productId) => [
                'product_id' => $productId,
                'tiers' => $tiers,
            ])->values();
    }

    private function inWindow(CustomerPriceItem $tier): bool
    {
        $now = now();
        if ($tier->valid_from && $now < $tier->valid_from) {
            return false;
        }
        if ($tier->valid_to && $now > $tier->valid_to) {
            return false;
        }

        return true;
    }
}
