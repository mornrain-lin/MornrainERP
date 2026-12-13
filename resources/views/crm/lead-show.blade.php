@extends('layouts.app')

@section('title', '线索 · ' . $lead->name)
@section('desc', '线索详情 · 状态流转 · 跟进记录 · 转化客户')

@section('actions')
    <a class="btn" href="{{ route('crm.leads') }}">返回列表</a>
    @if ($lead->status === \App\Models\CrmLead::STATUS_QUALIFIED)
        <form method="post" action="{{ route('crm.leads.convert', $lead) }}" style="display:inline">@csrf<button class="btn btn-primary" type="submit">转化为客户</button></form>
    @endif
@endsection

@section('content')
    <div class="card">
        <div class="card-head">
            <h2 class="card-title">线索信息</h2>
            <span class="badge badge-{{ $lead->statusTone($lead->status) }}">{{ $lead->statusLabel($lead->status) }}</span>
        </div>
        <div class="card-body">
            <div class="form-grid">
                <div class="field"><span class="field-label">联系人</span><div class="strong">{{ $lead->name }}</div></div>
                <div class="field"><span class="field-label">公司</span><div>{{ $lead->company ?: '—' }}</div></div>
                <div class="field"><span class="field-label">电话</span><div class="mono">{{ $lead->phone ?: '—' }}</div></div>
                <div class="field"><span class="field-label">邮箱</span><div class="mono">{{ $lead->email ?: '—' }}</div></div>
                <div class="field"><span class="field-label">来源</span><div class="muted">{{ $lead->source ?: '—' }}</div></div>
                <div class="field"><span class="field-label">评分</span><div class="mono {{ $lead->score >= 60 ? 'strong' : 'muted' }}">{{ $lead->score }} / 100</div></div>
                <div class="field"><span class="field-label">营销活动</span><div>@if ($lead->campaign)<a href="{{ route('crm.marketing.show', $lead->campaign) }}">{{ $lead->campaign->name }}</a>@else — @endif</div></div>
                <div class="field"><span class="field-label">行业</span><div class="muted">{{ $lead->industry ?: '—' }}</div></div>
                <div class="field"><span class="field-label">负责人</span><div class="muted">{{ $lead->owner?->name ?? '—' }}</div></div>
                <div class="field"><span class="field-label">下次跟进</span><div class="muted">{{ $lead->next_follow_at?->format('Y-m-d H:i') ?? '—' }}</div></div>
                <div class="field"><span class="field-label">转化客户</span><div>@if ($lead->customer)<a href="{{ route('sales.customers') }}">{{ $lead->customer->name }}</a>@else — @endif</div></div>
                <div class="field"><span class="field-label">备注</span><div class="muted">{{ $lead->remark ?: '—' }}</div></div>
            </div>
        </div>
    </div>

    @if ($lead->status !== \App\Models\CrmLead::STATUS_CONVERTED && $lead->status !== \App\Models\CrmLead::STATUS_LOST)
        <div class="card">
            <div class="card-body" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
                <form method="post" action="{{ route('crm.leads.status', $lead) }}" class="inline-form">
                    @csrf
                    <select name="status" style="width:130px">
                        @foreach (['new' => '新线索', 'contacted' => '已接触', 'qualified' => '已验证', 'lost' => '已流失'] as $k => $v)
                            <option value="{{ $k }}" {{ $lead->status === $k ? 'selected' : '' }}>{{ $v }}</option>
                        @endforeach
                    </select>
                    <button class="btn btn-primary btn-sm" type="submit">更新状态</button>
                </form>
                <a class="btn btn-sm" href="{{ route('crm.opportunities.create', ['lead_id' => $lead->id]) }}">＋ 建商机</a>
                <span class="muted" style="font-size:12px">「已验证」后可转化为客户</span>
            </div>
        </div>
    @endif

    <div class="card">
        <div class="card-head"><h2 class="card-title">记跟进</h2></div>
        <div class="card-body">
            <form method="post" action="{{ route('crm.followups.store') }}" class="form-grid">
                @csrf
                <input type="hidden" name="followable_type" value="lead">
                <input type="hidden" name="followable_id" value="{{ $lead->id }}">
                <label class="field">
                    <span class="field-label">方式</span>
                    <select name="type">
                        @foreach (\App\Models\CrmFollowUp::TYPES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                    </select>
                </label>
                <label class="field">
                    <span class="field-label">下次跟进</span>
                    <input type="date" name="next_at">
                </label>
                <label class="field" style="grid-column: 1 / -1">
                    <span class="field-label req">跟进内容</span>
                    <input type="text" name="content" maxlength="1000" placeholder="沟通要点、客户反馈…" required>
                </label>
                <div style="grid-column: 1 / -1">
                    <button class="btn btn-primary" type="submit">保存跟进</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">跟进记录</h2><span class="badge badge-muted">{{ $lead->followUps->count() }} 条</span></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th class="nowrap">时间</th><th>方式</th><th>内容</th><th>下次跟进</th><th>跟进人</th></tr></thead>
                    <tbody>
                    @forelse ($lead->followUps as $f)
                        <tr>
                            <td class="nowrap mono">{{ $f->created_at?->format('Y-m-d H:i') }}</td>
                            <td>{{ \App\Models\CrmFollowUp::typeLabel($f->type) }}</td>
                            <td>{{ $f->content }}</td>
                            <td class="nowrap mono muted">{{ $f->next_at?->format('Y-m-d') ?? '—' }}</td>
                            <td class="muted">{{ $f->user?->name ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="empty"><div class="big">📞</div>暂无跟进记录</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
