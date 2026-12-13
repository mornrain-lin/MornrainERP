@extends('layouts.app')

@section('title', '新建询价')
@section('desc', '向供应商询价（报价明细）')

@section('actions')
    <a class="btn" href="{{ route('rfqs.index') }}">返回列表</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-head"><h2 class="card-title">询价信息</h2></div>
        <div class="card-body">
            <form method="post" action="{{ route('rfqs.store') }}">
                @csrf
                <div class="form-grid">
                    <label class="field">
                        <span class="field-label req">供应商</span>
                        <select name="supplier_id" required>
                            @foreach (\App\Models\Supplier::where('is_active', true)->get() as $s)
                                <option value="{{ $s->id }}">{{ $s->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="field">
                        <span class="field-label req">标题</span>
                        <input type="text" name="title" maxlength="120" required>
                    </label>
                    <label class="field">
                        <span class="field-label">期望总价（比价基准）</span>
                        <input type="number" name="expected_total" min="0" step="0.01">
                    </label>
                </div>

                <h3 style="margin:16px 0 8px">报价明细</h3>
                <div id="rfq-items">
                    <div class="form-grid" style="margin-bottom:8px">
                        <select name="items[0][product_id]" required>
                            <option value="">选择商品</option>
                            @foreach (\App\Models\Product::where('is_active', true)->get() as $p)
                                <option value="{{ $p->id }}">{{ $p->sku }} · {{ $p->name }}</option>
                            @endforeach
                        </select>
                        <input type="number" name="items[0][qty]" min="0.01" placeholder="数量" required>
                        <input type="number" name="items[0][quoted_price]" min="0" step="0.01" placeholder="报价单价" required>
                        <input type="text" name="items[0][delivery_days]" placeholder="交期(天)">
                    </div>
                </div>
                <button class="btn btn-sm" type="button" onclick="addRfqItem()">＋ 添加行</button>

                <label class="field" style="margin-top:16px">
                    <span class="field-label">备注</span>
                    <textarea name="remark" rows="2"></textarea>
                </label>

                <div style="margin-top:16px">
                    <button class="btn btn-primary" type="submit">建立询价</button>
                </div>
            </form>
        </div>
    </div>

    @section('scripts')
    <script>
        let rfqIdx = 1;
        function addRfqItem() {
            const box = document.getElementById('rfq-items');
            const row = document.createElement('div');
            row.className = 'form-grid';
            row.style.marginBottom = '8px';
            row.innerHTML = '<select name="items[' + rfqIdx + '][product_id]" required><option value="">选择商品</option>'
                + Array.from(document.querySelectorAll(\'select[name="items[0][product_id]"] option\')).map(o => o.outerHTML).join(\'\')
                + '</select>'
                + '<input type="number" name="items[' + rfqIdx + '][qty]" min="0.01" placeholder="数量" required>'
                + '<input type="number" name="items[' + rfqIdx + '][quoted_price]" min="0" step="0.01" placeholder="报价单价" required>'
                + '<input type="text" name="items[' + rfqIdx + '][delivery_days]" placeholder="交期(天)">'
                + '<button class="btn btn-sm" type="button" onclick="this.parentElement.remove()">移除</button>';
            box.appendChild(row);
            rfqIdx++;
        }
    </script>
    @endsection
