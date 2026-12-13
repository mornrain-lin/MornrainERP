@extends('layouts.app')

@section('title', '班次管理')
@section('desc', '多班次考勤 · 班次定义与启停')

@section('actions')
    <a class="btn btn-primary" href="{{ route('hr.shifts.create') }}">＋ 新建班次</a>
@endsection

@section('content')
    <form method="get" class="filter-bar" style="margin-bottom:14px">
        <div class="field">
            <label>状态</label>
            <select name="status" onchange="this.form.submit()">
                <option value="all" @selected($status=='all')>全部</option>
                <option value="active" @selected($status=='active')>启用</option>
                <option value="inactive" @selected($status=='inactive')>停用</option>
            </select>
        </div>
    </form>

    <div class="card">
        <div class="card-head"><h2 class="card-title">班次列表（{{ $list->count() }}）</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>班次</th><th>时段</th><th>迟到宽限</th><th>标准工时</th><th>排班数</th><th>状态</th><th>操作</th></tr></thead>
                    <tbody>
                    @forelse ($list as $s)
                        <tr>
                            <td>
                                <span class="badge badge-{{ \App\Models\WorkShift::colorTone($s->color) }}">{{ $s->name }}</span>
                                @if($s->remark)<div class="muted" style="font-size:12px">{{ $s->remark }}</div>@endif
                            </td>
                            <td class="mono nowrap">{{ $s->start_time }} - {{ $s->end_time }}@if($s->is_cross_day)<span class="badge badge-warn" style="margin-left:4px">跨天</span>@endif</td>
                            <td class="mono">{{ $s->grace_minutes }} 分钟</td>
                            <td class="mono">{{ number_format($s->work_hours, 2) }} 小时</td>
                            <td class="mono">{{ $s->schedules_count }}</td>
                            <td>@if($s->is_active)<span class="badge badge-success">启用</span>@else<span class="badge badge-muted">停用</span>@endif</td>
                            <td class="nowrap">
                                <a class="btn btn-ghost btn-sm" href="{{ route('hr.shifts.edit', $s) }}">编辑</a>
                                <form method="post" action="{{ route('hr.shifts.toggle', $s) }}" style="display:inline">
                                    @csrf
                                    <button class="btn btn-ghost btn-sm" type="submit">{{ $s->is_active ? '停用' : '启用' }}</button>
                                </form>
                                <form method="post" action="{{ route('hr.shifts.destroy', $s) }}" style="display:inline" onsubmit="return confirm('确认删除班次「{{ $s->name }}」？')">
                                    @csrf @method('delete')
                                    <button class="btn btn-ghost btn-sm" type="submit">删除</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="empty"><div class="big">🕐</div>暂无班次，点击右上角新建</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
