@extends('layouts.app')

@section('title', 'MES 制造执行')
@section('desc', '生产工单 · 工序报工 · 生产领退料 · 质量检验')

@section('actions')
    <a class="btn btn-primary" href="{{ route('mes.create') }}">＋ 新建工单</a>
@endsection

@section('content')
    <div class="kpi-grid" style="margin-bottom:16px">
        <div class="kpi kpi-accent amber"><div class="kpi-label">⏳ 待开工</div><div class="kpi-value">{{ $stats['pending'] }}</div></div>
        <div class="kpi kpi-accent"><div class="kpi-label">🔧 生产中</div><div class="kpi-value">{{ $stats['in_progress'] }}</div></div>
        <div class="kpi kpi-accent green"><div class="kpi-label">✅ 已完成</div><div class="kpi-value">{{ $stats['completed'] }}</div></div>
        <div class="kpi"><div class="kpi-label">📋 工单总数</div><div class="kpi-value small">{{ $list->total() }}</div></div>
    </div>

    <form method="get" class="filter-bar" style="margin-bottom:14px">
        <div class="field">
            <label>状态</label>
            <select name="status" onchange="this.form.submit()">
                <option value="all" @selected($status==='all')>全部</option>
                @foreach (\App\Models\MesWorkOrder::statusLabels() as $k => $v)
                    <option value="{{ $k }}" @selected($status===$k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
    </form>

    <div class="card">
        <div class="card-head"><h2 class="card-title">生产工单</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>工单号</th><th>成品</th><th>计划 / 已产</th><th>进度</th>
                            <th>优先级</th><th>车间</th><th>状态</th><th>交期</th><th></th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse ($list as $wo)
                        <tr>
                            <td class="nowrap mono">{{ $wo->work_no }}</td>
                            <td>{{ $wo->product?->name ?? '—' }}<div class="muted" style="font-size:12px">{{ $wo->product?->sku }}</div></td>
                            <td class="nowrap">{{ $wo->plan_qty }} / <b>{{ $wo->produced_qty }}</b></td>
                            <td style="min-width:120px">
                                <div style="height:6px;background:var(--muted-soft);border-radius:4px;overflow:hidden">
                                    <div style="height:100%;width:{{ $wo->progressPercent() }}%;background:var(--brand)"></div>
                                </div>
                                <div class="muted" style="font-size:11px;margin-top:3px">{{ $wo->progressPercent() }}%</div>
                            </td>
                            <td>
                                @if ($wo->priority==='urgent')<span class="badge badge-danger">加急</span>@else<span class="muted">常规</span>@endif
                            </td>
                            <td>{{ $wo->workshop ?? '—' }}</td>
                            <td><span class="badge badge-{{ $wo->statusTone($wo->status) }}">{{ $wo->statusLabel($wo->status) }}</span></td>
                            <td class="nowrap">{{ $wo->due_at?->format('Y-m-d') ?? '—' }}</td>
                            <td class="nowrap">
                                <a class="btn btn-sm" href="{{ route('mes.show', $wo) }}">详情</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9"><div class="empty"><div class="big">🏭</div>还没有生产工单</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div style="margin-top:12px">{{ $list->links() }}</div>
        </div>
    </div>
@endsection
