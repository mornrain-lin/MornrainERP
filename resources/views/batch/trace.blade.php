@extends('layouts.app')

@section('title', '批次追溯 · ' . $batch->batch_no)
@section('desc', '批次号 → 采购 → 供应商 → 领用去向')

@section('actions')
    <a class="btn" href="{{ route('batches.index') }}">返回台账</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-head"><h2 class="card-title">批次信息</h2><span class="badge badge-{{ $batch->status === 'active' ? 'success' : 'muted' }}">{{ ['active' => '在库', 'depleted' => '已耗尽', 'expired' => '已过期'][$batch->status] }}</span></div>
        <div class="card-body">
            <div class="form-grid">
                <div class="field"><span class="field-label">批次号</span><div class="strong mono">{{ $batch->batch_no }}</div></div>
                <div class="field"><span class="field-label">物料</span><div>{{ $batch->product?->name }}</div></div>
                <div class="field"><span class="field-label">供应商</span><div>{{ $batch->supplier?->name ?? '—' }}</div></div>
                <div class="field"><span class="field-label">关联采购单</span><div>@if ($purchase)<a href="{{ route('purchases.show', $purchase) }}">{{ $purchase->po_no ?? $purchase->id }}</a>@else — @endif</div></div>
                <div class="field"><span class="field-label">批总量</span><div class="mono">{{ $batch->received_qty }}</div></div>
                <div class="field"><span class="field-label">剩余量</span><div class="mono">{{ $batch->remaining_qty }}</div></div>
                <div class="field"><span class="field-label">生产日期</span><div class="mono muted">{{ $batch->production_date?->format('Y-m-d') ?? '—' }}</div></div>
                <div class="field"><span class="field-label">效期至</span><div class="mono muted">{{ $batch->expiry_date?->format('Y-m-d') ?? '—' }}</div></div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">入库流水</h2><span class="badge badge-muted">{{ $in->count() }} 条</span></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th class="nowrap">时间</th><th>数量</th><th>关联单</th><th>操作人</th><th>备注</th></tr></thead>
                    <tbody>
                    @forelse ($in as $m)
                        <tr><td class="nowrap mono">{{ $m->occurred_at?->format('Y-m-d H:i') }}</td><td class="mono">{{ $m->quantity }}</td><td class="muted">{{ $m->order_id ?: '—' }}</td><td class="muted">{{ $m->user?->name ?? '—' }}</td><td class="muted">{{ $m->remark }}</td></tr>
                    @empty
                        <tr><td colspan="5"><div class="empty"><div class="big">📥</div>无入库记录</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">出库流水（FEFO 发料去向）</h2><span class="badge badge-muted">{{ $out->count() }} 条</span></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th class="nowrap">时间</th><th>数量</th><th>关联单</th><th>操作人</th><th>备注</th></tr></thead>
                    <tbody>
                    @forelse ($out as $m)
                        <tr><td class="nowrap mono">{{ $m->occurred_at?->format('Y-m-d H:i') }}</td><td class="mono">{{ $m->quantity }}</td><td class="muted">{{ $m->order_id ?: '—' }}</td><td class="muted">{{ $m->user?->name ?? '—' }}</td><td class="muted">{{ $m->remark }}</td></tr>
                    @empty
                        <tr><td colspan="5"><div class="empty"><div class="big">📤</div>暂无出库记录</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if ($stock->count())
    <div class="card">
        <div class="card-head"><h2 class="card-title">现存量（分仓）</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>仓库</th><th>现存量</th><th>安全库存</th></tr></thead>
                    <tbody>
                    @foreach ($stock as $s)
                        <tr><td>{{ $s->warehouse?->name ?? '—' }}</td><td class="mono">{{ $s->stock }}</td><td class="mono muted">{{ $s->safety_stock }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif
@endsection
