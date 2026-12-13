@extends('layouts.app')

@section('title', '轻量排产')
@section('desc', '车间负荷视图 · 一键排程（加急优先 · 应清日早者先）')

@section('actions')
    <form method="post" action="{{ route('scheduling.plan') }}" class="inline-form">
        @csrf
        <input type="text" name="workshop" placeholder="车间（留空全部）" style="width:140px">
        <button class="btn btn-primary" type="submit">执行排产</button>
    </form>
@endsection

@section('content')
    <div class="card">
        <div class="card-head"><h2 class="card-title">车间负荷</h2><span class="badge badge-muted">日产能 {{ number_format(\App\Services\Mes\SchedulingService::DEFAULT_DAILY_CAPACITY) }} 件/天</span></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>车间</th><th>工单数</th><th>计划量</th><th>已产</th><th>负荷（天）</th><th>计划区间</th></tr></thead>
                    <tbody>
                    @forelse ($rows as $r)
                        <tr>
                            <td class="strong">{{ $r['workshop'] }}</td>
                            <td class="mono">{{ $r['orders'] }}</td>
                            <td class="mono">{{ number_format($r['plan_qty']) }}</td>
                            <td class="mono">{{ number_format($r['produced_qty']) }}</td>
                            <td class="mono {{ $r['utilization'] > 5 ? 'strong' : '' }}">{{ number_format($r['utilization'], 1) }}</td>
                            <td class="nowrap mono muted">{{ $r['planned_start'] ?? '—' }} ~ {{ $r['planned_end'] ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty"><div class="big">🏭</div>暂无未完工工单</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">说明</h2></div>
        <div class="card-body">
            <ul class="muted" style="line-height:1.9;margin:0;padding-left:18px">
                <li>只重排未开工工单（草稿 / 待开工），已开工的排程锁定不覆盖</li>
                <li>排程规则：加急工单优先 → 应清日早者优先；同车间串行，工期 = ⌈计划量 ÷ 日产能⌉ 天</li>
                <li>车间日产能可在系统参数 <code>aps_capacity.{车间}</code> 覆盖，默认 {{ number_format(\App\Services\Mes\SchedulingService::DEFAULT_DAILY_CAPACITY) }} 件/天</li>
                <li>排程结果写入工单 <code>planned_start</code>，供车间看板与工单详情展示</li>
            </ul>
        </div>
    </div>
@endsection
