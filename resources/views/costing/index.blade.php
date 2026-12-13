@extends('layouts.admin')

@section('title', '标准成本 · BOM · MRP')
@section('heading', '标准成本核算与物料需求计划')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <span class="text-muted">标准成本差异：价格差异 =（实际价−标准价）×实收；用量差异 =（实耗−标准）×标准价</span>
    <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#bomModal">建立 BOM</button>
</div>

@if(session('ok'))<div class="alert alert-success py-2">{{ session('ok') }}</div>@endif

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card"><div class="card-header">最近成本差异</div><div class="card-body p-0">
            <table class="table table-sm mb-0">
                <thead><tr><th>单号</th><th>类型</th><th>商品</th><th>差异额</th></tr></thead>
                <tbody>
                @foreach($variances as $v)
                    <tr>
                        <td>{{ $v->variance_no }}</td>
                        <td><span class="badge text-bg-light">{{ $v->variance_type }}</span></td>
                        <td>{{ $v->product->name }}</td>
                        <td class="{{ $v->variance_amount >= 0 ? 'text-danger' : 'text-success' }}">
                            {{ number_format((float)$v->variance_amount, 2) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div></div>
    </div>
    <div class="col-lg-6">
        <div class="card"><div class="card-header">BOM 物料清单</div><div class="card-body p-0">
            <table class="table table-sm mb-0">
                <thead><tr><th>成品</th><th>行</th><th>物料</th><th>单耗</th><th>损耗%</th></tr></thead>
                <tbody>
                @foreach($boms as $bom)
                    @foreach($bom->items as $item)
                        <tr>
                            <td>{{ $bom->product->name }}</td><td>{{ $item->id }}</td>
                            <td>{{ $item->material->name }}</td>
                            <td>{{ $item->qty_per }}</td><td>{{ $item->scrap_rate }}</td>
                        </tr>
                    @endforeach
                @endforeach
                </tbody>
            </table>
        </div></div>
    </div>
</div>

<div class="modal fade" id="bomModal" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
        <form method="POST" action="{{ route('costing.bom.store') }}">
        @csrf
        <div class="modal-header"><h5 class="modal-title">建立 BOM</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <select name="product_id" class="form-select mb-2" required>
                <option value="">选择成品</option>
                @foreach(\App\Models\Product::where('is_active', true)->get() as $p)
                    <option value="{{ $p->id }}">{{ $p->sku }} {{ $p->name }}</option>
                @endforeach
            </select>
            <table class="table table-sm" id="bomItems">
                <thead><tr><th>物料</th><th>单耗</th><th>损耗%</th><th></th></tr></thead>
                <tbody></tbody>
            </table>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="addItem()">+ 物料行</button>
            <input type="hidden" name="items" id="itemsData">
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" data-bs-dismiss="modal">取消</button>
            <button class="btn btn-primary">保存 BOM</button>
        </div>
        </form>
    </div></div>
</div>
@endsection

@section('scripts')
<script>
var products = @json(\App\Models\Product::where('is_active', true)->get());
function esc(s){ return String(s==null?'':s).replace(/[&<>"']/g, function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];}); }
function addItem() {
    var tr = document.createElement('tr');
    tr.innerHTML = '<td><select name="items_tmp[]" class="form-select form-select-sm">' +
        products.map(function(p){ return '<option value="'+p.id+'">'+esc(p.sku)+' '+esc(p.name)+'</option>'; }).join('') +
        '</select></td>' +
        '<td><input type="number" step="0.0001" name="items_qty_per[]" class="form-control form-control-sm" required></td>' +
        '<td><input type="number" step="0.1" name="items_scrap[]" class="form-control form-control-sm" value="0"></td>' +
        '<td><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest(\'tr\').remove()">×</button></td>';
    document.querySelector('#bomItems tbody').appendChild(tr);
}
document.querySelector('#bomModal').addEventListener('show.bs.modal', function(){ addItem(); });
document.querySelector('#bomModal form').addEventListener('submit', function() {
    var rows = document.querySelectorAll('#bomItems tbody tr');
    var data = [];
    rows.forEach(function(tr) {
        data.push({
            material_product_id: tr.querySelector('select').value,
            qty_per: tr.querySelectorAll('input')[0].value,
            scrap_rate: tr.querySelectorAll('input')[1].value || 0
        });
    });
    document.getElementById('itemsData').value = JSON.stringify(data);
});
</script>
@endsection
