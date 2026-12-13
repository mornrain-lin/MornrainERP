@extends('layouts.app')

@section('title', '商城订单详情')
@section('desc', $order->order_no)

@section('actions')
    <a class="btn" href="{{ route('mall.orders') }}">← 订单列表</a>
@endsection

@section('content')
    {{-- 支付回执 --}}
    @if (! $order->isPending())
        <div class="card receipt">
            <div class="receipt-head">
                <div class="receipt-logo">✓ 支付回执</div>
                <span class="badge badge-{{ $order->statusTone() }}">{{ $order->statusLabel() }}</span>
            </div>
            <div class="receipt-body">
                <div class="receipt-row"><span>订单号</span><b class="mono">{{ $order->order_no }}</b></div>
                <div class="receipt-row"><span>支付方式</span><b>@include('mall._pay_method', ['m' => $order->payment_method])</b></div>
                <div class="receipt-row"><span>支付时间</span><b>{{ $order->paid_at?->format('Y-m-d H:i:s') }}</b></div>
                <div class="receipt-row"><span>实付金额</span><b class="up">¥{{ number_format($order->total_amount, 2) }}</b></div>
            </div>
        </div>
    @endif

    <div class="two-col">
        <div>
            <div class="card">
                <div class="card-head"><h2 class="card-title">收货信息</h2></div>
                <div class="card-body">
                    <div class="info-grid">
                        <div><span class="muted">收货人</span><div>{{ $order->contact_name }}</div></div>
                        <div><span class="muted">联系电话</span><div>{{ $order->contact_phone }}</div></div>
                        <div style="grid-column:1/-1"><span class="muted">收货地址</span><div>{{ $order->address ?: '—' }}</div></div>
                        @if ($order->note)
                            <div style="grid-column:1/-1"><span class="muted">备注</span><div>{{ $order->note }}</div></div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="card" style="margin-top:14px">
                <div class="card-head"><h2 class="card-title">商品明细</h2></div>
                <div class="card-body tight">
                    <div class="table-wrap">
                        <table class="tbl">
                            <thead><tr><th>商品</th><th>单价</th><th>数量</th><th>小计</th></tr></thead>
                            <tbody>
                            @foreach ($order->items as $oi)
                                <tr>
                                    <td>{{ $oi->name }}</td>
                                    <td class="up">¥{{ number_format($oi->price, 2) }}</td>
                                    <td>{{ $oi->qty }}</td>
                                    <td class="up">¥{{ number_format($oi->subtotal, 2) }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                            <tfoot>
                                <tr><td colspan="3" class="right strong">小计</td><td class="up">¥{{ number_format($order->subtotal, 2) }}</td></tr>
                                @if ((float) $order->discount_amount > 0)
                                    <tr><td colspan="3" class="right">优惠{{ $order->promotion ? '（' . $order->promotion->name . '）' : '' }}</td><td class="down">-¥{{ number_format($order->discount_amount, 2) }}</td></tr>
                                @endif
                                <tr><td colspan="3" class="right strong">实付</td><td class="up strong">¥{{ number_format($order->total_amount, 2) }}</td></tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div>
            <div class="card">
                <div class="card-head"><h2 class="card-title">订单操作</h2></div>
                <div class="card-body">
                    @if ($order->isPending())
                        <p class="muted">订单待支付，请选择支付方式完成付款。</p>
                        <form method="post" action="{{ route('mall.orders.pay', $order) }}" style="margin-top:8px">
                            @csrf
                            <div class="field">
                                <label>支付方式</label>
                                <select name="payment_method">
                                    <option value="wechat">微信支付</option>
                                    <option value="alipay">支付宝</option>
                                    <option value="bank">银行转账</option>
                                    <option value="cash">货到付款</option>
                                </select>
                            </div>
                            <button class="btn btn-primary" type="submit">确认支付 ¥{{ number_format($order->total_amount, 2) }}</button>
                        </form>
                        <form method="post" action="{{ route('mall.orders.cancel', $order) }}" style="margin-top:10px" onsubmit="return confirm('确认取消该订单？')">
                            @csrf
                            <button class="btn btn-sm" type="submit">取消订单</button>
                        </form>
                    @else
                        <div class="info-grid">
                            <div><span class="muted">状态</span><div><span class="badge badge-{{ $order->statusTone() }}">{{ $order->statusLabel() }}</span></div></div>
                            <div><span class="muted">下单时间</span><div>{{ $order->created_at?->format('Y-m-d H:i') }}</div></div>
                            @if ($order->shipped_at)<div><span class="muted">发货时间</span><div>{{ $order->shipped_at?->format('Y-m-d H:i') }}</div></div>@endif
                            @if ($order->completed_at)<div><span class="muted">完成时间</span><div>{{ $order->completed_at?->format('Y-m-d H:i') }}</div></div>@endif
                        </div>

                        <div style="margin-top:12px;display:flex;flex-wrap:wrap;gap:8px">
                            @if ($order->status === \App\Models\MallOrder::STATUS_PAID)
                                <form method="post" action="{{ route('mall.orders.ship', $order) }}">@csrf<button class="btn btn-sm" type="submit">发货</button></form>
                                <form method="post" action="{{ route('mall.orders.complete', $order) }}">@csrf<button class="btn btn-sm" type="submit">完成</button></form>
                            @endif
                            @if ($order->status === \App\Models\MallOrder::STATUS_SHIPPED)
                                <form method="post" action="{{ route('mall.orders.complete', $order) }}">@csrf<button class="btn btn-sm" type="submit">完成</button></form>
                            @endif
                            @if (in_array($order->status, [\App\Models\MallOrder::STATUS_PAID, \App\Models\MallOrder::STATUS_SHIPPED, \App\Models\MallOrder::STATUS_COMPLETED], true))
                                <form method="post" action="{{ route('mall.orders.refund', $order) }}" onsubmit="return confirm('确认退款？库存将回补。')">@csrf<button class="btn btn-sm" type="submit">退款</button></form>
                            @endif
                            @if ($order->status === \App\Models\MallOrder::STATUS_PAID)
                                <form method="post" action="{{ route('mall.orders.cancel', $order) }}" onsubmit="return confirm('确认取消？已支付将退款回补库存。')">@csrf<button class="btn btn-sm" type="submit">取消并退款</button></form>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            @if (in_array($order->status, [\App\Models\MallOrder::STATUS_COMPLETED, \App\Models\MallOrder::STATUS_SHIPPED, \App\Models\MallOrder::STATUS_PAID], true) && $order->reviews->isEmpty())
                <div class="card" style="margin-top:14px">
                    <div class="card-head"><h2 class="card-title">商品评价</h2></div>
                    <div class="card-body">
                        <p class="muted small">订单完成后可对商品进行评分与评价。</p>
                        <form method="post" action="{{ route('mall.reviews.store', $order) }}" class="form-grid">
                            @csrf
                            @foreach ($order->items as $oi)
                                <div style="grid-column:1/-1;border-bottom:1px solid var(--line);padding-bottom:8px;margin-bottom:4px">
                                    <div class="muted small" style="margin-bottom:6px">{{ $oi->name }}</div>
                                    <div style="display:flex;gap:8px;flex-wrap:wrap">
                                        <div class="field" style="flex:0 0 160px"><label>评分</label>
                                            <select name="ratings[{{ $oi->mall_product_id }}]">
                                                @for ($i = 5; $i >= 1; $i--)
                                                    <option value="{{ $i }}" @selected($i === 5)>{{ $i }} 星</option>
                                                @endfor
                                            </select>
                                        </div>
                                        <div class="field" style="flex:1;min-width:220px"><label>评价内容</label>
                                            <input name="contents[{{ $oi->mall_product_id }}]" maxlength="500" placeholder="说说商品怎么样（选填）">
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                            <div class="field" style="align-self:end">
                                <button class="btn btn-primary" type="submit">提交评价</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
