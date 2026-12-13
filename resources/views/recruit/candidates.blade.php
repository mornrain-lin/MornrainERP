@extends('layouts.app')

@section('title', '招聘候选人')
@section('desc', '简历登记 · 应聘状态流转 · 面试安排')

@section('actions')
    <a class="btn" href="{{ route('recruit.index') }}">看板</a>
    <a class="btn" href="{{ route('recruit.jobs') }}">职位</a>
    <a class="btn btn-primary" href="{{ route('recruit.candidates.create') }}">＋ 登记候选人</a>
@endsection

@section('content')
    <form method="get" class="filter-bar" style="margin-bottom:14px">
        <div class="field">
            <label>状态</label>
            <select name="status" onchange="this.form.submit()">
                <option value="all" @selected($status==='all')>全部</option>
                <option value="new" @selected($status==='new')>新登记</option>
                <option value="interviewing" @selected($status==='interviewing')>面试中</option>
                <option value="offered" @selected($status==='offered')>已发 Offer</option>
                <option value="hired" @selected($status==='hired')>已入职</option>
                <option value="rejected" @selected($status==='rejected')>已淘汰</option>
            </select>
        </div>
        <div class="field">
            <label>职位</label>
            <select name="job" onchange="this.form.submit()">
                <option value="0">全部</option>
                @foreach ($jobs as $j)
                    <option value="{{ $j->id }}" @selected($jobId===$j->id)>{{ $j->job_title }}</option>
                @endforeach
            </select>
        </div>
    </form>

    <div class="card">
        <div class="card-head"><h2 class="card-title">候选人</h2></div>
        <div class="card-body tight">
            @if ($list->isEmpty())
                <div class="empty"><div class="big">👤</div>暂无候选人</div>
            @else
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>姓名</th><th>应聘职位</th><th>电话</th><th>期望薪资</th><th>来源</th><th>状态</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($list as $c)
                            <tr>
                                <td class="strong">{{ $c->name }}</td>
                                <td>{{ $c->job->job_title ?? '—' }}</td>
                                <td class="mono">{{ $c->phone }}</td>
                                <td>{{ $c->salary_expect > 0 ? '¥'.number_format($c->salary_expect, 0) : '—' }}</td>
                                <td>{{ \App\Models\RecruitCandidate::sourceLabel($c->source) }}</td>
                                <td><span class="badge badge-{{ $c->status === 'rejected' ? 'muted' : ($c->status === 'hired' ? 'success' : ($c->status === 'offered' ? 'warning' : 'info')) }}">{{ \App\Models\RecruitCandidate::statusLabel($c->status) }}</span></td>
                                <td><a class="btn btn-sm" href="{{ route('recruit.candidates.show', $c) }}">详情</a></td>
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
