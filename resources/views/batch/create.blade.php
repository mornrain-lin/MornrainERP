@extends('layouts.app')

@section('title', '批次收货入库')
@section('desc', '按采购单登记批次（批号 / 生产日期 / 效期）')

@section('content')
    <div class="card">
        <div class="card-head"><h2 class="card-title">批次入库</h2></div>
        <div class="card-body">
            <form method="post" action="{{ route('batches.store') }}" class="form-grid">
                @csrf
                <label class="field">
                    <span class="field-label req">批次号</span>
                    <input type="text" name="batch_no" maxlength="64" required placeholder="供应商批号">
                </label>
                <label class="field">
                    <span class="field-label req">物料</span>
                    <select name="product_id" required>
                        <option value="">请选择</option>
                        @foreach ($products as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
                    </select>
                </label>
                <label class="field">
                    <span class="field-label">供应商</span>
                    <select name="supplier_id">
                        <option value="">请选择</option>
                        @foreach ($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
                    </select>
                </label>
                <label class="field">
                    <span class="field-label">关联采购单</span>
                    <select name="purchase_order_id">
                        <option value="">无</option>
                        @foreach ($purchaseOrders as $po)<option value="{{ $po->id }}">{{ $po->po_no ?? $po->id }}</option>@endforeach
                    </select>
                </label>
                <label class="field">
                    <span class="field-label">入库仓库</span>
                    <select name="warehouse_id">
                        <option value="">请选择</option>
                        @foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach
                    </select>
                </label>
                <label class="field">
                    <span class="field-label req">入库数量</span>
                    <input type="number" name="received_qty" min="1" required>
                </label>
                <label class="field">
                    <span class="field-label">生产日期</span>
                    <input type="date" name="production_date">
                </label>
                <label class="field">
                    <span class="field-label">效期至</span>
                    <input type="date" name="expiry_date">
                </label>
                <label class="field" style="grid-column: 1 / -1">
                    <span class="field-label">备注</span>
                    <input type="text" name="remark" maxlength="500">
                </label>
                <div style="grid-column: 1 / -1">
                    <button class="btn btn-primary" type="submit">入库</button>
                    <a class="btn" href="{{ route('batches.index') }}">取消</a>
                </div>
            </form>
        </div>
    </div>
@endsection
