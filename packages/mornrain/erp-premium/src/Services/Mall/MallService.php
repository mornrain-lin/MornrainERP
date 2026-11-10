<?php

namespace Mornrain\ErpPremium\Services\Mall;

use Mornrain\ErpPremium\Models\MallCart;
use Mornrain\ErpPremium\Models\MallCoupon;
use Mornrain\ErpPremium\Models\MallOrder;
use Mornrain\ErpPremium\Models\MallOrderItem;
use Mornrain\ErpPremium\Models\MallProduct;
use Mornrain\ErpPremium\Models\MallPromotion;
use Mornrain\ErpPremium\Models\MallReview;
use Mornrain\ErpPremium\Models\MallUserCoupon;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\Inventory\StockService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * 商城服务
 *
 *  - 商品上架：关联 ERP 商品，设置商城售价 / 促销原价 / 上下架
 *  - 购物车：按用户聚合，下单时转订单并清空购物车
 *  - 订单：pending → paid（扣库存）→ shipped → completed；已支付可取消 / 退款（回补库存）
 *
 * 库存口径：仅通过 StockService 调整 products.stock，新增 TYPE_MALL_OUT（商城销售出库），
 * 与「库存变动唯一入口」约定一致；退款走 TYPE_IN 回补。
 */
class MallService
{
    public function __construct(private StockService $stock) {}

    // ---------------- 商品上架 ----------------
    public function createProduct(User $user, array $data): MallProduct
    {
        $product = Product::findOrFail($data['product_id']);

        return MallProduct::create([
            'product_id' => $product->id,
            'name' => $data['name'] ?? $product->name,
            'sku' => $data['sku'] ?? $product->sku,
            'price' => $data['price'] ?? 0,
            'original_price' => $data['original_price'] ?? 0,
            'cover' => $data['cover'] ?? null,
            'description' => $data['description'] ?? null,
            'is_online' => (bool) ($data['is_online'] ?? false),
            'sort' => (int) ($data['sort'] ?? 0),
            'sales_count' => 0,
        ]);
    }

    public function updateProduct(MallProduct $mp, array $data): MallProduct
    {
        $mp->update($data);

        return $mp;
    }

    public function deleteProduct(MallProduct $mp): void
    {
        // 已产生订单的商品禁止删除，保证订单明细可追溯
        if ($mp->orderItems()->exists()) {
            throw new RuntimeException('该商品已有商城订单，无法删除');
        }

        $mp->delete();
    }

    public function toggleOnline(MallProduct $mp): MallProduct
    {
        $mp->update(['is_online' => ! $mp->is_online]);

        return $mp;
    }

    // ---------------- 购物车 ----------------
    public function addToCart(User $user, int $mallProductId, int $qty = 1): MallCart
    {
        $mp = MallProduct::findOrFail($mallProductId);
        if (! $mp->is_online) {
            throw new RuntimeException('该商品已下架，无法加入购物车');
        }

        $qty = max(1, $qty);

        $cart = MallCart::where('user_id', $user->id)
            ->where('mall_product_id', $mp->id)
            ->first();

        if ($cart) {
            $cart->increment('qty', $qty);

            return $cart->fresh();
        }

        return MallCart::create([
            'user_id' => $user->id,
            'mall_product_id' => $mp->id,
            'qty' => $qty,
        ]);
    }

    public function updateCartItem(int $cartId, int $qty, User $user): void
    {
        $cart = MallCart::where('user_id', $user->id)->findOrFail($cartId);
        $qty = max(1, $qty);
        $cart->update(['qty' => $qty]);
    }

    public function removeCartItem(int $cartId, User $user): void
    {
        MallCart::where('user_id', $user->id)->whereKey($cartId)->delete();
    }

    /** 当前购物车（含商品与实时小计） */
    public function getCart(User $user)
    {
        return MallCart::with('mallProduct.product')
            ->where('user_id', $user->id)
            ->orderBy('id')
            ->get();
    }

    public function cartCount(User $user): int
    {
        return (int) MallCart::where('user_id', $user->id)->sum('qty');
    }

    public function cartTotal(User $user): float
    {
        return round($this->getCart($user)->sum(fn (MallCart $c) => $c->subtotal()), 2);
    }

