@extends('layouts.app')

@section('title', '候选人详情')
@section('desc', '简历信息 · 面试安排 · 入职办理')

@section('actions')
    <a class="btn" href="{{ route('recruit.candidates') }}">← 返回</a>
    <a class="btn" href="{{ route('recruit.candidates.edit', $candidate) }}">编辑</a>
    @if ($candidate->status !== 'hired' && $candidate->status !== 'rejected')
        <form method="post" action="{{ route('recruit.candidates.hire', $candidate) }}" style="display:inline">
            @csrf
            <button class="btn btn-primary" type="submit" onclick="return confirm('确认该候选人入职？将自动生成员工档案。')">办理入职</button>
        </form>
    @endif
@endsection

@section('content')
    <div class="card">
        <div class="card-head"><h2 class="card-title">基本信息</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <tbody>
                        <tr><th style="width:140px">姓名</th><td>{{ $candidate->name }}</td><th>应聘职位</th><td>{{ $candidate->job->job_title ?? '—' }}</td></tr>
                        <tr><th>手机号</th><td class="mono">{{ $candidate->phone }}</td><th>邮箱</th><td>{{ $candidate->email ?? '—' }}</td></tr>
                        <tr><th>性别</th><td>{{ $candidate->gender === 'female' ? '女' : '男' }}</td><th>来源</th><td>{{ \App\Models\RecruitCandidate::sourceLabel($candidate->source) }}</td></tr>
                        <tr><th>期望薪资</th><td>{{ $candidate->salary_expect > 0 ? '¥'.number_format($candidate->salary_expect, 0) : '—' }}</td><th>状态</th><td><span class="badge badge-{{ $candidate->status === 'rejected' ? 'muted' : ($candidate->status === 'hired' ? 'success' : 'info') }}">{{ \App\Models\RecruitCandidate::statusLabel($candidate->status) }}</span></td></tr>
                        @if ($candidate->employee_id)
                            <tr><th>员工档案</th><td colspan="3"><a href="{{ route('hr.employees.show', $candidate->employee) }}">{{ $candidate->employee->employee_no }} · {{ $candidate->employee->name }}</a></td></tr>
                        @endif
                    </tbody>
                </table>
            </div>
            @if ($candidate->resume_text)
                <div style="margin-top:12px"><div class="strong">简历摘要</div><pre class="muted" style="white-space:pre-wrap;margin-top:6px">{{ $candidate->resume_text }}</pre></div>
            @endif
            @if ($candidate->status === 'hired')
                <div class="alert alert-ok" style="margin-top:12px"><span>✓</span><span>该候选人已办理入职，员工档案已生成。</span></div>
            @elseif ($candidate->status === 'rejected')
                <div class="alert alert-err" style="margin-top:12px"><span>!</span><span>该候选人已淘汰，可点击「编辑」恢复状态后重新推进。</span></div>
            @endif
        </div>
    </div>

    <div class="card" style="margin-top:14px">
        <div class="card-head"><h2 class="card-title">安排面试</h2></div>
        <div class="card-body">
            @if ($candidate->status === 'hired' || $candidate->status === 'rejected')
                <div class="muted">候选人已定档，不再安排新面试。</div>
            @else
                <form method="post" action="{{ route('recruit.interviews.store', $candidate) }}" class="form-row">
                    @csrf
                    <div class="field"><label>面试官</label><input type="text" name="interviewer" maxlength="60"></div>
                    <div class="field"><label>面试时间</label><input type="datetime-local" name="scheduled_at"></div>
                    <div class="field">
                        <label>形式</label>
                        <select name="mode">
                            <option value="onsite">现场面试</option>
                            <option value="video">视频面试</option>
                            <option value="phone">电话面试</option>
                        </select>
                    </div>
                    <div class="field"><label>备注</label><input type="text" name="feedback" maxlength="2000"></div>
                    <div class="field"><button class="btn btn-primary" type="submit" style="margin-top:22px">安排</button></div>
                </form>
            @endif
        </div>
    </div>

    <div class="card" style="margin-top:14px">
        <div class="card-head"><h2 class="card-title">面试记录（{{ $candidate->interviews->count() }}）</h2></div>
        <div class="card-body tight">
            @if ($candidate->interviews->isEmpty())
                <div class="empty"><div class="big">📋</div>暂无面试记录</div>
            @else
                @foreach ($candidate->interviews as $iv)
                    <form method="post" action="{{ route('recruit.interviews.update', $iv) }}">
                        @csrf @method('put')
                        <div class="form-row" style="border-bottom:1px dashed var(--line,#e5e7eb);padding:10px 0">
                            <div class="field"><label>第 {{ $iv->round }} 轮 · 面试官</label><input type="text" name="interviewer" value="{{ $iv->interviewer ?? '' }}" maxlength="60"></div>
                            <div class="field"><label>时间</label><input type="datetime-local" name="scheduled_at" value="{{ $iv->scheduled_at?->format('Y-m-d\TH:i') ?? '' }}"></div>
                            <div class="field">
                                <label>形式</label>
                                <select name="mode">
                                    <option value="onsite" @selected($iv->mode==='onsite')>现场面试</option>
                                    <option value="video" @selected($iv->mode==='video')>视频面试</option>
                                    <option value="phone" @selected($iv->mode==='phone')>电话面试</option>
                                </select>
                            </div>
                            <div class="field">
                                <label>结果</label>
                                <select name="result">
                                    <option value="pending" @selected($iv->result==='pending')>待定</option>
                                    <option value="pass" @selected($iv->result==='pass')>通过</option>
                                    <option value="fail" @selected($iv->result==='fail')>未通过</option>
                                </select>
                            </div>
                            <div class="field"><label>反馈</label><input type="text" name="feedback" value="{{ $iv->feedback ?? '' }}" maxlength="2000"></div>
                            <div class="field"><button class="btn btn-sm" type="submit" style="margin-top:22px">保存</button></div>
                        </div>
                    </form>
                @endforeach
            @endif
        </div>
    </div>
@endsection
