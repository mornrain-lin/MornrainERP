@extends('layouts.admin')

@section('title', '多币种')
@section('heading', '多币种与汇率折算')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <form method="GET" class="d-flex gap-2">
        <input type="month" name="period" value="{{ $period }}" class="form-control form-control-sm" style="width:150px">
        <button class="btn btn-sm btn-primary">流水折算</button>
    </form>
    <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#rateModal">登记汇率</button>
</div>

@if(session('ok'))<div class="alert alert-success py-2">{{ session('ok') }}</div>@endif

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="card"><div class="card-header">账户余额（按币种）</div><div class="card-body">
            <table class="table table-sm mb-0">
                <thead><tr><th>币种</th><th>原币余额</th><th>折算 CNY</th></tr></thead>
                <tbody>
                @foreach($accounts['by_currency'] as $currency => $amount)
                    <tr>
                        <td><span class="badge text-bg-light">{{ $currency }}</span></td>
                        <td>{{ number_format($amount, 2) }}</td>
                        <td>{{ number_format(\App\Services\Finance\MultiCurrencyService::convert($amount, $currency), 2) }}</td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot><tr class="fw-bold"><td>本位币合计</td><td></td>
                    <td>{{ number_format($accounts['total_cny'], 2) }}</td></tr></tfoot>
            </table>
        </div></div>
    </div>
    <div class="col-lg-6">
        <div class="card"><div class="card-header">{{ $period }} 流水折算</div><div class="card-body">
            <table class="table table-sm mb-0">
                <thead><tr><th>币种</th><th>收入原币</th><th>支出原币</th><th>收入 CNY</th><th>支出 CNY</th></tr></thead>
                <tbody>
                @foreach($flows['by_currency'] as $row)
                    <tr>
                        <td><span class="badge text-bg-light">{{ $row['currency'] }}</span></td>
                        <td>{{ number_format($row['income'], 2) }}</td>
                        <td>{{ number_format($row['expense'], 2) }}</td>
                        <td>{{ number_format($row['income_cny'], 2) }}</td>
                        <td>{{ number_format($row['expense_cny'], 2) }}</td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot><tr class="fw-bold"><td>净额 CNY</td><td colspan="4">{{ number_format($flows['net_cny'], 2) }}</td></tr></tfoot>
            </table>
        </div></div>
    </div>
</div>

<div class="card"><div class="card-header">最近汇率台账</div><div class="card-body p-0">
    <table class="table table-sm mb-0">
        <thead><tr><th>币种</th><th>日期</th><th>汇率（1 外币 = N CNY）</th><th>来源</th></tr></thead>
        <tbody>
        @foreach($rates as $r)
            <tr><td>{{ $r->currency }}</td><td>{{ $r->rate_date->format('Y-m-d') }}</td>
                <td>{{ $r->rate }}</td><td>{{ $r->source }}</td></tr>
        @endforeach
        </tbody>
    </table>
</div></div>

<div class="modal fade" id="rateModal" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
        <form method="POST" action="{{ route('currencies.rates.store') }}">
        @csrf
        <div class="modal-header"><h5 class="modal-title">登记汇率</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="row g-2">
                <div class="col-4"><input name="currency" class="form-control" placeholder="USD" required pattern="[A-Za-z]{3}"></div>
                <div class="col-4"><input type="date" name="rate_date" class="form-control" value="{{ now()->toDateString() }}" required></div>
                <div class="col-4"><input type="number" step="0.000001" name="rate" class="form-control" placeholder="7.2" required></div>
                <div class="col-12"><input name="note" class="form-control" placeholder="备注"></div>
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
