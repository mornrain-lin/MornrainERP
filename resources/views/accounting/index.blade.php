@extends('layouts.admin')

@section('title', '会计凭证 · 总账')
@section('heading', '会计凭证与总账')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <form method="GET" class="d-flex gap-2">
        <input type="month" name="period" value="{{ $period }}" class="form-control form-control-sm" style="width:150px">
        <button class="btn btn-sm btn-primary">试算平衡</button>
    </form>
    <div>
        <a href="{{ route('accounting.accounts') }}" class="btn btn-sm btn-outline-secondary">科目管理</a>
        <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#voucherModal">新增凭证</button>
    </div>
</div>

@if(session('ok'))<div class="alert alert-success py-2">{{ session('ok') }}</div>@endif

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card"><div class="card-header">试算平衡表 · {{ $trial['period'] }}</div>
        <div class="card-body p-0">
            <table class="table table-sm table-striped mb-0">
                <thead><tr><th>科目</th><th>类别</th><th>借方发生</th><th>贷方发生</th><th>期末余额</th></tr></thead>
                <tbody>
                @foreach($trial['rows'] as $row)
                    <tr>
                        <td>{{ $row->code }} {{ $row->name }}</td>
                        <td><span class="badge text-bg-light">{{ $row->category }}</span></td>
                        <td>{{ number_format((float)$row->debit_amount, 2) }}</td>
                        <td>{{ number_format((float)$row->credit_amount, 2) }}</td>
                        <td>{{ number_format((float)$row->end_balance, 2) }}</td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot class="table-group-dark"><tr class="fw-bold">
                    <td>合计</td><td></td>
                    <td>{{ number_format($trial['total_debit'], 2) }}</td>
                    <td>{{ number_format($trial['total_credit'], 2) }}</td><td></td>
                </tr></tfoot>
            </table>
        </div></div>
        <div class="mt-2">
            @if($trial['balanced'])
                <span class="badge text-bg-success">借贷平衡 ✓</span>
            @else
                <span class="badge text-bg-danger">借贷不平衡 ✗</span>
            @endif
            <form method="POST" action="{{ route('accounting.close') }}" class="d-inline">
                @csrf
                <button class="btn btn-sm btn-outline-dark" onclick="return confirm('结账后该期间拒绝新过账，确定？')">结账 {{ $period }}</button>
            </form>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card"><div class="card-header">最近凭证</div><div class="card-body p-0">
            <table class="table table-sm mb-0">
                <thead><tr><th>凭证号</th><th>日期</th><th>字</th><th>状态</th><th>操作</th></tr></thead>
                <tbody>
                @foreach($vouchers as $v)
                    <tr>
                        <td>{{ $v->voucher_no }}</td><td>{{ $v->voucher_date->format('m-d') }}</td>
                        <td>{{ $v->word }}</td>
                        <td>
                            @if($v->status==='posted')<span class="badge text-bg-success">已过账</span>
                            @elseif($v->status==='void')<span class="badge text-bg-secondary">已作废</span>
                            @else<span class="badge text-bg-warning">草稿</span>@endif
                        </td>
                        <td>
                            @if($v->status==='draft')
                                <form method="POST" action="{{ route('accounting.voucher.post', $v) }}" class="d-inline">
                                    @csrf<button class="btn btn-sm btn-outline-primary" onclick="return confirm('过账将写入总账，确定？')">过账</button>
                                </form>
                                <form method="POST" action="{{ route('accounting.voucher.void', $v) }}" class="d-inline" data-confirm="作废草稿？">
                                    @csrf<button class="btn btn-sm btn-outline-danger">作废</button>
                                </form>
                            @elseif($v->status==='posted')
                                <form method="POST" action="{{ route('accounting.voucher.void', $v) }}" class="d-inline">
                                    @csrf<button class="btn btn-sm btn-outline-danger" onclick="return confirm('红字冲销并回滚余额，确定？')">作废</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div></div>
    </div>
</div>

<div class="modal fade" id="voucherModal" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
        <form method="POST" action="{{ route('accounting.voucher.store') }}">
        @csrf
        <div class="modal-header"><h5 class="modal-title">新增凭证</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="row g-2 mb-2">
                <div class="col-6"><input type="date" name="voucher_date" value="{{ now()->toDateString() }}" class="form-control" required></div>
                <div class="col-3">
                    <select name="word" class="form-control" required>
                        <option value="记">记字</option><option value="收">收字</option>
                        <option value="付">付字</option><option value="转">转字</option>
                    </select>
                </div>
                <div class="col-3"><input name="attachment_count" class="form-control" placeholder="附件数"></div>
            </div>
            <table class="table table-sm" id="voucherLines">
                <thead><tr><th>科目</th><th>借方</th><th>贷方</th><th>摘要</th><th></th></tr></thead>
                <tbody></tbody>
            </table>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="addLine()">+ 添加分录行</button>
            <input type="hidden" name="lines" id="linesData">
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" data-bs-dismiss="modal">取消</button>
            <button class="btn btn-primary">保存草稿</button>
        </div>
        </form>
    </div></div>
</div>
@endsection

@section('scripts')
<script>
var accounts = @json($accounts);
function esc(s){ return String(s==null?'':s).replace(/[&<>"']/g, function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];}); }
function addLine() {
    var tbody = document.querySelector('#voucherLines tbody');
    var tr = document.createElement('tr');
    tr.innerHTML = '<td><select name="lines_tmp[]" class="form-select form-select-sm">' +
        accounts.map(function(a){ return '<option value="'+a.id+'">'+esc(a.code)+' '+esc(a.name)+'</option>'; }).join('') +
        '</select></td>' +
        '<td><input type="number" step="0.01" name="lines_tmp_debit[]" class="form-control form-control-sm" min="0"></td>' +
        '<td><input type="number" step="0.01" name="lines_tmp_credit[]" class="form-control form-control-sm" min="0"></td>' +
        '<td><input name="lines_tmp_summary[]" class="form-control form-control-sm" required></td>' +
        '<td><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest(\'tr\').remove()">×</button></td>';
    tbody.appendChild(tr);
}
document.querySelector('#voucherModal').addEventListener('show.bs.modal', function(){ addLine(); addLine(); });
document.querySelector('#voucherModal form').addEventListener('submit', function() {
    var rows = document.querySelectorAll('#voucherLines tbody tr');
    var data = [];
    rows.forEach(function(tr) {
        data.push({
            account_id: tr.querySelector('select').value,
            debit: tr.querySelectorAll('input[type=number]')[0].value || 0,
            credit: tr.querySelectorAll('input[type=number]')[1].value || 0,
            summary: tr.querySelectorAll('input[type=text], input:not([type=number])')[0].value
        });
    });
    document.getElementById('linesData').value = JSON.stringify(data);
});
</script>
@endsection
