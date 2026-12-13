@extends('layouts.app')

@section('title', '招聘管理')
@section('desc', '职位发布 · 候选人 · 面试安排 · 入职联动')

@section('actions')
    <a class="btn" href="{{ route('recruit.jobs') }}">职位</a>
    <a class="btn" href="{{ route('recruit.candidates') }}">候选人</a>
    <a class="btn btn-primary" href="{{ route('recruit.jobs.create') }}">＋ 发布职位</a>
@endsection

@section('content')
    <div class="kpi-grid">
        <div class="kpi"><div class="kpi-label">招聘中职位</div><div class="kpi-value">{{ $openJobs }}</div><div class="kpi-foot">当前开放岗位</div></div>
        <div class="kpi"><div class="kpi-label">候选人总数</div><div class="kpi-value">{{ $candidates }}</div><div class="kpi-foot">简历库累计</div></div>
        <div class="kpi"><div class="kpi-label">面试中</div><div class="kpi-value">{{ $interviewing }}</div><div class="kpi-foot">正在面试流程</div></div>
        <div class="kpi"><div class="kpi-label">已发 Offer</div><div class="kpi-value">{{ $offered }}</div><div class="kpi-foot">待入职确认</div></div>
        <div class="kpi"><div class="kpi-label">已入职</div><div class="kpi-value">{{ $hired }}</div><div class="kpi-foot">入职联动员工</div></div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">即将进行的面试</h2></div>
        <div class="card-body tight">
            @if ($upcoming->isEmpty())
                <div class="empty"><div class="big">📅</div>暂无排期面试</div>
            @else
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>候选人</th><th>职位</th><th>面试官</th><th>时间</th><th>形式</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($upcoming as $iv)
                            <tr>
                                <td>{{ $iv->candidate->name }}</td>
                                <td>{{ $iv->candidate->job->job_title ?? '—' }}</td>
                                <td>{{ $iv->interviewer ?? '—' }}</td>
                                <td class="nowrap">{{ $iv->scheduled_at?->format('Y-m-d H:i') ?? '—' }}</td>
                                <td>{{ \App\Models\RecruitInterview::modeLabel($iv->mode) }}</td>
                                <td><a class="btn btn-sm" href="{{ route('recruit.candidates.show', $iv->candidate) }}">处理</a></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">最近候选人</h2></div>
        <div class="card-body tight">
            @if ($recent->isEmpty())
                <div class="empty"><div class="big">👤</div>暂无候选人，去 <a href="{{ route('recruit.candidates.create') }}">登记候选人</a></div>
            @else
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>姓名</th><th>应聘职位</th><th>电话</th><th>来源</th><th>状态</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($recent as $c)
                            <tr>
                                <td>{{ $c->name }}</td>
                                <td>{{ $c->job->job_title ?? '—' }}</td>
                                <td class="mono">{{ $c->phone }}</td>
                                <td>{{ \App\Models\RecruitCandidate::sourceLabel($c->source) }}</td>
                                <td><span class="badge badge-{{ $c->status === 'rejected' ? 'muted' : ($c->status === 'hired' ? 'success' : 'info') }}">{{ \App\Models\RecruitCandidate::statusLabel($c->status) }}</span></td>
                                <td><a class="btn btn-sm" href="{{ route('recruit.candidates.show', $c) }}">详情</a></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
