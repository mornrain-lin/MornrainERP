@extends('layouts.app')

@section('title', '批次追溯')
@section('desc', '批次台账 · FEFO 效期先出发料 · 效期预警')

@section('actions')
    <div style="display:flex;gap:8px">
        <a class="btn btn-primary" href="{{ route('batches.create') }}">＋ 收货入库</a>
        <form method="post" action="{{ route('batches.expire') }}" style="display:inline">@csrf<button class="btn" type="submit">效期巡检</button></form>
    </div>
@endsection

@section('content')
    <div class="card">
        <div class="card-head">
            <h2 class="card-title">FEFO 发料</h2>
        </div>
        <div class="card-body">
            <form method="post" action="{{ route('batches.issue') }}" class="form-grid">
                @csrf
                <label class="field">
                    <span class="field-label req">物料</span>
                    <select name="product_id" required>
                        <option value="">请选择</option>
                        @foreach (\App\Models\Product::orderBy('name')->get() as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
                    </select>
                </label>
                <label class="field">
                    <span class="field-label req">发料数量</span>
                    <input type="number" name="qty" min="1" required>
                </label>
                <label class="field">
                    <span class="field-label">仓库</span>
                    <select name="warehouse_id">
                        <option value="">请选择</option>
                        @foreach (\App\Models\Warehouse::orderBy('name')->get() as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach
                    </select>
                </label>
                <div style="grid-column: 1 / -1">
                    <button class="btn btn-primary" type="submit">按 FEFO 发料</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <h2 class="card-title">批次台账</h2>
            <form method="get" action="{{ route('batches.index') }}" class="inline-form">
                <select name="status" style="width:120px">
                    <option value="">全部状态</option>
                    <option value="active" {{ $status === 'active' ? 'selected' : '' }}>在库</option>
                    <option value="depleted" {{ $status === 'depleted' ? 'selected' : '' }}>已耗尽</option>
                    <option value="expired" {{ $status === 'expired' ? 'selected' : '' }}>已过期</option>
                </select>
                <button class="btn btn-sm" type="submit">筛选</button>
            </form>
        </div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>批次号</th><th>物料</th><th>供应商</th><th>批总量</th><th>剩余</th><th>生产日期</th><th>效期</th><th>状态</th><th>操作</th></tr></thead>
                    <tbody>
                    @forelse ($lots as $lot)
                        <tr>
                            <td class="mono">{{ $lot->batch_no }}</td>
                            <td>{{ $lot->product?->name }}</td>
                            <td class="muted">{{ $lot->supplier?->name ?? '—' }}</td>
                            <td class="mono">{{ $lot->received_qty }}</td>
                            <td class="mono {{ $lot->remaining_qty <= 0 ? 'strong' : '' }}">{{ $lot->remaining_qty }}</td>
                            <td class="nowrap mono muted">{{ $lot->production_date?->format('Y-m-d') ?? '—' }}</td>
                            <td class="nowrap mono {{ $lot->expiry_date && $lot->expiry_date->isPast() ? 'strong' : 'muted' }}">{{ $lot->expiry_date?->format('Y-m-d') ?? '—' }}</td>
                            <td><span class="badge badge-{{ $lot->status === 'active' ? 'success' : ($lot->status === 'expired' ? 'danger' : 'muted') }}">{{ ['active' => '在库', 'depleted' => '已耗尽', 'expired' => '已过期'][$lot->status] }}</span></td>
                            <td class="nowrap"><a class="btn btn-sm" href="{{ route('batches.trace', $lot) }}">追溯</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="9"><div class="empty"><div class="big">🏷️</div>暂无批次</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($lots->hasPages())
            <div class="pagination-wrap">{{ $lots->links() }}</div>
        @endif
    </div>
@endsection
