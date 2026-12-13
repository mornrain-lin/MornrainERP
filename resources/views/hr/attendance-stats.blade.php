@extends('layouts.app')

@section('title', '考勤统计')
@section('desc', '多班次考勤 · 月度班次统计（出勤 / 迟到 / 早退 / 缺卡 / 工时）')

@section('content')
    <form method="get" class="filter-bar" style="margin-bottom:14px">
        <div class="field"><label>月份</label><input type="month" name="month" value="{{ $month }}" onchange="this.form.submit()"></div>
        <div class="field">
            <label>员工</label>
            <select name="employee_id" onchange="this.form.submit()">
                <option value="0">全部</option>
                @foreach ($employees as $e)<option value="{{ $e->id }}" @selected($empId==$e->id)>{{ $e->name }}</option>@endforeach
            </select>
        </div>
    </form>

    <div class="kpi-grid" style="margin-bottom:14px">
        <div class="kpi-card"><div class="kpi-label">应出勤班次</div><div class="kpi-value">{{ $totals['expected'] }}</div></div>
        <div class="kpi-card"><div class="kpi-label">实到班次</div><div class="kpi-value">{{ $totals['checked'] }}</div></div>
        <div class="kpi-card"><div class="kpi-label">迟到</div><div class="kpi-value" style="color:#d97706">{{ $totals['late'] }}</div></div>
        <div class="kpi-card"><div class="kpi-label">早退</div><div class="kpi-value" style="color:#d97706">{{ $totals['early_leave'] }}</div></div>
        <div class="kpi-card"><div class="kpi-label">请假班次</div><div class="kpi-value">{{ $totals['leave'] }}</div></div>
        <div class="kpi-card"><div class="kpi-label">缺卡</div><div class="kpi-value" style="color:#dc2626">{{ $totals['missed'] }}</div></div>
        <div class="kpi-card"><div class="kpi-label">实际工时</div><div class="kpi-value">{{ $totals['hours'] }}h</div></div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">员工班次统计（{{ $month }}）</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>员工</th><th>部门</th><th>应出勤</th><th>实到</th><th>迟到</th><th>早退</th><th>请假</th><th>缺卡</th><th>实际工时</th></tr></thead>
                    <tbody>
                    @forelse ($rows as $r)
                        <tr>
                            <td>{{ $r['employee']->name }}</td>
                            <td class="muted">{{ $r['employee']->department ?? '—' }}</td>
                            <td class="mono">{{ $r['expected'] }}</td>
                            <td class="mono">{{ $r['checked'] }}</td>
                            <td class="mono" @if($r['late']>0) style="color:#d97706"@endif>{{ $r['late'] }}</td>
                            <td class="mono" @if($r['early_leave']>0) style="color:#d97706"@endif>{{ $r['early_leave'] }}</td>
                            <td class="mono">{{ $r['leave'] }}</td>
                            <td class="mono" @if($r['missed']>0) style="color:#dc2626"@endif>{{ $r['missed'] }}</td>
                            <td class="mono">{{ number_format($r['hours'], 2) }}h</td>
                        </tr>
                    @empty
                        <tr><td colspan="9"><div class="empty"><div class="big">📊</div>该月份暂无排班或打卡数据</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
