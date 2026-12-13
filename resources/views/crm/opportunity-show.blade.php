@extends('layouts.app')

@section('title', '商机 · ' . $opp->name)
@section('desc', '商机详情 · 阶段推进 · 赢单转销售订单')

@section('actions')
    <a class="btn" href="{{ route('crm.opportunities') }}">返回列表</a>
    @if ($opp->stage === \App\Models\CrmOpportunity::STAGE_WON && $opp->customer_id)
        <a class="btn btn-primary" href="{{ route('sales.orders.create', ['customer_id' => $opp->customer_id]) }}">转销售订单</a>
    @endif
@endsection

@section('content')
    <div class="card">
        <div class="card-head">
            <h2 class="card-title">商机信息</h2>
            <span class="badge badge-{{ $opp->stageTone($opp->stage) }}">{{ $opp->stageLabel($opp->stage) }}</span>
        </div>
        <div class="card-body">
            <div class="form-grid">
                <div class="field" style="grid-column: 1 / -1"><span class="field-label">商机名称</span><div class="strong">{{ $opp->name }}</div></div>
                <div class="field"><span class="field-label">关联客户</span><div>{{ $opp->customer?->name ?? '—' }}</div></div>
                <div class="field"><span class="field-label">来源线索</span><div>@if ($opp->lead)<a href="{{ route('crm.leads.show', $opp->lead) }}">{{ $opp->lead->name }}</a>@else — @endif</div></div>
                <div class="field"><span class="field-label">预计金额</span><div class="strong">¥{{ number_format($opp->amount, 2) }}</div></div>
                <div class="field"><span class="field-label">成交概率</span><div class="muted">{{ $opp->probability }}%</div></div>
                <div class="field"><span class="field-label">预计成交</span><div class="muted">{{ $opp->expected_close_at?->format('Y-m-d') ?? '—' }}</div></div>
                <div class="field"><span class="field-label">负责人</span><div class="muted">{{ $opp->owner?->name ?? '—' }}</div></div>
                <div class="field"><span class="field-label">备注</span><div class="muted">{{ $opp->remark ?: '—' }}</div></div>
            </div>
        </div>
    </div>

    @if (! in_array($opp->stage, [\App\Models\CrmOpportunity::STAGE_WON, \App\Models\CrmOpportunity::STAGE_LOST], true))
        <div class="card">
            <div class="card-body" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
                <form method="post" action="{{ route('crm.opportunities.stage', $opp) }}" class="inline-form">
                    @csrf
                    <select name="stage" style="width:140px">
                        @foreach (\App\Models\CrmOpportunity::STAGES as $k => $v)
                            @if (! in_array($k, [\App\Models\CrmOpportunity::STAGE_WON, \App\Models\CrmOpportunity::STAGE_LOST], true))
                                <option value="{{ $k }}" {{ $opp->stage === $k ? 'selected' : '' }}>{{ $v }}</option>
                            @endif
                        @endforeach
                    </select>
                    <button class="btn btn-primary btn-sm" type="submit">推进阶段</button>
                </form>
                <form method="post" action="{{ route('crm.opportunities.stage', $opp) }}" style="display:inline">
                    @csrf
                    <input type="hidden" name="stage" value="{{ \App\Models\CrmOpportunity::STAGE_WON }}">
                    <button class="btn btn-success btn-sm" type="submit" onclick="return confirm('标记赢单？')">🏆 赢单</button>
                </form>
                <form method="post" action="{{ route('crm.opportunities.stage', $opp) }}" style="display:inline">
                    @csrf
                    <input type="hidden" name="stage" value="{{ \App\Models\CrmOpportunity::STAGE_LOST }}">
                    <button class="btn btn-danger btn-sm" type="submit" onclick="return confirm('标记丢单？')">丢单</button>
                </form>
            </div>
        </div>
    @elseif ($opp->stage === \App\Models\CrmOpportunity::STAGE_WON)
        <div class="card">
            <div class="card-body">
                <div class="alert alert-ok"><span>✓</span><span>已赢单{{ $opp->customer_id ? '，点击右上角「转销售订单」开单' : '（未关联客户，请先关联）' }}</span></div>
            </div>
        </div>
    @endif

    <div class="card">
        <div class="card-head"><h2 class="card-title">记跟进</h2></div>
        <div class="card-body">
            <form method="post" action="{{ route('crm.followups.store') }}" class="form-grid">
                @csrf
                <input type="hidden" name="followable_type" value="opportunity">
                <input type="hidden" name="followable_id" value="{{ $opp->id }}">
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
                    <input type="text" name="content" maxlength="1000" placeholder="沟通要点、方案反馈…" required>
                </label>
                <div style="grid-column: 1 / -1">
                    <button class="btn btn-primary" type="submit">保存跟进</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">跟进记录</h2><span class="badge badge-muted">{{ $opp->followUps->count() }} 条</span></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th class="nowrap">时间</th><th>方式</th><th>内容</th><th>下次跟进</th><th>跟进人</th></tr></thead>
                    <tbody>
                    @forelse ($opp->followUps as $f)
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