    // ---------------- 下单 ----------------
    /** 从购物车生成订单（不减库存，待支付；库存扣减发生在支付环节） */
    public function checkout(User $user, array $data): MallOrder
    {
        return DB::transaction(function () use ($user, $data) {
            $items = MallCart::with('mallProduct.product')
                ->where('user_id', $user->id)
                ->get();

            if ($items->isEmpty()) {
                throw new RuntimeException('购物车为空，无法下单');
            }

            $orderItems = [];
            $total = 0;

            foreach ($items as $cart) {
                $mp = $cart->mallProduct;
                if (! $mp || ! $mp->is_online) {
                    continue;
                }
                $subtotal = round((float) $mp->price * $cart->qty, 2);
                $total += $subtotal;

                $orderItems[] = new MallOrderItem([
                    'mall_product_id' => $mp->id,
                    'product_id' => $mp->product_id,
                    'name' => $mp->name,
                    'price' => $mp->price,
                    'qty' => $cart->qty,
                    'subtotal' => $subtotal,
                ]);
            }

            if (empty($orderItems)) {
                throw new RuntimeException('购物车中没有可结算的上架商品');
            }

            // ---- 营销优惠：用户券 与 全场活动 取优惠更大者，不叠加 ----
            $promotion = $this->bestPromotion($total);
            $promotionDiscount = $promotion ? $promotion->discountFor($total) : 0;

            $coupon = null;
            $couponDiscount = 0;
            $couponId = $data['coupon_id'] ?? null;
            if ($couponId) {
                $coupon = MallUserCoupon::with('coupon')
                    ->where('user_id', $user->id)
                    ->whereKey((int) $couponId)
                    ->first();
                if (! $coupon || ! $coupon->isUsable()) {
                    throw new RuntimeException('所选优惠券不可用或已失效');
                }
                if ((float) $coupon->coupon->min_amount > $total) {
                    throw new RuntimeException('所选优惠券未达到使用门槛');
                }
                $couponDiscount = $coupon->coupon->discountFor($total);
            }

            if ($couponDiscount >= $promotionDiscount) {
                $discount = $couponDiscount;
                $usedCoupon = $coupon;
            } else {
                $discount = $promotionDiscount;
                $usedCoupon = null;
            }
            $discount = round($discount, 2);

            $order = MallOrder::create([
                'order_no' => MallOrder::nextNo(),
                'user_id' => $user->id,
                'contact_name' => $data['contact_name'],
                'contact_phone' => $data['contact_phone'],
                'address' => $data['address'] ?? null,
                'note' => $data['note'] ?? null,
                'total_amount' => round(max(0, $total - $discount), 2),
                'discount_amount' => $discount,
                'coupon_id' => $usedCoupon?->id ?? null,
                'coupon_name' => $usedCoupon?->coupon?->name ?? null,
                'status' => MallOrder::STATUS_PENDING,
            ]);

            $order->items()->saveMany($orderItems);

            // 核销优惠券
            if ($usedCoupon) {
                $usedCoupon->update([
                    'status' => MallUserCoupon::STATUS_USED,
                    'order_id' => $order->id,
                    'used_at' => now(),
                ]);
            }

            // 清空购物车
            MallCart::where('user_id', $user->id)->delete();

            return $order;
        });
    }

    // ---------------- 营销：优惠券 ----------------
    /** 前台可领取的券（启用 + 未过期 + 未领完） */
    public function claimableCoupons(): \Illuminate\Support\Collection
    {
        return MallCoupon::where('status', MallCoupon::STATUS_ACTIVE)
            ->get()
            ->filter(fn (MallCoupon $c) => $c->isClaimable())
            ->values();
    }

    public function claimCoupon(User $user, int $couponId): MallUserCoupon
    {
        return DB::transaction(function () use ($user, $couponId) {
            $coupon = MallCoupon::whereKey($couponId)->lockForUpdate()->first();
            if (! $coupon || ! $coupon->isClaimable()) {
                throw new RuntimeException('优惠券不存在或已领完 / 失效');
            }

            $already = MallUserCoupon::where('user_id', $user->id)
                ->where('coupon_id', $coupon->id)
                ->count();
            if ($already >= $coupon->per_user_limit) {
                throw new RuntimeException('该券每人限领 ' . $coupon->per_user_limit . ' 张');
            }

            $coupon->increment('claimed_count');

            return MallUserCoupon::create([
                'user_id' => $user->id,
                'coupon_id' => $coupon->id,
                'claimed_at' => now(),
                'status' => MallUserCoupon::STATUS_AVAILABLE,
            ]);
        });
    }

