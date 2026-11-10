@extends('layouts.app')

@section('title', '招聘职位')
@section('desc', '发布与维护在招岗位')

@section('actions')
    <a class="btn" href="{{ route('recruit.index') }}">看板</a>
    <a class="btn" href="{{ route('recruit.candidates') }}">候选人</a>
    <a class="btn btn-primary" href="{{ route('recruit.jobs.create') }}">＋ 发布职位</a>
@endsection

@section('content')
    <form method="get" class="filter-bar" style="margin-bottom:14px">
        <div class="field">
            <label>状态</label>
            <select name="status" onchange="this.form.submit()">
                <option value="all" @selected($status==='all')>全部</option>
                <option value="open" @selected($status==='open')>招聘中</option>
                <option value="closed" @selected($status==='closed')>已关闭</option>
            </select>
        </div>
    </form>

    <div class="card">
        <div class="card-head"><h2 class="card-title">在招职位</h2></div>
        <div class="card-body tight">
            @if ($list->isEmpty())
                <div class="empty"><div class="big">📢</div>还没有招聘职位</div>
            @else
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>职位</th><th>部门 / 岗位</th><th>招聘人数</th><th>薪资区间</th><th>地点</th><th>候选人</th><th>状态</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($list as $job)
                            <tr>
                                <td class="strong">{{ $job->job_title }}</td>
                                <td>{{ $job->department ?? '—' }} @if($job->position) / {{ $job->position }} @endif</td>
                                <td>{{ $job->headcount }}</td>
                                <td>{{ $job->salary_range ?? '—' }}</td>
                                <td>{{ $job->location ?? '—' }}</td>
                                <td>{{ $job->candidates_count }}</td>
                                <td><span class="badge badge-{{ $job->isOpen() ? 'success' : 'muted' }}">{{ \App\Models\RecruitJob::statusLabel($job->status) }}</span></td>
                                <td class="nowrap">
                                    <a class="btn btn-sm" href="{{ route('recruit.jobs.edit', $job) }}">编辑</a>
                                    <form method="post" action="{{ route('recruit.jobs.toggle', $job) }}" style="display:inline">
                                        @csrf
                                        <button class="btn btn-sm" type="submit">{{ $job->isOpen() ? '关闭' : '开启' }}</button>
                                    </form>
                                    <form method="post" action="{{ route('recruit.jobs.destroy', $job) }}" style="display:inline" onsubmit="return confirm('确认删除职位「{{ $job->job_title }}」？已有候选人时将无法删除。')">
                                        @csrf @method('delete')
                                        <button class="btn btn-sm btn-danger" type="submit">删除</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div style="margin-top:12px">{{ $list->links() }}</div>
            @endif
        </div>
    </div>
@endsection
