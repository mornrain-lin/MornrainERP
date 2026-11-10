@extends('layouts.app')

@section('title', '人力资源')
@section('desc', '员工档案 · 考勤 · 请假 · 薪资')

@section('actions')
    <a class="btn" href="{{ route('hr.attendances') }}">考勤</a>
    <a class="btn" href="{{ route('hr.leaves') }}">请假</a>
    <a class="btn" href="{{ route('hr.salary.index') }}">薪资</a>
    <a class="btn btn-primary" href="{{ route('hr.employees.create') }}">＋ 新建员工</a>
@endsection

@section('content')
    <form method="get" class="filter-bar" style="margin-bottom:14px">
        <div class="field">
            <label>状态</label>
            <select name="status" onchange="this.form.submit()">
                <option value="all" @selected($status==='all')>全部</option>
                <option value="active" @selected($status==='active')>在职</option>
                <option value="left" @selected($status==='left')>离职</option>
            </select>
        </div>
    </form>

    <div class="card">
        <div class="card-head"><h2 class="card-title">员工档案</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                        <tr><th>工号</th><th>姓名</th><th>部门</th><th>岗位</th><th>入职</th><th>在职时长</th><th>月薪</th><th>状态</th><th></th></tr>
                    </thead>
                    <tbody>
                    @forelse ($list as $emp)
                        <tr>
                            <td class="mono">{{ $emp->employee_no }}</td>
                            <td>{{ $emp->name }}</td>
                            <td>{{ $emp->department ?? '—' }}</td>
                            <td>{{ $emp->position ?? '—' }}</td>
                            <td class="nowrap">{{ $emp->hire_date?->format('Y-m-d') ?? '—' }}</td>
                            <td>{{ $emp->tenureYears() !== null ? $emp->tenureYears().' 年' : '—' }}</td>
                            <td>¥{{ number_format($emp->salary, 2) }}</td>
                            <td><span class="badge badge-{{ $emp->status==='left' ? 'muted' : 'success' }}">{{ \App\Models\HrEmployee::statusLabel($emp->status) }}</span></td>
                            <td class="nowrap"><a class="btn btn-sm" href="{{ route('hr.employees.show', $emp) }}">详情</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="9"><div class="empty"><div class="big">👤</div>还没有员工档案</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div style="margin-top:12px">{{ $list->links() }}</div>
        </div>
    </div>
@endsection
