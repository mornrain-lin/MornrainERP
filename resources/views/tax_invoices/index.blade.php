@extends('layouts.admin')

@section('title', '税务发票')
@section('heading', '税务发票台账')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <form method="GET" class="d-flex gap-2">
        <input type="month" name="period" value="{{ $period }}" class="form-control form-control-sm" style="width:150px">
        <button class="btn btn-sm btn-primary">税额汇总</button>
    </form>
    <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#issueModal">开具发票</button>
</div>

@if(session('ok'))<div class="alert alert-success py-2">{{ session('ok') }}</div>@endif

<div class="row g-3 mb-3">
    <div class="col-3"><div class="card"><div class="card-body text-center">
        <div class="text-muted small">{{ $period }} 发票数</div>
        <div class="fs-4 fw-bold">{{ $summary['count'] }}</div></div></div></div>
    <div class="col-3"><div class="card"><div class="card-body text-center">
        <div class="text-muted small">不含税金额</div>
        <div class="fs-4 fw-bold">{{ number_format($summary['amount'], 2) }}</div></div></div></div>
    <div class="col-3"><div class="card"><div class="card-body text-center">
        <div class="text-muted small">税额合计</div>
        <div class="fs-4 fw-bold text-danger">{{ number_format($summary['tax'], 2) }}</div></div></div></div>
    <div class="col-3"><div class="card"><div class="card-body text-center">
        <div class="text-muted small">价税合计</div>
        <div class="fs-4 fw-bold">{{ number_format($summary['total'], 2) }}</div></div></div></div>
</div>

<div class="card"><div class="card-body p-0">
    <table class="table table-sm table-striped mb-0">
        <thead><tr><th>发票号</th><th>日期</th><th>购方</th><th>不含税</th><th>税率%</th><th>税额</th><th>价税合计</th><th>状态</th><th>操作</th></tr></thead>
        <tbody>
        @foreach($invoices as $inv)
            <tr>
                <td>{{ $inv->invoice_no }}</td><td>{{ $inv->issue_date->format('Y-m-d') }}</td>
                <td>{{ $inv->buyer_name }}</td>
                <td>{{ number_format((float)$inv->amount, 2) }}</td>
                <td>{{ $inv->tax_rate }}</td>
                <td>{{ number_format((float)$inv->tax_amount, 2) }}</td>
                <td>{{ number_format((float)$inv->total, 2) }}</td>
                <td>
                    @if($inv->status==='issued')<span class="badge text-bg-success">已开具</span>
                    @else<span class="badge text-bg-secondary">已作废</span>@endif
                </td>
                <td>
                    @if($inv->status==='issued')
                    <form method="POST" action="{{ route('tax_invoices.void', $inv) }}" class="d-inline">
                        @csrf<button class="btn btn-sm btn-outline-danger" onclick="return confirm('作废后不再计入税额汇总，确定？')">作废</button>
                    </form>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div></div>

<div class="modal fade" id="issueModal" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
        <form method="POST" action="{{ route('tax_invoices.store') }}">
        @csrf
        <div class="modal-header"><h5 class="modal-title">开具发票</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="row g-2">
                <div class="col-6"><input type="date" name="issue_date" value="{{ now()->toDateString() }}" class="form-control" required></div>
                <div class="col-6"><input name="buyer_name" class="form-control" placeholder="购方名称" required></div>
                <div class="col-6"><input name="buyer_tax_no" class="form-control" placeholder="购方税号"></div>
                <div class="col-6"><input type="number" step="0.01" name="amount" class="form-control" placeholder="不含税金额" required></div>
                <div class="col-6"><input type="number" step="0.1" name="tax_rate" class="form-control" placeholder="税率 %" required></div>
                <div class="col-6">
                    <select name="invoice_type" class="form-select" required>
                        <option value="output">销项</option><option value="input">进项</option>
                    </select>
                </div>
                <div class="col-6"><input name="note" class="form-control" placeholder="备注"></div>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" data-bs-dismiss="modal">取消</button>
            <button class="btn btn-primary">开具</button>
        </div>
        </form>
    </div></div>
</div>
@endsection
