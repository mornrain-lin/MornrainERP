@extends('layouts.app')

@section('title', '商城 · 商品上架')
@section('desc', 'B2C 商品管理：关联 ERP 库存、设置商城售价与促销、上下架')

@section('actions')
    <a class="btn" href="{{ route('mall.store') }}" target="_blank">🌐 查看商城前台</a>
    <a class="btn btn-primary" href="{{ route('mall.products.create') }}">＋ 上架商品</a>
@endsection

@section('content')
    <form method="get" class="filter-bar" style="margin-bottom:14px">
        <div class="field">
            <label>状态</label>
            <select name="online" onchange="this.form.submit()">
                <option value="all" @selected($online==='all')>全部</option>
                <option value="online" @selected($online==='online')>已上架</option>
                <option value="offline" @selected($online==='offline')>未上架</option>
            </select>
        </div>
    </form>

    <div class="kpi-grid">
        <div class="kpi"><div class="kpi-label">在售商品</div><div class="kpi-value">{{ $list->total() }}</div></div>
        <div class="kpi"><div class="kpi-label">在售库存货值</div><div class="kpi-value">¥{{ number_format($totalStockValue, 2) }}</div></div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">商城商品</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                        <tr><th>封面</th><th>SKU</th><th>商品</th><th>ERP 库存</th><th>商城价</th><th>促销</th><th>销量</th><th>状态</th><th></th></tr>
                    </thead>
                    <tbody>
                    @forelse ($list as $mp)
                        <tr>
                            <td style="font-size:22px">{{ $mp->cover ?: '📦' }}</td>
                            <td class="mono">{{ $mp->sku }}</td>
                            <td>{{ $mp->name }}</td>
                            <td class="{{ ($mp->product?->stock ?? 0) <= 0 ? 'down' : '' }}">{{ $mp->availableStock() }}</td>
                            <td class="up">¥{{ number_format($mp->price, 2) }}</td>
                            <td>
                                @if ($mp->isPromo())
                                    <span class="badge badge-warn">省 ¥{{ number_format($mp->savedAmount(), 2) }}</span>
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                            <td>{{ $mp->sales_count }}</td>
                            <td>
                                @if ($mp->is_online)
                                    <span class="badge badge-success">在售</span>
                                @else
                                    <span class="badge badge-muted">下架</span>
                                @endif
                            </td>
                            <td class="nowrap">
                                <a class="btn btn-sm" href="{{ route('mall.products.show', $mp) }}">详情</a>
                                <a class="btn btn-sm" href="{{ route('mall.products.edit', $mp) }}">编辑</a>
                                <form method="post" action="{{ route('mall.products.toggle', $mp) }}" style="display:inline">
                                    @csrf
                                    <button class="btn btn-sm" type="submit">{{ $mp->is_online ? '下架' : '上架' }}</button>
                                </form>
                                <form method="post" action="{{ route('mall.products.destroy', $mp) }}" style="display:inline" onsubmit="return confirm('确认删除该商城商品？')">
                                    @csrf @method('delete')
                                    <button class="btn btn-sm" type="submit">删除</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9"><div class="empty"><div class="big">🛍</div>还没有商城商品，点击「上架商品」开始</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div style="margin-top:12px">{{ $list->links() }}</div>
        </div>
    </div>
@endsection
