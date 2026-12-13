@extends('layouts.app')

@section('title', '询价比价')
@section('desc', '供应商 RFQ → 比价 → 定标')

@section('actions')
    <a class="btn btn-primary" href="{{ route('rfqs.create') }}">＋ 新建询价</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-head"><h2 class="card-title">进行中的询价</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>询价单号</th><th>标题</th><th>供应商</th><th>报价总价</th><th>期望总价</th><th>状态</th><th>操作</th></tr></thead>
                    <tbody>
                    @forelse ($rfqs as $rfq)
                        <tr>
                            <td class="mono">{{ $rfq->rfq_no }}</td>
                            <td>{{ $rfq->title }}</td>
                            <td>{{ $rfq->supplier?->name }}</td>
                            <td class="mono">{{ number_format($rfq->quotedTotal(), 2) }}</td>
                            <td class="mono muted">{{ number_format((float) $rfq->expected_total, 2) }}</td>
                            <td><span class="badge badge-info">{{ ['open' => '待报价', 'compared' => '已比价'][$rfq->status] ?? $rfq->status }}</span></td>
                            <td class="nowrap">
                                <a class="btn btn-sm" href="{{ route('rfqs.show', $rfq) }}">查看</a>
                                @if ($rfq->status === 'open' || $rfq->status === 'compared')
                                    <a class="btn btn-sm" href="{{ route('rfqs.compare', ['ids' => $rfq->id]) }}">比价</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="empty"><div class="big">📋</div>暂无进行中的询价</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
