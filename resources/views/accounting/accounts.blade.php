@extends('layouts.admin')

@section('title', '科目管理')
@section('heading', '会计科目')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <span class="text-muted">科目编码唯一；类别决定余额方向（资产/成本=借方，其余=贷方）</span>
    <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#accountModal">新增科目</button>
</div>

<div class="card"><div class="card-body">
    <table class="table table-sm table-striped">
        <thead><tr><th>编码</th><th>名称</th><th>类别</th><th>余额方向</th><th>期初余额</th><th>启用日期</th></tr></thead>
        <tbody>
        @foreach($accounts as $a)
            <tr>
                <td>{{ $a->code }}</td><td>{{ $a->name }}</td>
                <td><span class="badge text-bg-light">{{ $a->category }}</span></td>
                <td>{{ $a->direction }}</td>
                <td>{{ number_format((float)$a->beginning_balance, 2) }}</td>
                <td>{{ $a->opened_on?->format('Y-m-d') ?? '—' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div></div>

<div class="modal fade" id="accountModal" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
        <form method="POST" action="{{ route('accounting.account.store') }}">
        @csrf
        <div class="modal-header"><h5 class="modal-title">新增科目</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="row g-2">
                <div class="col-6"><input name="code" class="form-control" placeholder="如 1001" required></div>
                <div class="col-6"><input name="name" class="form-control" placeholder="科目名称" required></div>
                <div class="col-6">
                    <select name="category" class="form-control" required>
                        <option value="asset">资产</option><option value="liability">负债</option>
                        <option value="equity">权益</option><option value="cost">成本</option>
                        <option value="profit_loss">损益</option>
                    </select>
                </div>
                <div class="col-3">
                    <select name="direction" class="form-control" required>
                        <option value="debit">借方余额</option><option value="credit">贷方余额</option>
                    </select>
                </div>
                <div class="col-3"><input type="number" step="0.01" name="beginning_balance" class="form-control" min="0" placeholder="期初"></div>
                <div class="col-12"><input type="date" name="opened_on" class="form-control"></div>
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
