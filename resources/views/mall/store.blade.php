@extends('layouts.app')

@section('title', '商城前台')
@section('desc', '晨雨官方直营 · 精选好物')

@section('actions')
    <a class="btn" href="{{ route('mall.cart') }}">🛒 购物车（{{ $cartCount }}）</a>
@endsection

@section('content')
    <form method="get" class="filter-bar" style="margin-bottom:14px">
        <div class="field" style="flex:1">
            <label>搜索</label>
            <input type="text" name="q" value="{{ $keyword }}" placeholder="商品名 / SKU">
        </div>
        <button class="btn" type="submit">查询</button>
    </form>

    @if ($list->isEmpty())
        <div class="card"><div class="card-body"><div class="empty"><div class="big">🛍</div>暂无在售商品</div></div></div>
    @else
        <div class="store-grid">
            @foreach ($list as $mp)
                <div class="store-card">
                    <a href="{{ route('mall.store.show', $mp) }}" class="store-cover">{{ $mp->cover ?: '📦' }}</a>
                    <div class="store-body">
                        <a href="{{ route('mall.store.show', $mp) }}" class="store-name">{{ $mp->name }}</a>
                        <div class="store-meta">
                            @if ($mp->isPromo())
                                <span class="store-price up">¥{{ number_format($mp->price, 2) }}</span>
                                <span class="store-origin">¥{{ number_format($mp->original_price, 2) }}</span>
                                <span class="badge badge-warn">省 ¥{{ number_format($mp->savedAmount(), 2) }}</span>
                            @else
                                <span class="store-price up">¥{{ number_format($mp->price, 2) }}</span>
                            @endif
                        </div>
                        <div class="store-foot">
                            <span class="muted small">库存 {{ $mp->availableStock() }}</span>
                            <span class="muted small">已售 {{ $mp->sales_count }}</span>
                        </div>
                        <form method="post" action="{{ route('mall.cart.add') }}">
                            @csrf
                            <input type="hidden" name="mall_product_id" value="{{ $mp->id }}">
                            <button class="btn btn-primary btn-sm" type="submit">加入购物车</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
        <div style="margin-top:14px">{{ $list->links() }}</div>
    @endif
@endsection
