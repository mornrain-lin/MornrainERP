@extends('layouts.app')

@section('title', '商城订单')
@section('desc', 'B2C 订单：支付 / 发货 / 完成 / 取消 / 退款')

@section('actions')
    <a class="btn" href="{{ route('mall.store') }}">🌐 商城前台</a>
@endsection

@section('content')
    <form method="get" class="filter-bar" style="margin-bottom:14px">
        <div class="field">
            <label>状态</label>
            <select name="status" onchange="this.form.submit()">
                <option value="all" @selected($status==='all')>全部</option>
                <option value="pending" @selected($status==='pending')>待支付</option>
                <option value="paid" @selected($status==='paid')>已支付</option>
                <option value="shipped" @selected($status==='shipped')>已发货</option>
                <option value="completed" @selected($status==='completed')>已完成</option>
                <option value="cancelled" @selected($status==='cancelled')>已取消</option>
                <option value="refunded" @selected($status==='refunded')>已退款</option>
            </select>
        </div>
    </form>

    <div class="card">
        <div class="card-head"><h2 class="card-title">订单列表</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>订单号</th><th>收货人</th><th>商品数</th><th>金额</th><th>状态</th><th>下单时间</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($list as $o)
                        <tr>
                            <td class="mono">{{ $o->order_no }}</td>
                            <td>{{ $o->contact_name }}</td>
                            <td>{{ $o->items->sum('qty') }}</td>
                            <td class="up">¥{{ number_format($o->total_amount, 2) }}</td>
                            <td><span class="badge badge-{{ $o->statusTone() }}">{{ $o->statusLabel() }}</span></td>
                            <td class="nowrap">{{ $o->created_at?->format('Y-m-d H:i') }}</td>
                            <td class="nowrap"><a class="btn btn-sm" href="{{ route('mall.orders.show', $o) }}">详情</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="empty"><div class="big">🧾</div>还没有商城订单</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div style="margin-top:12px">{{ $list->links() }}</div>
        </div>
    </div>
@endsection
