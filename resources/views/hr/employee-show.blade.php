@extends('layouts.app')

@php $emp = $employee; @endphp
@section('title', $emp->name)
@section('desc', $emp->employee_no . ' · ' . ($emp->department ?? '未分配部门'))

@section('actions')
    <a class="btn" href="{{ route('hr.index') }}">← 返回</a>
    <a class="btn" href="{{ route('hr.employees.edit', $emp) }}">编辑</a>
    @if ($emp->status === \App\Models\HrEmployee::STATUS_ACTIVE)
        <form method="post" action="{{ route('hr.employees.leave', $emp) }}" style="display:inline" onsubmit="return confirm('确认将该员工标记为离职？')">
            @csrf
            <button class="btn btn-sm" type="submit">标记离职</button>
        </form>
    @endif
    <form method="post" action="{{ route('hr.employees.destroy', $emp) }}" style="display:inline" onsubmit="return confirm('确认删除该员工档案？')">
        @csrf @method('delete')
        <button class="btn btn-sm" type="submit">删除</button>
    </form>
@endsection

@section('content')
    <div style="display:flex;gap:16px;align-items:flex-start;flex-wrap:wrap">
        <div style="flex:2;min-width:460px">
            <div class="card" style="margin-bottom:14px">
                <div class="card-head"><h2 class="card-title">基本信息</h2></div>
                <div class="card-body">
                    <div style="display:flex;gap:24px;flex-wrap:wrap;font-size:13px">
                        <div><span class="muted">工号</span><br><b class="mono">{{ $emp->employee_no }}</b></div>
                        <div><span class="muted">性别</span><br>{{ $emp->genderLabel($emp->gender) }}</div>
                        <div><span class="muted">部门</span><br>{{ $emp->department ?? '—' }}</div>
                        <div><span class="muted">岗位</span><br>{{ $emp->position ?? '—' }}</div>
                        <div><span class="muted">手机</span><br>{{ $emp->phone ?? '—' }}</div>
                        <div><span class="muted">入职</span><br>{{ $emp->hire_date?->format('Y-m-d') ?? '—' }}</div>
                        <div><span class="muted">在职时长</span><br>{{ $emp->tenureYears() !== null ? $emp->tenureYears().' 年' : '—' }}</div>
                        <div><span class="muted">月薪</span><br>¥{{ number_format($emp->salary, 2) }}</div>
                        <div><span class="muted">状态</span><br><span class="badge badge-{{ $emp->status==='left' ? 'muted' : 'success' }}">{{ $emp->statusLabel($emp->status) }}</span></div>
                    </div>
                    @if ($emp->remark)<div class="muted" style="font-size:12px;margin-top:10px">备注：{{ $emp->remark }}</div>@endif
                </div>
            </div>

            <div class="card" style="margin-bottom:14px">
                <div class="card-head"><h2 class="card-title">考勤记录</h2><a class="btn btn-sm" href="{{ route('hr.attendances', ['employee_id' => $emp->id]) }}">查看</a></div>
                <div class="card-body tight">
                    <div class="table-wrap">
                        <table class="tbl">
                            <thead><tr><th>日期</th><th>类型</th><th>签到</th><th>签退</th></tr></thead>
                            <tbody>
                            @forelse ($emp->attendances->take(8) as $a)
                                <tr>
                                    <td class="nowrap">{{ $a->date?->format('Y-m-d') }}</td>
                                    <td><span class="badge badge-{{ $a->typeTone($a->type) }}">{{ \App\Models\HrAttendance::typeLabels()[$a->type] ?? $a->type }}</span></td>
                                    <td class="mono">{{ $a->check_in ?? '—' }}</td>
                                    <td class="mono">{{ $a->check_out ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4"><div class="empty" style="padding:14px">暂无考勤</div></td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-head"><h2 class="card-title">请假 / 薪资</h2></div>
                <div class="card-body">
                    <div class="muted" style="font-size:12px;margin-bottom:6px">近期请假</div>
                    @forelse ($emp->leaves->take(5) as $l)
                        <div style="font-size:13px;padding:4px 0;border-bottom:1px solid var(--line)">
                            <span class="badge badge-{{ $l->statusTone($l->status) }}">{{ $l->statusLabel($l->status) }}</span>
                            {{ $l->typeLabel($l->type) }} · {{ $l->start_date?->format('Y-m-d') }} ~ {{ $l->end_date?->format('Y-m-d') }} · {{ $l->days }} 天
                        </div>
                    @empty
                        <div class="empty" style="padding:10px">暂无请假</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div style="flex:1;min-width:280px">
            <div class="card">
                <div class="card-head"><h2 class="card-title">薪资结构</h2></div>
                <div class="card-body">
                    @forelse ($emp->salaries->take(6) as $s)
                        <div style="font-size:13px;padding:6px 0;border-bottom:1px solid var(--line)">
                            <div class="nowrap"><b>{{ $s->period }}</b> <span class="badge badge-{{ $s->statusTone($s->status) }}">{{ $s->statusLabel($s->status) }}</span></div>
                            <div class="muted" style="font-size:12px">基本 ¥{{ number_format($s->base_salary,2) }} · 奖 ¥{{ number_format($s->bonus,2) }} · 扣 ¥{{ number_format($s->deductions,2) }} → <b>实发 ¥{{ number_format($s->net_pay,2) }}</b></div>
                        </div>
                    @empty
                        <div class="empty" style="padding:10px">暂无薪资单</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
