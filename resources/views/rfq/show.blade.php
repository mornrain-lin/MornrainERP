@extends('layouts.app')

@section('title', '询价单 {{ $rfq->rfq_no }}')
@section('desc', '报价明细 · 总价 {{ number_format($rfq->quotedTotal(), 2) }}')

@section('actions')
    <a class="btn" href="{{ route('rfqs.index') }}">返回列表</a>
    @if ($rfq->status === 'open' || $rfq->status === 'compared')
        <a class="btn btn-primary" href="{{ route('rfqs.compare', ['ids' => $rfq->id]) }}">比价视图</a>
        <form method="post" action="{{ route('rfqs.award', $rfq) }}" class="inline-form"
              onsubmit="return confirm('确认定标给 '.$rfq->supplier->name.'？同题其余询价将自动取消。')">
            @csrf
            <button class="btn btn-primary" type="submit">定标</button>
        </form>
    @endif
@endsection

@section('content')
    <div class="card">
        <div class="card-head">
            <h2 class="card-title">{{ $rfq->title }}</h2>
            <span class="badge badge-{{ $rfq->status === 'awarded' ? 'success' : 'info' }}">
                {{ ['open' => '待报价', 'compared' => '已比价', 'awarded' => '已定标', 'cancelled' => '已取消'][$rfq->status] ?? $rfq->status }}
            </span>
        </div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <tbody>
                        <tr><td class="muted">供应商</td><td>{{ $rfq->supplier?->name }}</td></tr>
                        <tr><td class="muted">期望总价</td><td class="mono">{{ number_format((float) $rfq->expected_total, 2) }}</td></tr>
                        <tr><td class="muted">报价总价</td><td class="mono strong">{{ number_format($rfq->quotedTotal(), 2) }}</td></tr>
                        @if ($rfq->remark)<tr><td class="muted">备注</td><td>{{ $rfq->remark }}</td></tr>@endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">报价明细</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>商品</th><th>数量</th><th>报价单价</th><th>小计</th><th>承诺交期</th></tr></thead>
                    <tbody>
                    @forelse ($rfq->items as $item)
                        <tr>
                            <td>{{ $item->product?->sku }} · {{ $item->product?->name }}</td>
                            <td>{{ $item->qty }}</td>
                            <td class="mono">{{ number_format((float) $item->quoted_price, 2) }}</td>
                            <td class="mono">{{ number_format((float) $item->qty * (float) $item->quoted_price, 2) }}</td>
                            <td class="muted">{{ $item->delivery_days ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="empty"><div class="big">📭</div>暂无报价明细</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
