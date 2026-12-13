@extends('layouts.app')

@section('title', '考勤管理')
@section('desc', '月度考勤登记与查询')

@section('actions')
    <a class="btn btn-primary" href="#record">＋ 登记考勤</a>
@endsection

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
        <div class="card-head"><h2 class="card-title" id="record">登记考勤</h2></div>
        <div class="card-body">
            <form method="post" action="{{ route('hr.attendances.store') }}" class="form-inline" style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end">
                @csrf
                <div class="field"><label>员工</label><select name="employee_id" required>@foreach ($employees as $e)<option value="{{ $e->id }}">{{ $e->name }}</option>@endforeach</select></div>
                <div class="field"><label>日期</label><input type="date" name="date" required value="{{ now()->toDateString() }}"></div>
                <div class="field"><label>类型</label>
                    <select name="type">
                        <option value="present">正常</option>
                        <option value="late">迟到</option>
                        <option value="absent">缺勤</option>
                        <option value="leave">请假</option>
                        <option value="half">半天</option>
                    </select>
                </div>
                <div class="field"><label>签到</label><input type="time" name="check_in"></div>
                <div class="field"><label>签退</label><input type="time" name="check_out"></div>
                <button class="btn btn-primary" type="submit">登记</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">考勤明细（{{ $month }}）</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>日期</th><th>员工</th><th>类型</th><th>签到</th><th>签退</th></tr></thead>
                    <tbody>
                    @forelse ($list as $a)
                        <tr>
                            <td class="nowrap">{{ $a->date?->format('Y-m-d') }}</td>
                            <td>{{ $a->employee?->name ?? '—' }}</td>
                            <td><span class="badge badge-{{ $a->typeTone($a->type) }}">{{ \App\Models\HrAttendance::typeLabels()[$a->type] ?? $a->type }}</span></td>
                            <td class="mono">{{ $a->check_in ?? '—' }}</td>
                            <td class="mono">{{ $a->check_out ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="empty"><div class="big">🕒</div>本月暂无考勤记录</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div style="margin-top:12px">{{ $list->links() }}</div>
        </div>
    </div>
@endsection
