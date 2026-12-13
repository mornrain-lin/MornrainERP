@extends('layouts.app')

@section('title', '新建付款排期')
@section('desc', '登记应付 / 应收排期')

@section('content')
    <div class="card">
        <div class="card-head"><h2 class="card-title">付款 / 收款排期</h2></div>
        <div class="card-body">
            <form method="post" action="{{ route('payment_schedules.store') }}" class="form-grid">
                @csrf
                <label class="field">
                    <span class="field-label req">方向</span>
                    <select name="direction" required>
                        <option value="pay">付款（应付）</option>
                        <option value="collect">收款（应收）</option>
                    </select>
                </label>
                <label class="field">
                    <span class="field-label req">往来方类型</span>
                    <select name="counterparty_type" id="cp-type" required>
                        <option value="supplier">供应商</option>
                        <option value="customer">客户</option>
                    </select>
                </label>
                <label class="field" id="cp-supplier-field">
                    <span class="field-label req">供应商</span>
                    <select name="counterparty_id" required>
                        <option value="">请选择</option>
                        @foreach ($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
                    </select>
                </label>
                <label class="field" id="cp-customer-field" style="display:none">
                    <span class="field-label req">客户</span>
                    <select name="customer_id" required>
                        <option value="">请选择</option>
                        @foreach ($customers as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                    </select>
                </label>
                <label class="field">
                    <span class="field-label">关联单号</span>
                    <input type="text" name="reference_no" maxlength="64" placeholder="采购单 / 销售单号">
                </label>
                <label class="field">
                    <span class="field-label req">金额</span>
                    <input type="number" name="amount" step="0.01" min="0.01" required>
                </label>
                <label class="field">
                    <span class="field-label req">应清日</span>
                    <input type="date" name="due_date" required>
                </label>
                <label class="field" style="grid-column: 1 / -1">
                    <span class="field-label">备注</span>
                    <input type="text" name="remark" maxlength="500">
                </label>
                <div style="grid-column: 1 / -1">
                    <button class="btn btn-primary" type="submit">保存排期</button>
                    <a class="btn" href="{{ route('payment_schedules.index') }}">取消</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.getElementById('cp-type').addEventListener('change', function () {
            document.getElementById('cp-supplier-field').style.display = this.value === 'supplier' ? '' : 'none';
            document.getElementById('cp-customer-field').style.display = this.value === 'customer' ? '' : 'none';
        });
    </script>
@endsection
