@extends('layouts.app')

@section('title', '行政资产')
@section('desc', '资产台账 · 领用 / 退库 / 送修 / 报废全流程留痕')

@section('actions')
    <a class="btn btn-primary" href="{{ route('adm.create') }}">＋ 登记资产</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-head">
            <h2 class="card-title">资产列表</h2>
            <form method="get" action="{{ route('adm.index') }}" class="inline-form">
                <input type="text" name="q" value="{{ $q }}" placeholder="编号 / 名称 / 型号" style="width:180px">
                <select name="status" style="width:100px">
                    <option value="all">全部状态</option>
                    @foreach (\App\Models\AdmAsset::statusLabels() as $k => $v)
                        <option value="{{ $k }}" @selected($status === $k)>{{ $v }}</option>
                    @endforeach
                </select>
                <select name="category" style="width:110px">
                    <option value="">全部分类</option>
                    @foreach (\App\Models\AdmAsset::CATEGORIES as $c)
                        <option value="{{ $c }}" @selected($category === $c)>{{ $c }}</option>
                    @endforeach
                </select>
                <button class="btn btn-sm" type="submit">筛选</button>
            </form>
        </div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr>
                        <th>资产编号</th><th>名称</th><th>分类</th><th>规格型号</th>
                        <th class="num">原值(CNY)</th><th>存放地点</th><th>保管人</th>
                        <th>状态</th><th class="nowrap">采购日期</th><th>操作</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($assets as $a)
                        <tr>
                            <td class="mono strong">{{ $a->asset_no }}</td>
                            <td class="strong">{{ $a->name }}</td>
                            <td>{{ $a->category }}</td>
                            <td class="muted">{{ $a->model ?: '—' }}</td>
                            <td class="num">{{ number_format($a->original_value, 2) }}</td>
                            <td class="muted">{{ $a->location ?: '—' }}</td>
                            <td>{{ $a->custodian?->name ?? '—' }}</td>
                            <td><span class="badge badge-{{ \App\Models\AdmAsset::statusTone($a->status) }}">{{ \App\Models\AdmAsset::statusLabel($a->status) }}</span></td>
                            <td class="nowrap mono">{{ $a->purchase_date?->format('Y-m-d') ?? '—' }}</td>
                            <td class="nowrap"><a class="btn btn-sm" href="{{ route('adm.show', $a) }}">查看</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="10"><div class="empty"><div class="big">🗂</div>暂无资产，点击右上角登记</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($assets->hasPages())
            <div class="pagination-wrap">{{ $assets->links() }}</div>
        @endif
    </div>
@endsection