    /** 我的券（含模板，标记是否可用） */
    public function myCoupons(User $user)
    {
        return MallUserCoupon::with('coupon')
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->get();
    }

    /** 下单时可用的券（按优惠额降序） */
    public function availableCoupons(User $user, float $amount)
    {
        return MallUserCoupon::with('coupon')
            ->where('user_id', $user->id)
            ->where('status', MallUserCoupon::STATUS_AVAILABLE)
            ->get()
            ->filter(fn (MallUserCoupon $uc) => $uc->isUsable()
                && (float) $uc->coupon->min_amount <= $amount)
            ->sortByDesc(fn (MallUserCoupon $uc) => $uc->coupon->discountFor($amount))
            ->values();
    }

    /** 管理端创建券模板 */
    public function createCoupon(array $data): MallCoupon
    {
        $data['type'] = $data['type'] ?? MallCoupon::TYPE_FIXED;
        $data['status'] = $data['status'] ?? MallCoupon::STATUS_ACTIVE;
        $data['claimed_count'] = 0;
        $data['per_user_limit'] = (int) ($data['per_user_limit'] ?? 1);
        $data['total'] = (int) ($data['total'] ?? 0);

        return MallCoupon::create($data);
    }

    // ---------------- 营销：促销活动 ----------------
    public function activePromotions()
    {
        return MallPromotion::where('status', MallPromotion::STATUS_ACTIVE)
            ->get()
            ->filter(fn (MallPromotion $p) => $p->isActive())
            ->values();
    }

    /** 当前最优惠的活动 */
    public function bestPromotion(float $amount): ?MallPromotion
    {
        $best = null;
        $bestDiscount = 0;

        foreach ($this->activePromotions() as $promotion) {
            $d = $promotion->discountFor($amount);
            if ($d > $bestDiscount) {
                $bestDiscount = $d;
                $best = $promotion;
            }
        }

        return $best;
    }

    // ---------------- 评价 ----------------
    /** 订单已完成且属于该用户，对订单内某商品发表评价 */
    public function reviewProduct(User $user, MallOrder $order, array $data): MallReview
    {
        if ($order->user_id !== $user->id) {
            throw new RuntimeException('只能评价自己的订单');
        }
        if ($order->status !== MallOrder::STATUS_COMPLETED) {
            throw new RuntimeException('订单完成后才能评价');
        }

        $product = MallProduct::find($data['mall_product_id']);
        if (! $product) {
            throw new RuntimeException('商品不存在');
        }

        $belongsToOrder = $order->items()
            ->where('mall_product_id', $product->id)
            ->exists();
        if (! $belongsToOrder) {
            throw new RuntimeException('该商品不在此订单中');
        }

        $already = MallReview::where('order_id', $order->id)
            ->where('mall_product_id', $product->id)
            ->exists();
        if ($already) {
            throw new RuntimeException('该商品已评价');
        }

        return MallReview::create([
            'mall_product_id' => $product->id,
            'user_id' => $user->id,
            'order_id' => $order->id,
            'rating' => max(1, min(5, (int) $data['rating'])),
            'content' => $data['content'] ?? null,
            'images' => $data['images'] ?? null,
            'status' => MallReview::STATUS_VISIBLE,
        ]);
    }

    /** 商品前台可见评价（含用户） */
    public function productReviews(MallProduct $product)
    {
        return $product->visibleReviews()->with('user')->orderByDesc('id')->get();
    }

    /** 管理端评价列表 */
    public function manageReviews(string $status = 'all')
    {
        return MallReview::with(['product', 'user', 'order'])
            ->when($status !== 'all', fn ($b) => $b->where('status', $status))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();
    }

    public function toggleReview(MallReview $review): MallReview
    {
        $review->update([
            'status' => $review->status === MallReview::STATUS_VISIBLE
                ? MallReview::STATUS_HIDDEN
                : MallReview::STATUS_VISIBLE,
        ]);

        return $review;
    }

