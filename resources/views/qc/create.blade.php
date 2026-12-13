@extends('layouts.app')

@section('title', '新建质检单')
@section('desc', 'IQC 来料检 / OQC 出货检')

@section('actions')
    <a class="btn" href="{{ route('qc.index') }}">返回列表</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-head"><h2 class="card-title">质检信息</h2></div>
        <div class="card-body">
            <form method="post" action="{{ route('qc.store') }}">
                @csrf
                <div class="form-grid">
                    <label class="field">
                        <span class="field-label req">类型</span>
                        <select name="type" required>
                            @foreach (\App\Models\QcInspection::TYPES as $k => $v)
                                <option value="{{ $k }}">{{ $v }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="field">
                        <span class="field-label req">商品</span>
                        <select name="product_id" required>
                            @foreach ([\App\Models\Product::query()->where('is_active', true)->get()] as $products)
                                @foreach ($products as $p)
                                    <option value="{{ $p->id }}">{{ $p->sku }} · {{ $p->name }}</option>
                                @endforeach
                            @endforeach
                        </select>
                    </label>
                    <label class="field">
                        <span class="field-label">供应商（IQC）</span>
                        <select name="supplier_id">
                            <option value="">—</option>
                            @foreach (\App\Models\Supplier::where('is_active', true)->get() as $s)
                                <option value="{{ $s->id }}">{{ $s->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="field">
                        <span class="field-label">采购单（IQC）</span>
                        <input type="number" name="purchase_order_id" min="0">
                    </label>
                    <label class="field">
                        <span class="field-label">销售单（OQC）</span>
                        <input type="number" name="sale_order_id" min="0">
                    </label>
                    <label class="field">
                        <span class="field-label req">抽检数量</span>
                        <input type="number" name="sample_qty" min="1" required>
                    </label>
                    <label class="field">
                        <span class="field-label">检验员</span>
                        <input type="text" name="inspector" maxlength="60">
                    </label>
                </div>

                <h3 style="margin:16px 0 8px">检验项（可选）</h3>
                <div id="qc-items">
                    <div class="form-grid" style="margin-bottom:8px">
                        <input type="text" name="items[0][item_name]" placeholder="检验项：外观 / 尺寸 / 功能">
                        <input type="text" name="items[0][standard]" placeholder="判定标准">
                    </div>
                </div>
                <button class="btn btn-sm" type="button" onclick="addQcItem()">＋ 添加检验项</button>

                <label class="field" style="margin-top:16px">
                    <span class="field-label">备注</span>
                    <textarea name="remark" rows="2"></textarea>
                </label>

                <div style="margin-top:16px">
                    <button class="btn btn-primary" type="submit">创建质检单</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        let qcIdx = 1;
        function addQcItem() {
            const box = document.getElementById('qc-items');
            const row = document.createElement('div');
            row.className = 'form-grid';
            row.style.marginBottom = '8px';
            row.innerHTML = '<input type="text" name="items[' + qcIdx + '][item_name]" placeholder="检验项">'
                + '<input type="text" name="items[' + qcIdx + '][standard]" placeholder="判定标准">'
                + '<button class="btn btn-sm" type="button" onclick="this.parentElement.remove()">移除</button>';
            box.appendChild(row);
            qcIdx++;
        }
    </script>
    @endsection
