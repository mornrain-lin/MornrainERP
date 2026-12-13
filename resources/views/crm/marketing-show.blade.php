@extends('layouts.app')

@section('title', '活动详情')
@section('desc', 'ROI 归因与触达队列')

@section('actions')
    <a class="btn" href="{{ route('crm.marketing') }}">返回列表</a>
    @if ($campaign->status === 'draft')
        <form method="post" action="{{ route('crm.marketing.start', $campaign) }}" class="inline-form">
            @csrf
            <button class="btn btn-primary" type="submit">启动并触达</button>
        </form>
    @elseif ($campaign->status === 'active')
        <form method="post" action="{{ route('crm.marketing.pause', $campaign) }}" class="inline-form">
            @csrf
            <button class="btn" type="submit">暂停</button>
        </form>
    @elseif ($campaign->status === 'paused')
        <form method="post" action="{{ route('crm.marketing.end', $campaign) }}" class="inline-form">
            @csrf
            <button class="btn" type="submit">结束</button>
        </form>
    @endif
@endsection

@section('content')
    <div class="card">
        <div class="card-head">
            <h2 class="card-title">{{ $campaign->name }}</h2>
            <span class="badge badge-{{ $campaign->status === 'active' ? 'success' : 'muted' }}">
                {{ ['draft' => '草稿', 'active' => '进行中', 'paused' => '已暂停', 'ended' => '已结束'][$campaign->status] ?? $campaign->status }}
            </span>
        </div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <tbody>
                        <tr><td class="muted">渠道</td><td>{{ $campaign->channel }}</td></tr>
                        <tr><td class="muted">预算</td><td class="mono">{{ number_format((float) $campaign->budget, 2) }}</td></tr>
                        <tr><td class="muted">期间</td><td class="mono">{{ $campaign->start_at?->format('Y-m-d') ?? '—' }} ~ {{ $campaign->end_at?->format('Y-m-d') ?? '—' }}</td></tr>
                        <tr><td class="muted">分群规则</td><td>{{ $campaign->segment_rule ? json_encode($campaign->segment_rule, JSON_UNESCAPED_UNICODE) : '全部未流失/未转化线索' }}</td></tr>
                        <tr><td class="muted">负责人</td><td>{{ $campaign->owner?->name ?? '—' }}</td></tr>
                        @if ($campaign->remark)
                            <tr><td class="muted">备注</td><td>{{ $campaign->remark }}</td></tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">ROI 归因</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr><th>预算</th><th>触达</th><th>已送达</th><th>已转化</th><th>转化率</th><th>归因收入</th><th>ROI</th></tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="mono">{{ number_format($roi['budget'], 2) }}</td>
                            <td class="strong">{{ $roi['touches'] }}</td>
                            <td>{{ $roi['sent'] }}</td>
                            <td>{{ $roi['converted'] }}</td>
                            <td class="strong">{{ $roi['conversion_rate'] }}%</td>
                            <td class="mono">{{ number_format($roi['revenue'], 2) }}</td>
                            <td class="mono {{ $roi['roi'] >= 0 ? 'strong' : '' }}">
                                {{ $roi['roi'] >= 0 ? '+' : '' }}{{ number_format($roi['roi'], 2) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">触达队列</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr><th>编号</th><th>渠道</th><th>状态</th><th>线索</th><th class="nowrap">送达时间</th></tr>
                    </thead>
                    <tbody>
                    @forelse ($campaign->touchRecords as $t)
                        <tr>
                            <td class="mono">{{ $t->touch_no }}</td>
                            <td>{{ $t->channel }}</td>
                            <td>{{ $t->status }}</td>
                            <td>{{ $t->lead?->name ?? '—' }}</td>
                            <td class="nowrap mono muted">{{ $t->sent_at?->format('Y-m-d H:i') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="empty"><div class="big">📭</div>暂无触达，启动活动后按分群规则入队</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
