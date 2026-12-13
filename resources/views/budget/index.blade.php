@extends('layouts.admin')

@section('title', '预算与折旧')
@section('heading', '预算管理与固资折旧')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <form method="GET" class="d-flex gap-2">
        <input type="month" name="period" value="{{ $period }}" class="form-control form-control-sm" style="width:150px">
        <button class="btn btn-sm btn-primary">预算对比</button>
    </form>
    <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#budgetModal">编制预算</button>
</div>

@if(session('ok'))<div class="alert alert-success py-2">{{ session('ok') }}</div>@endif

<div class="row g-3 mb-3">
    <div class="col-4"><div class="card"><div class="card-body text-center">
        <div class="text-muted small">{{ $period }} 预算总额</div>
        <div class="fs-4 fw-bold">{{ number_format($comparison['total_budget'], 2) }}</div></div></div></div>
    <div class="col-4"><div class="card"><div class="card-body text-center">
        <div class="text-muted small">实际执行</div>
        <div class="fs-4 fw-bold">{{ number_format($comparison['total_actual'], 2) }}</div></div></div></div>
    <div class="col-4"><div class="card"><div class="card-body text-center">
        <div class="text-muted small">状态</div>
        @if($comparison['overdraft'])
            <div class="fs-4 fw-bold text-danger">超支</div>
        @else
            <div class="fs-4 fw-bold text-success">可控</div>
        @endif
    </div></div></div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card"><div class="card-header">预算执行明细</div><div class="card-body p-0">
            <table class="table table-sm mb-0">
                <thead><tr><th>期间</th><th>部门</th><th>预算</th><th>实际</th><th>执行率</th></tr></thead>
                <tbody>
                @foreach($comparison['rows'] as $row)
                    <tr>
                        <td>{{ $row->period }}</td><td>{{ $row->department ?? '全公司' }}</td>
                        <td>{{ number_format((float)$row->budget_amount, 2) }}</td>
                        <td>{{ number_format((float)$row->actual_amount, 2) }}</td>
                        <td>
                            @php $rate = (float)$row->budget_amount > 0 ? (float)$row->actual_amount / (float)$row->budget_amount * 100 : 0; @endphp
                            <span class="{{ $rate > 100 ? 'text-danger' : '' }}">{{ number_format($rate, 1) }}%</span>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div></div>
    </div>
    <div class="col-lg-6">
        <div class="card"><div class="card-header">最近折旧计提</div><div class="card-body p-0">
            <table class="table table-sm mb-0">
                <thead><tr><th>资产</th><th>期间</th><th>月折旧</th><th>累计</th><th>净值</th></tr></thead>
                <tbody>
                @foreach($depreciations as $d)
                    <tr>
                        <td>{{ $d->asset->name }}</td><td>{{ $d->period }}</td>
                        <td>{{ number_format((float)$d->monthly_amount, 2) }}</td>
                        <td>{{ number_format((float)$d->accumulated, 2) }}</td>
                        <td>{{ number_format((float)$d->net_value, 2) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div></div>
    </div>
</div>

<div class="modal fade" id="budgetModal" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
        <form method="POST" action="{{ route('budgets.store') }}">
        @csrf
        <div class="modal-header"><h5 class="modal-title">编制预算</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="row g-2">
                <div class="col-6"><input type="month" name="period" value="{{ $period }}" class="form-control" required></div>
                <div class="col-6"><input name="department" class="form-control" placeholder="部门（空=全公司）"></div>
                <div class="col-12"><input type="number" step="0.01" name="budget_amount" class="form-control" placeholder="预算金额" required></div>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" data-bs-dismiss="modal">取消</button>
            <button class="btn btn-primary">保存</button>
        </div>
        </form>
    </div></div>
</div>
@endsection
