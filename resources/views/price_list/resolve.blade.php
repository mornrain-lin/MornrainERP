@extends('layouts.app')

@section('title', '阶梯价试算')
@section('desc', '输入数量，命中客户阶梯价；未命中回退标准价')

@section('actions')
    <a class="btn" href="{{ route('price_lists.index') }}">返回清单</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-head"><h2 class="card-title">维护阶梯价</h2></div>
        <div class="card-body">
            <form method="post" action="{{ route('price_lists.store') }}">
                @csrf
                <div class="form-grid">
                    <label class="field">
                        <span class="field-label">客户</span>
                        <select name="customer_id" required>
                            @foreach (\App\Models\Customer::where('is_active', true)->get() as $c)
                                <option value="{{ $c->id }}" {{ (int) $data['customer_id'] === $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="field">
                        <span class="field-label">商品</span>
                        <select name="product_id" required>
                            <option value="">选择商品</option>
                            @foreach (\App\Models\Product::where('is_active', true)->get() as $p)
                                <option value="{{ $p->id }}">{{ $p->sku }} · {{ $p->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="field">
                        <span class="field-label">阶梯起订量</span>
                        <input type="number" name="min_qty" min="0" step="0.01" required>
                    </label>
                    <label class="field">
                        <span class="field-label">该阶梯单价</span>
                        <input type="number" name="price" min="0" step="0.01" required>
                    </label>
                    <label class="field">
                        <span class="field-label">生效日</span>
                        <input type="date" name="valid_from">
                    </label>
                    <label class="field">
                        <span class="field-label">失效日</span>
                        <input type="date" name="valid_to">
                    </label>
                </div>
                <div style="margin-top:16px">
                    <button class="btn btn-primary" type="submit">保存阶梯</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">试算结果</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <tbody>
                        <tr><td class="muted">客户</td><td>{{ $data['customer_id'] ? \App\Models\Customer::find($data['customer_id'])?->name : '—' }}</td></tr>
                        <tr><td class="muted">数量</td><td class="mono">{{ $data['qty'] }}</td></tr>
                        <tr><td class="muted">命中价格</td><td class="mono strong">{{ number_format($price, 2) }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
