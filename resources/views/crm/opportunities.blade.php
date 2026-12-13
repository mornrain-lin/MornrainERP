@extends('layouts.app')

@section('title', '商机管理')
@section('desc', '商机管道：初步接触 → 需求确认 → 方案报价 → 商务谈判 → 赢单 / 丢单')

@section('actions')
    <a class="btn btn-primary" href="{{ route('crm.opportunities.create') }}">＋ 新建商机</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-head">
            <h2 class="card-title">商机列表</h2>
            <form method="get" action="{{ route('crm.opportunities') }}" class="inline-form">
                <select name="stage" style="width:130px">
                    <option value="">全部阶段</option>
                    @foreach (\App\Models\CrmOpportunity::STAGES as $k => $v)
                        <option value="{{ $k }}" {{ $stage === $k ? 'selected' : '' }}>{{ $v }}</option>
                    @endforeach
                </select>
                <button class="btn btn-sm" type="submit">筛选</button>
            </form>
        </div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr><th>商机</th><th>客户</th><th>来源线索</th><th>阶段</th><th class="num">金额</th><th class="num">概率</th><th class="nowrap">预计成交</th><th>操作</th></tr>
                    </thead>
                    <tbody>
                    @forelse ($list as $o)
                        <tr>
                            <td class="strong">{{ $o->name }}</td>
                            <td>{{ $o->customer?->name ?? '—' }}</td>
                            <td class="mono muted">{{ $o->lead?->name ?? '—' }}</td>
                            <td><span class="badge badge-{{ $o->stageTone($o->stage) }}">{{ $o->stageLabel($o->stage) }}</span></td>
                            <td class="num strong">¥{{ number_format($o->amount, 2) }}</td>
                            <td class="num muted">{{ $o->probability }}%</td>
                            <td class="nowrap mono muted">{{ $o->expected_close_at?->format('Y-m-d') ?? '—' }}</td>
                            <td class="nowrap"><a class="btn btn-sm" href="{{ route('crm.opportunities.show', $o) }}">查看</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><div class="empty"><div class="big">📋</div>暂无商机，点击右上角新建</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($list->hasPages())
            <div class="pagination-wrap">{{ $list->links() }}</div>
        @endif
    </div>
@endsection
