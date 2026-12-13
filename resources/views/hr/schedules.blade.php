@extends('layouts.app')

@section('title', '排班管理')
@section('desc', '多班次考勤 · 按员工批量排班（一天支持多班次轮班）')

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

    <div class="card" style="margin-bottom:14px">
        <div class="card-head"><h2 class="card-title">批量排班</h2></div>
        <div class="card-body">
            <form method="post" action="{{ route('hr.shifts.schedules.batch') }}" class="form-inline" style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end">
                @csrf
                <div class="field">
                    <label>员工（可多选）</label>
                    <select name="employee_ids[]" multiple required size="6" style="min-width:180px">
                        @foreach ($employees as $e)<option value="{{ $e->id }}">{{ $e->name }}</option>@endforeach
                    </select>
                </div>
                <div class="field"><label>班次</label>
                    <select name="shift_id" required>
                        @foreach ($shifts as $s)<option value="{{ $s->id }}">{{ $s->name }}（{{ $s->start_time }}-{{ $s->end_time }}@if($s->is_cross_day) 跨天@endif）</option>@endforeach
                    </select>
                </div>
                <div class="field"><label>开始日期</label><input type="date" name="start_date" required value="{{ now()->toDateString() }}"></div>
                <div class="field"><label>结束日期</label><input type="date" name="end_date" required value="{{ now()->toDateString() }}"></div>
                <div class="field"><label>备注</label><input type="text" name="note" maxlength="255"></div>
                <button class="btn btn-primary" type="submit">生成排班</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">排班明细（{{ $month }}）</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>日期</th><th>员工</th><th>班次</th><th>时段</th><th>备注</th><th>操作</th></tr></thead>
                    <tbody>
                    @forelse ($list as $s)
                        <tr>
                            <td class="nowrap">{{ $s->date?->format('Y-m-d') }}</td>
                            <td>{{ $s->employee?->name ?? '—' }}</td>
                            <td><span class="badge badge-{{ $s->shift ? \App\Models\WorkShift::colorTone($s->shift->color) : 'muted' }}">{{ $s->shift?->name ?? '—' }}</span></td>
                            <td class="mono nowrap">{{ $s->shift?->start_time }} - {{ $s->shift?->end_time }}@if($s->shift?->is_cross_day)（跨天）@endif</td>
                            <td class="muted">{{ $s->note }}</td>
                            <td class="nowrap">
                                <form method="post" action="{{ route('hr.shifts.schedules.destroy', $s) }}" style="display:inline" onsubmit="return confirm('确认删除该排班？')">
                                    @csrf @method('delete')
                                    <button class="btn btn-ghost btn-sm" type="submit">删除</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty"><div class="big">📅</div>本月暂无排班</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div style="margin-top:12px">{{ $list->links() }}</div>
        </div>
    </div>
@endsection
