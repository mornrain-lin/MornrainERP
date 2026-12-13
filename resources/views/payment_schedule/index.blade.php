@extends('layouts.app')

@section('title', '付款计划')
@section('desc', '应付 / 应收排期 · 未来 30 天现金流预测')

@section('actions')
    <a class="btn btn-primary" href="{{ route('payment_schedules.create') }}">＋ 新建排期</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-head">
            <h2 class="card-title">现金流预测（30 天）</h2>
            <span class="badge badge-muted">{{ $forecast['from'] }} ~ {{ $forecast['to'] }}</span>
        </div>
        <div class="card-body">
            <div class="form-grid" style="grid-template-columns: repeat(3, 1fr)">
                <div class="field"><span class="field-label">预计流入</span><div class="strong" style="color:#2f9e44">＋{{ number_format($forecast['inflow'], 2) }}</div></div>
                <div class="field"><span class="field-label">预计流出</span><div class="strong" style="color:#e03131">－{{ number_format($forecast['outflow'], 2) }}</div></div>
                <div class="field"><span class="field-label">净现金流</span><div class="strong">{{ number_format($forecast['net'], 2) }}</div></div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <h2 class="card-title">排期清单</h2>
            <form method="get" action="{{ route('payment_schedules.index') }}" class="inline-form">
                <select name="status" style="width:120px">
                    <option value="">全部状态</option>
                    <option value="planned" {{ $status === 'planned' ? 'selected' : '' }}>未结清</option>
                    <option value="overdue" {{ $status === 'overdue' ? 'selected' : '' }}>已逾期</option>
                    <option value="paid" {{ $status === 'paid' ? 'selected' : '' }}>已结清</option>
                    <option value="cancelled" {{ $status === 'cancelled' ? 'selected' : '' }}>已取消</option>
                </select>
                <button class="btn btn-sm" type="submit">筛选</button>
            </form>
        </div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>排期号</th><th>往来方</th><th>方向</th><th>金额</th><th>应清日</th><th>状态</th><th>关联单</th><th>操作</th></tr></thead>
                    <tbody>
                    @forelse ($schedules as $s)
                        <tr>
                            <td class="mono">{{ $s->schedule_no }}</td>
                            <td>{{ $s->counterparty_type === 'supplier' ? $s->supplier?->name : $s->customer?->name }}</td>
                            <td>{{ $s->direction === 'pay' ? '付款' : '收款' }}</td>
                            <td class="mono">{{ number_format((float) $s->amount, 2) }}</td>
                            <td class="nowrap mono {{ $s->isOverdue() ? 'strong' : 'muted' }}">{{ $s->due_date?->format('Y-m-d') }}</td>
                            <td><span class="badge badge-{{ $s->isOverdue() ? 'danger' : ($s->status === 'paid' ? 'success' : ($s->status === 'cancelled' ? 'muted' : 'warn')) }}">{{ ['planned' => '未结清', 'paid' => '已结清', 'cancelled' => '已取消'][$s->status] ?? $s->status }}</span></td>
                            <td class="muted">{{ $s->reference_no ?: '—' }}</td>
                            <td class="nowrap">
                                @if ($s->status === 'planned')
                                    <form method="post" action="{{ route('payment_schedules.settle', $s) }}" style="display:inline">@csrf<button class="btn btn-sm btn-primary" type="submit">结清</button></form>
                                    <form method="post" action="{{ route('payment_schedules.cancel', $s) }}" style="display:inline">@csrf<button class="btn btn-sm" type="submit" onclick="return confirm('确认取消该排期？')">取消</button></form>
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><div class="empty"><div class="big">💰</div>暂无排期</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($schedules->hasPages())
            <div class="pagination-wrap">{{ $schedules->links() }}</div>
        @endif
    </div>
@endsection
