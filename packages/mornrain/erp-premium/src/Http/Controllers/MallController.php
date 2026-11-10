<?php

namespace Mornrain\ErpPremium\Http\Controllers;

use Mornrain\ErpPremium\Models\MallCart;
use Mornrain\ErpPremium\Models\MallCoupon;
use Mornrain\ErpPremium\Models\MallOrder;
use Mornrain\ErpPremium\Models\MallProduct;
use Mornrain\ErpPremium\Models\MallPromotion;
use Mornrain\ErpPremium\Models\MallReview;
use App\Models\Product;
use App\Services\Audit\AuditService;
use Mornrain\ErpPremium\Services\Mall\MallService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * 商城（mall.view，仅管理员）
 *
 * 商品上架 / 商城前台 / 购物车 / 下单 / 支付回执 / 履约（发货·完成·取消·退款）。
 * 库存口径统一经 StockService（商城销售出库），与「库存变动唯一入口」约定一致。
 */
class MallController extends Controller
{
    public function __construct(private MallService $service) {}

    // ---------------- 商品上架（后台管理） ----------------
    public function products(Request $request)
    {
        $online = (string) $request->query('online', 'all');

        $list = MallProduct::with('product')
            ->when($online !== 'all', fn ($b) => $b->where('is_online', $online === 'online'))
            ->orderByDesc('is_online')
            ->orderByDesc('sort')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $totalStockValue = MallProduct::with('product')
            ->where('is_online', true)
            ->get()
            ->sum(fn (MallProduct $mp) => (float) ($mp->product?->stock ?? 0) * ($mp->price ?? 0));

        return view('mall.products', compact('list', 'online', 'totalStockValue'));
    }

    public function productCreate()
    {
        $products = Product::where('is_active', true)->orderBy('sku')->get(['id', 'sku', 'name', 'stock']);

        return view('mall.product-form', ['mp' => new MallProduct(), 'editing' => false, 'products' => $products]);
    }

