@extends('layouts.app')

@section('title', '商城 · 商品评价')
@section('desc', '商品评价审核：查看用户评价、隐藏 / 恢复显示')

@section('content')
    <form method="get" class="filter-bar" style="margin-bottom:14px">
        <div class="field">
            <label>状态</label>
            <select name="status" onchange="this.form.submit()">
                <option value="all" @selected($status==='all')>全部</option>
                <option value="visible" @selected($status==='visible')>显示中</option>
                <option value="hidden" @selected($status==='hidden')>已隐藏</option>
            </select>
        </div>
    </form>

    <div class="kpi-grid">
        <div class="kpi"><div class="kpi-label">评价总数</div><div class="kpi-value">{{ $list->total() }}</div></div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">商品评价</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                        <tr><th>商品</th><th>用户</th><th>评分</th><th>内容</th><th>订单</th><th>时间</th><th>状态</th><th></th></tr>
                    </thead>
                    <tbody>
                    @forelse ($list as $r)
                        <tr>
                            <td>{{ $r->product?->name ?: '商品已删除' }}</td>
                            <td>{{ $r->user?->name ?: '—' }}</td>
                            <td class="up">{{ str_repeat('★', $r->rating) }}<span class="muted">{{ str_repeat('☆', 5 - $r->rating) }}</span></td>
                            <td class="small">{{ $r->content ?: '（无文字）' }}</td>
                            <td class="mono">{{ $r->order?->order_no ?: '—' }}</td>
                            <td class="muted">{{ $r->created_at?->format('Y-m-d H:i') }}</td>
                            <td>
                                @if ($r->status === 'visible')
                                    <span class="badge badge-success">显示中</span>
                                @else
                                    <span class="badge badge-muted">已隐藏</span>
                                @endif
                            </td>
                            <td class="nowrap">
                                <form method="post" action="{{ route('mall.reviews.toggle', $r) }}" style="display:inline">
                                    @csrf
                                    <button class="btn btn-sm" type="submit">{{ $r->status === 'visible' ? '隐藏' : '恢复' }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><div class="empty"><div class="big">⭐</div>暂无评价</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div style="margin-top:12px">{{ $list->links() }}</div>
        </div>
    </div>
@endsection
