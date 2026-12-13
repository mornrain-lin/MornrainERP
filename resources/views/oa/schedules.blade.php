@extends('layouts.app')

@section('title', '团队日程')
@section('desc', '会议 / 拜访 / 截止 · 参与人与时间管理')

@section('actions')
    <a class="btn" href="{{ route('oa.index') }}">← OA 首页</a>
    <a class="btn btn-primary" href="{{ route('oa.schedules.create') }}">＋ 新建日程</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-head">
            <h2 class="card-title">日程列表</h2>
            <form method="get" action="{{ route('oa.schedules') }}" class="inline-form">
                <select name="scope" style="width:110px">
                    <option value="mine" @selected($scope === 'mine')>我相关的</option>
                    <option value="all" @selected($scope === 'all')>全部</option>
                </select>
                <select name="range" style="width:100px">
                    <option value="upcoming" @selected($range === 'upcoming')>近期</option>
                    <option value="past" @selected($range === 'past')>已过去</option>
                </select>
                <button class="btn btn-sm" type="submit">筛选</button>
            </form>
        </div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr>
                        <th>标题</th><th>类型</th><th class="nowrap">开始时间</th><th class="nowrap">结束时间</th>
                        <th>地点</th><th>创建人</th><th>参与人</th><th>操作</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($list as $s)
                        <tr>
                            <td class="strong">{{ $s->title }}</td>
                            <td><span class="badge badge-{{ \App\Models\OaSchedule::typeTone($s->type) }}">{{ \App\Models\OaSchedule::typeLabel($s->type) }}</span></td>
                            <td class="nowrap mono">{{ $s->start_at?->format('Y-m-d H:i') }}</td>
                            <td class="nowrap mono">{{ $s->end_at?->format('H:i') ?? '—' }}</td>
                            <td class="muted">{{ $s->location ?: '—' }}</td>
                            <td>{{ $s->creator?->name ?? '—' }}</td>
                            <td class="muted" style="max-width:160px">{{ $s->participants->pluck('name')->implode('、') ?: '—' }}</td>
                            <td class="nowrap">
                                <a class="btn btn-sm" href="{{ route('oa.schedules.edit', $s) }}">编辑</a>
                                <form method="post" action="{{ route('oa.schedules.destroy', $s) }}" style="display:inline"
                                      onsubmit="return confirm('确认删除日程「{{ $s->title }}」？')">@csrf
                                    <button class="btn btn-sm btn-danger" type="submit">删除</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><div class="empty"><div class="big">📅</div>暂无日程，点击右上角新建</div></td></tr>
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
