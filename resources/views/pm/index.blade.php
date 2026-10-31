@extends('layouts.app')

@section('title', 'PM 项目管理')
@section('desc', '项目立项 · 任务看板 · 工时填报 · 进度自动推导')

@section('actions')
    <a class="btn btn-primary" href="{{ route('pm.create') }}">＋ 立项新项目</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-head">
            <h2 class="card-title">项目列表</h2>
            <form method="get" action="{{ route('pm.index') }}" class="inline-form">
                <input type="text" name="q" value="{{ $q }}" placeholder="项目名 / 编号" style="width:170px">
                <select name="status" style="width:110px">
                    <option value="all">全部状态</option>
                    @foreach (\App\Models\PmProject::statusLabels() as $k => $v)
                        <option value="{{ $k }}" @selected($status === $k)>{{ $v }}</option>
                    @endforeach
                </select>
                <button class="btn btn-sm" type="submit">筛选</button>
            </form>
        </div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr>
                        <th>编号</th><th>项目名称</th><th>负责人</th><th>关联客户</th><th>状态</th>
                        <th style="width:150px">进度</th><th class="num">任务</th><th class="num">预算(CNY)</th>
                        <th class="nowrap">截止日期</th><th>操作</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($projects as $p)
                        <tr>
                            <td class="mono strong">{{ $p->code }}</td>
                            <td class="strong">{{ $p->name }}</td>
                            <td>{{ $p->owner?->name ?? '—' }}</td>
                            <td>{{ $p->customer?->name ?? '—' }}</td>
                            <td><span class="badge badge-{{ \App\Models\PmProject::statusTone($p->status) }}">{{ \App\Models\PmProject::statusLabel($p->status) }}</span></td>
                            <td>
                                <div style="display:flex;align-items:center;gap:8px">
                                    <div style="flex:1;height:8px;background:var(--line);border-radius:4px;overflow:hidden">
                                        <div style="width:{{ $p->progress }}%;height:100%;background:var(--primary,#3b6ef0)"></div>
                                    </div>
                                    <span class="mono" style="width:38px;text-align:right">{{ $p->progress }}%</span>
                                </div>
                            </td>
                            <td class="num">{{ $p->tasks_count }}</td>
                            <td class="num">{{ $p->budget > 0 ? '¥' . number_format($p->budget, 2) : '—' }}</td>
                            <td class="nowrap mono">{{ $p->due_date?->format('Y-m-d') ?? '—' }}</td>
                            <td class="nowrap"><a class="btn btn-sm" href="{{ route('pm.show', $p) }}">看板</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="10"><div class="empty"><div class="big">📋</div>还没有项目，点击右上角立项</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($projects->hasPages())
            <div class="pagination-wrap">{{ $projects->links() }}</div>
        @endif
    </div>
@endsection