    public function productStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id', 'unique:mall_products,product_id'],
            'name' => ['nullable', 'string', 'max:120'],
            'sku' => ['nullable', 'string', 'max:60'],
            'price' => ['required', 'numeric', 'min:0'],
            'original_price' => ['nullable', 'numeric', 'min:0'],
            'cover' => ['nullable', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_online' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'integer'],
        ]);

        $mp = $this->service->createProduct($request->user(), $data);

        app(AuditService::class)->log('mall.product_created', "上架商城商品 {$mp->name}", $mp);

        return redirect()->route('mall.products.index')->with('ok', "商品「{$mp->name}」已上架");
    }

    public function productShow(MallProduct $product)
    {
        $product->load(['product', 'cartItems', 'orderItems.order']);

        return view('mall.product-show', compact('product'));
    }

    public function productEdit(MallProduct $product)
    {
        $products = Product::where('is_active', true)->orderBy('sku')->get(['id', 'sku', 'name', 'stock']);

        return view('mall.product-form', ['mp' => $product, 'editing' => true, 'products' => $products]);
    }

    public function productUpdate(Request $request, MallProduct $product): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id', "unique:mall_products,product_id,{$product->id}"],
            'name' => ['nullable', 'string', 'max:120'],
            'sku' => ['nullable', 'string', 'max:60'],
            'price' => ['required', 'numeric', 'min:0'],
            'original_price' => ['nullable', 'numeric', 'min:0'],
            'cover' => ['nullable', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_online' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'integer'],
        ]);

        $this->service->updateProduct($product, $data);

        app(AuditService::class)->log('mall.product_updated', "修改商城商品 {$product->name}", $product);

        return redirect()->route('mall.products.index')->with('ok', "商品「{$product->name}」已保存");
    }

    public function productDestroy(MallProduct $product): RedirectResponse
    {
        $name = $product->name;
        try {
            $this->service->deleteProduct($product);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('mall.product_deleted', "下架商城商品 {$name}");

        return redirect()->route('mall.products.index')->with('ok', "商品「{$name}」已删除");
    }

    public function productToggle(MallProduct $product): RedirectResponse
    {
        $this->service->toggleOnline($product);

        app(AuditService::class)->log('mall.product_toggle', "切换上架状态 {$product->name}");

        return back()->with('ok', $product->is_online ? "「{$product->name}」已上架" : "「{$product->name}」已下架");
    }

    // ---------------- 商城前台（storefront） ----------------
    public function store(Request $request)
    {
        $keyword = (string) $request->query('q', '');

        $list = MallProduct::with('product')
            ->where('is_online', true)
            ->when($keyword !== '', fn ($b) => $b->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")->orWhere('sku', 'like', "%{$keyword}%");
            }))
            ->orderByDesc('sales_count')
            ->orderByDesc('sort')
            ->paginate(12)
            ->withQueryString();

        $cartCount = $this->service->cartCount($request->user());

        return view('mall.store', compact('list', 'keyword', 'cartCount'));
    }

    public function storeShow(MallProduct $product)
    {
        if (! $product->is_online) {
            return redirect()->route('mall.store')->with('err', '该商品已下架');
        }

        $reviews = $this->service->productReviews($product);
        $avgRating = $product->avgRating();
        $reviewCount = $product->reviewCount();

        return view('mall.store-show', compact('product', 'reviews', 'avgRating', 'reviewCount'));
    }

    // ---------------- 购物车 ----------------
    public function cart(Request $request)
    {
        $items = $this->service->getCart($request->user());
        $total = $this->service->cartTotal($request->user());

        return view('mall.cart', compact('items', 'total'));
    }

    public function cartAdd(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'mall_product_id' => ['required', 'exists:mall_products,id'],
            'qty' => ['nullable', 'integer', 'min:1'],
        ]);

        try {
            $this->service->addToCart($request->user(), (int) $data['mall_product_id'], (int) ($data['qty'] ?? 1));
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        return back()->with('ok', '已加入购物车');
    }

    public function cartUpdate(Request $request): RedirectResponse
    {
        $cartId = (int) $request->input('cart_id');
        $qty = (int) $request->input('qty', 1);

        $this->service->updateCartItem($cartId, $qty, $request->user());

        return back()->with('ok', '购物车已更新');
    }

    public function cartRemove(Request $request): RedirectResponse
    {
        $cartId = (int) $request->input('cart_id');

        $this->service->removeCartItem($cartId, $request->user());

        return back()->with('ok', '已移除');
    }

    // ---------------- 下单 / 支付 ----------------
    public function checkoutForm(Request $request)
    {
        $items = $this->service->getCart($request->user());
        if ($items->isEmpty()) {
            return redirect()->route('mall.cart')->with('err', '购物车为空');
        }
        $total = $this->service->cartTotal($request->user());
        $availableCoupons = $this->service->availableCoupons($request->user(), $total);
        $activePromotions = $this->service->activePromotions();

        return view('mall.checkout', compact('items', 'total', 'availableCoupons', 'activePromotions'));
    }

    public function checkout(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'contact_name' => ['required', 'string', 'max:60'],
            'contact_phone' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:500'],
            'coupon_id' => ['nullable', 'integer'],
        ]);

        try {
            $order = $this->service->checkout($request->user(), $data);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('mall.order_created', "创建商城订单 {$order->order_no}（¥{$order->total_amount}）", $order);

        return redirect()->route('mall.orders.show', $order)->with('ok', "下单成功，请完成支付");
    }

    public function orders(Request $request)
    {
        $status = (string) $request->query('status', 'all');

        $list = MallOrder::with('user')
            ->when($status !== 'all', fn ($b) => $b->where('status', $status))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('mall.orders', compact('list', 'status'));
    }

    public function orderShow(MallOrder $order)
    {
        $order->load(['user', 'items.mallProduct', 'items.product', 'reviews']);

        $reviewedIds = $order->reviews->pluck('mall_product_id')->all();
        $reviewableItems = $order->status === MallOrder::STATUS_COMPLETED
            ? $order->items->filter(fn ($item) => ! in_array($item->mall_product_id, $reviewedIds, true))
            : collect();

        return view('mall.order-show', compact('order', 'reviewedIds', 'reviewableItems'));
    }

    public function pay(Request $request, MallOrder $order): RedirectResponse
    {
        $data = $request->validate([
            'payment_method' => ['required', 'in:wechat,alipay,bank,cash'],
        ]);

        try {
            $this->service->payOrder($order, $data['payment_method']);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('mall.order_paid', "支付商城订单 {$order->order_no}（{$data['payment_method']}）", $order);

        return back()->with('ok', '支付成功，已生成支付回执');
    }

    public function ship(MallOrder $order): RedirectResponse
    {
        try {
            $this->service->shipOrder($order);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('mall.order_shipped', "发货商城订单 {$order->order_no}", $order);

        return back()->with('ok', '已发货');
    }

    public function complete(MallOrder $order): RedirectResponse
    {
        try {
            $this->service->completeOrder($order);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('mall.order_completed', "完成商城订单 {$order->order_no}", $order);

        return back()->with('ok', '订单已完成');
    }

    public function cancel(MallOrder $order): RedirectResponse
    {
        try {
            $this->service->cancelOrder($order);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('mall.order_cancelled', "取消商城订单 {$order->order_no}", $order);

        return back()->with('ok', '订单已取消');
    }

    public function refund(MallOrder $order): RedirectResponse
    {
        try {
            $this->service->refundOrder($order);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('mall.order_refunded', "退款商城订单 {$order->order_no}", $order);

        return back()->with('ok', '已退款，库存已回补');
    }

    // ---------------- 营销：优惠券 ----------------
    /** 领券中心（前台可领券 + 我的券） */
    public function coupons(Request $request)
    {
        $claimable = $this->service->claimableCoupons();
        $myCoupons = $this->service->myCoupons($request->user());
        $allTemplates = MallCoupon::orderByDesc('id')->get();

        return view('mall.coupons', compact('claimable', 'myCoupons', 'allTemplates'));
    }

    public function couponClaim(Request $request, MallCoupon $coupon): RedirectResponse
    {
        try {
            $this->service->claimCoupon($request->user(), $coupon->id);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('mall.coupon_claimed', "领取优惠券 {$coupon->code}", $coupon);

        return back()->with('ok', "优惠券「{$coupon->name}」领取成功");
    }

    /** 管理端创建券 */
    public function couponStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:mall_coupons,code'],
            'name' => ['required', 'string', 'max:80'],
            'type' => ['required', 'in:fixed,percent'],
            'value' => ['required', 'numeric', 'min:0.01'],
            'min_amount' => ['nullable', 'numeric', 'min:0'],
            'total' => ['nullable', 'integer', 'min:0'],
            'per_user_limit' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'status' => ['nullable', 'in:active,disabled'],
        ]);

        $coupon = $this->service->createCoupon($data);

        app(AuditService::class)->log('mall.coupon_created', "创建优惠券 {$coupon->code}", $coupon);

        return back()->with('ok', "优惠券「{$coupon->name}」已创建");
    }

    public function couponDestroy(MallCoupon $coupon): RedirectResponse
    {
        $name = $coupon->name;
        $coupon->delete();

        app(AuditService::class)->log('mall.coupon_deleted', "删除优惠券 {$name}");

        return back()->with('ok', "优惠券「{$name}」已删除");
    }

    // ---------------- 营销：促销活动 ----------------
    public function promotions()
    {
        $list = MallPromotion::orderByDesc('id')->paginate(15)->withQueryString();

        return view('mall.promotions', compact('list'));
    }

    public function promotionStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'type' => ['required', 'in:full_cut,percent_off'],
            'threshold' => ['required', 'numeric', 'min:0'],
            'value' => ['required', 'numeric', 'min:0.01'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'status' => ['nullable', 'in:active,disabled'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $promotion = MallPromotion::create($data);

        app(AuditService::class)->log('mall.promotion_created', "创建促销活动 {$promotion->name}", $promotion);

        return back()->with('ok', "促销活动「{$promotion->name}」已创建");
    }

    public function promotionToggle(MallPromotion $promotion): RedirectResponse
    {
        $promotion->update([
            'status' => $promotion->status === MallPromotion::STATUS_ACTIVE
                ? MallPromotion::STATUS_DISABLED
                : MallPromotion::STATUS_ACTIVE,
        ]);

        app(AuditService::class)->log('mall.promotion_toggle', "切换促销活动状态 {$promotion->name}", $promotion);

        return back()->with('ok', $promotion->status === MallPromotion::STATUS_ACTIVE ? '活动已启用' : '活动已停用');
    }

    public function promotionDestroy(MallPromotion $promotion): RedirectResponse
    {
        $name = $promotion->name;
        $promotion->delete();

        app(AuditService::class)->log('mall.promotion_deleted', "删除促销活动 {$name}");

        return back()->with('ok', "促销活动「{$name}」已删除");
    }

    // ---------------- 评价 ----------------
    public function reviews(Request $request)
    {
        $status = (string) $request->query('status', 'all');
        $list = $this->service->manageReviews($status);

        return view('mall.reviews', compact('list', 'status'));
    }

    /** 用户对已完成订单的商品发表评价 */
    public function reviewStore(Request $request, MallOrder $order): RedirectResponse
    {
        $data = $request->validate([
            'mall_product_id' => ['required', 'exists:mall_products,id'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'content' => ['nullable', 'string', 'max:1000'],
            'images' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $review = $this->service->reviewProduct($request->user(), $order, $data);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('mall.review_created', "评价商品 {$review->product?->name}", $review);

        return back()->with('ok', '评价已发布');
    }

    public function reviewToggle(MallReview $review): RedirectResponse
    {
        $this->service->toggleReview($review);

        app(AuditService::class)->log('mall.review_toggle', "切换评价显示状态 #{$review->id}", $review);

        return back()->with('ok', $review->status === MallReview::STATUS_VISIBLE ? '评价已恢复显示' : '评价已隐藏');
    }
}
