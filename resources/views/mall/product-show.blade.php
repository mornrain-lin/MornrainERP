@extends('layouts.app')

@section('title', '商城商品详情')
@section('desc', $product->name)

@section('actions')
    <a class="btn" href="{{ route('mall.products.index') }}">← 返回</a>
    <a class="btn" href="{{ route('mall.products.edit', $product) }}">编辑</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-head"><h2 class="card-title">基础信息</h2></div>
        <div class="card-body">
            <div class="info-grid">
                <div><span class="muted">封面</span><div style="font-size:30px">{{ $product->cover ?: '📦' }}</div></div>
                <div><span class="muted">SKU</span><div class="mono">{{ $product->sku }}</div></div>
                <div><span class="muted">ERP 库存</span><div class="{{ $product->availableStock() <= 0 ? 'down' : '' }}">{{ $product->availableStock() }}</div></div>
                <div><span class="muted">商城价</span><div class="up">¥{{ number_format($product->price, 2) }}</div></div>
                <div><span class="muted">促销原价</span><div>{{ $product->original_price > 0 ? '¥'.number_format($product->original_price, 2) : '—' }}</div></div>
                <div><span class="muted">累计销量</span><div>{{ $product->sales_count }}</div></div>
                <div><span class="muted">状态</span><div>{!! $product->is_online ? '<span class="badge badge-success">在售</span>' : '<span class="badge badge-muted">下架</span>' !!}</div></div>
            </div>
            @if ($product->description)
                <div class="field" style="margin-top:12px"><span class="muted">描述</span><p style="margin:4px 0 0">{{ $product->description }}</p></div>
            @endif
        </div>
    </div>

    <div class="card" style="margin-top:14px">
        <div class="card-head"><h2 class="card-title">关联 ERP 商品</h2></div>
        <div class="card-body tight">
            @if ($product->product)
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>SKU</th><th>名称</th><th>库存</th><th>成本</th></tr></thead>
                        <tbody>
                            <tr><td class="mono">{{ $product->product->sku }}</td><td>{{ $product->product->name }}</td><td>{{ $product->product->stock }}</td><td>¥{{ number_format($product->product->cost_price, 2) }}</td></tr>
                        </tbody>
                    </table>
                </div>
            @else
                <div class="empty"><div class="big">🔗</div>关联商品已不存在</div>
            @endif
        </div>
    </div>

    <div class="card" style="margin-top:14px">
        <div class="card-head"><h2 class="card-title">商城订单（{{ $product->orderItems->count() }}）</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>订单号</th><th>数量</th><th>单价</th><th>小计</th><th>下单时间</th></tr></thead>
                    <tbody>
                    @forelse ($product->orderItems as $oi)
                        <tr>
                            <td class="mono">{{ $oi->order?->order_no }}</td>
                            <td>{{ $oi->qty }}</td>
                            <td>¥{{ number_format($oi->price, 2) }}</td>
                            <td>¥{{ number_format($oi->subtotal, 2) }}</td>
                            <td class="nowrap">{{ $oi->created_at?->format('Y-m-d H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="empty"><div class="big">🧾</div>暂无订单</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
