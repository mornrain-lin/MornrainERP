@extends('layouts.app')

@section('title', '商品详情')
@section('desc', $product->name)

@section('actions')
    <a class="btn" href="{{ route('mall.store') }}">← 商城</a>
    <a class="btn" href="{{ route('mall.cart') }}">🛒 购物车</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-body">
            <div class="store-detail">
                <div class="store-detail-cover">{{ $product->cover ?: '📦' }}</div>
                <div class="store-detail-info">
                    <h2 style="margin:0 0 6px">{{ $product->name }}</h2>
                    <div class="mono muted">{{ $product->sku }}</div>
                    <div class="store-meta" style="margin:12px 0">
                        @if ($product->isPromo())
                            <span class="store-price up" style="font-size:24px">¥{{ number_format($product->price, 2) }}</span>
                            <span class="store-origin">¥{{ number_format($product->original_price, 2) }}</span>
                            <span class="badge badge-warn">省 ¥{{ number_format($product->savedAmount(), 2) }}</span>
                        @else
                            <span class="store-price up" style="font-size:24px">¥{{ number_format($product->price, 2) }}</span>
                        @endif
                    </div>
                    <div class="muted" style="margin-bottom:6px">库存 {{ $product->availableStock() }} · 已售 {{ $product->sales_count }} · ⭐ {{ $avgRating }}（{{ $reviewCount }} 条评价）</div>
                    @if ($product->description)
                        <p style="margin:8px 0;color:var(--text)">{{ $product->description }}</p>
                    @endif
                    <form method="post" action="{{ route('mall.cart.add') }}" style="margin-top:10px">
                        @csrf
                        <input type="hidden" name="mall_product_id" value="{{ $product->id }}">
                        <div class="field" style="max-width:160px;display:inline-block;margin-right:8px">
                            <label>数量</label>
                            <input type="number" name="qty" value="1" min="1">
                        </div>
                        <button class="btn btn-primary" type="submit">加入购物车</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">商品评价（{{ $reviewCount }}）</h2></div>
        <div class="card-body">
            @forelse ($reviews as $r)
                <div style="padding:10px 0;border-bottom:1px solid var(--line)">
                    <div class="small">
                        <span class="up">{{ str_repeat('★', $r->rating) }}</span><span class="muted">{{ str_repeat('☆', 5 - $r->rating) }}</span>
                        <span style="margin-left:8px">{{ $r->user?->name ?: '匿名用户' }}</span>
                        <span class="muted" style="margin-left:8px">{{ $r->created_at?->format('Y-m-d H:i') }}</span>
                    </div>
                    <div style="margin-top:4px">{{ $r->content ?: '（无文字）' }}</div>
                </div>
            @empty
                <div class="empty"><div class="big">⭐</div>暂无评价，下单完成后可评价</div>
            @endforelse
        </div>
    </div>
@endsection
