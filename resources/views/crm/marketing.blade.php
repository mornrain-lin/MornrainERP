@extends('layouts.app')

@section('title', '营销自动化')
@section('desc', '营销活动：分群触达、线索评分、ROI 归因')

@section('actions')
    <a class="btn btn-primary" href="{{ route('crm.marketing.create') }}">＋ 新建活动</a>
    <form method="post" action="{{ route('crm.marketing.rescore') }}" class="inline-form">
        @csrf
        <button class="btn" type="submit">重算线索评分</button>
    </form>
@endsection

@section('content')
    <div class="card">
        <div class="card-head">
            <h2 class="card-title">活动概览</h2>
        </div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr><th>进行中活动</th><th>待触达</th><th>归因收入</th></tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="strong">{{ $summary['active'] }}</td>
                            <td class="strong">{{ $summary['queued'] }}</td>
                            <td class="strong">{{ number_format($summary['revenue'], 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">活动台账</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr><th>活动名称</th><th>渠道</th><th>预算</th><th>状态</th><th>负责人</th><th>操作</th></tr>
                    </thead>
                    <tbody>
                    @forelse ($campaigns as $c)
                        @php
                            $statusMap = [
                                'draft' => ['草稿', 'muted'], 'active' => ['进行中', 'success'],
                                'paused' => ['已暂停', 'warn'], 'ended' => ['已结束', 'muted'],
                            ];
                            [$label, $tone] = $statusMap[$c->status] ?? ['未知', 'gray'];
                        @endphp
                        <tr>
                            <td class="strong">{{ $c->name }}</td>
                            <td>{{ $c->channel }}</td>
                            <td class="mono">{{ number_format((float) $c->budget, 2) }}</td>
                            <td><span class="badge badge-{{ $tone }}">{{ $label }}</span></td>
                            <td class="muted">{{ $c->owner?->name ?? '—' }}</td>
                            <td class="nowrap">
                                <a class="btn btn-sm" href="{{ route('crm.marketing.show', $c) }}">详情</a>
                                @if ($c->status === 'draft')
                                    <form method="post" action="{{ route('crm.marketing.start', $c) }}" class="inline-form">
                                        @csrf
                                        <button class="btn btn-sm btn-primary" type="submit">启动</button>
                                    </form>
                                @elseif ($c->status === 'active')
                                    <form method="post" action="{{ route('crm.marketing.pause', $c) }}" class="inline-form">
                                        @csrf
                                        <button class="btn btn-sm" type="submit">暂停</button>
                                    </form>
                                @elseif ($c->status === 'paused')
                                    <form method="post" action="{{ route('crm.marketing.end', $c) }}" class="inline-form">
                                        @csrf
                                        <button class="btn btn-sm" type="submit">结束</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty"><div class="big">📣</div>暂无活动，点击右上角新建</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