    /** 退款 / 取消已支付订单时返还核销的优惠券 */
    protected function releaseCoupon(MallOrder $order): void
    {
        if (! $order->coupon_id) {
            return;
        }

        MallUserCoupon::where('id', $order->coupon_id)
            ->where('status', MallUserCoupon::STATUS_USED)
            ->update([
                'status' => MallUserCoupon::STATUS_AVAILABLE,
                'order_id' => null,
                'used_at' => null,
            ]);
    }

    // ---------------- 支付 / 履约 ----------------
    /** 支付：pending → paid，扣减库存（StockService 唯一入口），累计销量 */
    public function payOrder(MallOrder $order, string $method): MallOrder
    {
        if ($order->status !== MallOrder::STATUS_PENDING) {
            throw new RuntimeException('仅待支付订单可支付');
        }

        return DB::transaction(function () use ($order, $method) {
            foreach ($order->items as $item) {
                $product = Product::find($item->product_id);
                if ($product) {
                    $this->stock->adjust(
                        $product,
                        -1 * $item->qty,
                        StockMovement::TYPE_MALL_OUT,
                        "商城订单 {$order->order_no} 销售出库",
                        null,
                        $order->user_id,
                    );
                }
                if ($item->mall_product_id) {
                    MallProduct::whereKey($item->mall_product_id)->increment('sales_count', $item->qty);
                }
            }

            $order->update([
                'status' => MallOrder::STATUS_PAID,
                'payment_method' => $method,
                'paid_at' => now(),
            ]);

            return $order;
        });
    }

    /** 发货：paid → shipped */
    public function shipOrder(MallOrder $order): MallOrder
    {
        if ($order->status !== MallOrder::STATUS_PAID) {
            throw new RuntimeException('仅已支付订单可发货');
        }

        $order->update(['status' => MallOrder::STATUS_SHIPPED, 'shipped_at' => now()]);

        return $order;
    }

    /** 完成：shipped → completed */
    public function completeOrder(MallOrder $order): MallOrder
    {
        if (! in_array($order->status, [MallOrder::STATUS_PAID, MallOrder::STATUS_SHIPPED], true)) {
            throw new RuntimeException('仅已支付 / 已发货订单可完成');
        }

        $order->update(['status' => MallOrder::STATUS_COMPLETED, 'completed_at' => now()]);

        return $order;
    }

    /** 取消：pending 直接作废；已支付则退款回补库存 */
    public function cancelOrder(MallOrder $order): MallOrder
    {
        if (! in_array($order->status, [MallOrder::STATUS_PENDING, MallOrder::STATUS_PAID], true)) {
            throw new RuntimeException('当前状态不可取消');
        }

        return DB::transaction(function () use ($order) {
            if ($order->status === MallOrder::STATUS_PAID) {
                $this->refundStock($order);
            }

            $this->releaseCoupon($order);

            $order->update(['status' => MallOrder::STATUS_CANCELLED]);

            return $order;
        });
    }

    /** 退款：paid/shipped/completed → refunded，回补库存并冲减销量 */
    public function refundOrder(MallOrder $order): MallOrder
    {
        if (! in_array($order->status, [
            MallOrder::STATUS_PAID, MallOrder::STATUS_SHIPPED, MallOrder::STATUS_COMPLETED,
        ], true)) {
            throw new RuntimeException('仅已支付 / 已发货 / 已完成订单可退款');
        }

        return DB::transaction(function () use ($order) {
            $this->refundStock($order);
            $this->releaseCoupon($order);

            $order->update(['status' => MallOrder::STATUS_REFUNDED]);

            return $order;
        });
    }

    /** 回补库存（退款 / 取消已支付订单共用） */
    protected function refundStock(MallOrder $order): void
    {
        foreach ($order->items as $item) {
            $product = Product::find($item->product_id);
            if ($product) {
                $this->stock->adjust(
                    $product,
                    $item->qty,
                    StockMovement::TYPE_IN,
                    "商城订单 {$order->order_no} 退款回补",
                    null,
                    $order->user_id,
                );
            }
            if ($item->mall_product_id) {
                MallProduct::whereKey($item->mall_product_id)
                    ->where('sales_count', '>=', $item->qty)
                    ->decrement('sales_count', $item->qty);
            }
        }
    }
}
