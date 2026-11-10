@extends('layouts.app')

@section('title', '班次打卡')
@section('desc', '多班次考勤 · 按排班签到 / 签退（自动判定迟到与早退）')

@section('actions')
    <form method="get" class="filter-bar" style="margin:0">
        <div class="field" style="margin:0"><input type="date" name="date" value="{{ $date }}" onchange="this.form.submit()"></div>
    </form>
@endsection

@section('content')
    <div class="card">
        <div class="card-head"><h2 class="card-title">当日打卡（{{ $date }}）</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>员工</th><th>班次</th><th>时段</th><th>签到</th><th>签退</th><th>状态</th><th>操作</th></tr></thead>
                    <tbody>
                    @forelse ($schedules as $s)
                        @php $key = $s->employee_id . ':' . $s->shift_id; $att = $attByKey->get($key); @endphp
                        <tr>
                            <td>{{ $s->employee?->name ?? '—' }}</td>
                            <td><span class="badge badge-{{ $s->shift ? \App\Models\WorkShift::colorTone($s->shift->color) : 'muted' }}">{{ $s->shift?->name ?? '—' }}</span></td>
                            <td class="mono nowrap">{{ $s->shift?->start_time }} - {{ $s->shift?->end_time }}@if($s->shift?->is_cross_day)（跨天）@endif</td>
                            <td class="mono">{{ $att?->check_in ?? '—' }}</td>
                            <td class="mono">{{ $att?->check_out ?? '—' }}</td>
                            <td>
                                @if(! $att || ! $att->check_in)
                                    <span class="badge badge-warn">未签到</span>
                                @elseif(! $att->check_out)
                                    <span class="badge badge-info">已签到</span>
                                @else
                                    <span class="badge badge-{{ \App\Models\HrAttendance::typeTone($att->type) }}">{{ \App\Models\HrAttendance::typeLabels()[$att->type] ?? $att->type }}</span>
                                @endif
                            </td>
                            <td class="nowrap">
                                @if(! $att || ! $att->check_in)
                                    <form method="post" action="{{ route('hr.shifts.clock.store') }}" style="display:inline">
                                        @csrf
                                        <input type="hidden" name="employee_id" value="{{ $s->employee_id }}">
                                        <input type="hidden" name="shift_id" value="{{ $s->shift_id }}">
                                        <input type="hidden" name="date" value="{{ $date }}">
                                        <input type="hidden" name="action" value="in">
                                        <button class="btn btn-primary btn-sm" type="submit">签到</button>
                                    </form>
                                @elseif(! $att->check_out)
                                    <form method="post" action="{{ route('hr.shifts.clock.store') }}" style="display:inline">
                                        @csrf
                                        <input type="hidden" name="employee_id" value="{{ $s->employee_id }}">
                                        <input type="hidden" name="shift_id" value="{{ $s->shift_id }}">
                                        <input type="hidden" name="date" value="{{ $date }}">
                                        <input type="hidden" name="action" value="out">
                                        <button class="btn btn-success btn-sm" type="submit">签退</button>
                                    </form>
                                @else
                                    <span class="muted">已完成</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="empty"><div class="big">🕐</div>当日无排班，请先在「排班管理」批量排班</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
