@extends('layouts.app')

@section('title', '购物车')
@section('desc', '确认商品与数量后下单结算')

@section('actions')
    <a class="btn" href="{{ route('mall.store') }}">← 继续逛</a>
@endsection

@section('content')
    @if ($items->isEmpty())
        <div class="card"><div class="card-body"><div class="empty"><div class="big">🛒</div>购物车还是空的</div></div></div>
    @else
        <div class="card">
            <div class="card-head"><h2 class="card-title">购物车（{{ $items->count() }} 项）</h2></div>
            <div class="card-body tight">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>商品</th><th>单价</th><th>数量</th><th>小计</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($items as $cart)
                            <tr>
                                <td>
                                    <span style="font-size:18px">{{ $cart->mallProduct?->cover ?: '📦' }}</span>
                                    {{ $cart->mallProduct?->name }}
                                </td>
                                <td class="up">¥{{ number_format($cart->mallProduct?->price ?? 0, 2) }}</td>
                                <td>
                                    <form method="post" action="{{ route('mall.cart.update') }}" style="display:inline-flex;gap:6px;align-items:center">
                                        @csrf
                                        <input type="hidden" name="cart_id" value="{{ $cart->id }}">
                                        <input type="number" name="qty" value="{{ $cart->qty }}" min="1" style="width:70px">
                                        <button class="btn btn-sm" type="submit">改</button>
                                    </form>
                                </td>
                                <td class="up">¥{{ number_format($cart->subtotal(), 2) }}</td>
                                <td>
                                    <form method="post" action="{{ route('mall.cart.remove') }}" style="display:inline">
                                        @csrf
                                        <input type="hidden" name="cart_id" value="{{ $cart->id }}">
                                        <button class="btn btn-sm" type="submit">移除</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                        <tfoot>
                            <tr><td colspan="3" class="right strong">合计</td><td class="up strong">¥{{ number_format($total, 2) }}</td><td></td></tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
        <div style="margin-top:14px;text-align:right">
            <a class="btn btn-primary" href="{{ route('mall.orders.create') }}">去结算 →</a>
        </div>
    @endif
@endsection
