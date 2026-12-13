@extends('layouts.app')

@section('title', $editing ? '编辑商城商品' : '上架商城商品')
@section('desc', '关联 ERP 商品（库存口径统一），设置商城售价与促销价')

@section('actions')
    <a class="btn" href="{{ route('mall.products.index') }}">← 返回</a>
@endsection

@section('content')
    <form method="post" action="{{ $editing ? route('mall.products.update', $mp) : route('mall.products.store') }}">
        @csrf
        @if ($editing) @method('put') @endif
        <div class="card">
            <div class="card-head"><h2 class="card-title">商品信息</h2></div>
            <div class="card-body">
                <div class="form-row">
                    <div class="field">
                        <label>关联 ERP 商品 *</label>
                        <select name="product_id" required>
                            <option value="">— 选择商品 —</option>
                            @foreach ($products as $p)
                                <option value="{{ $p->id }}" @selected(old('product_id', $mp->product_id ?? '') == $p->id)>{{ $p->sku }} · {{ $p->name }}（库存 {{ $p->stock }}）</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field"><label>展示名称</label><input type="text" name="name" value="{{ old('name', $mp->name ?? '') }}" maxlength="120" placeholder="留空则取 ERP 商品名"></div>
                </div>
                <div class="form-row">
                    <div class="field"><label>商城售价（CNY）*</label><input type="number" step="0.01" name="price" value="{{ old('price', $mp->price ?? '') }}" min="0" required></div>
                    <div class="field"><label>促销原价（划线价）</label><input type="number" step="0.01" name="original_price" value="{{ old('original_price', $mp->original_price ?? '') }}" min="0"></div>
                </div>
                <div class="form-row">
                    <div class="field"><label>封面（emoji 或图片地址）</label><input type="text" name="cover" value="{{ old('cover', $mp->cover ?? '') }}" maxlength="160" placeholder="例如 🍯 或 https://..."></div>
                    <div class="field"><label>排序</label><input type="number" name="sort" value="{{ old('sort', $mp->sort ?? 0) }}"></div>
                </div>
                <div class="field" style="margin-top:10px">
                    <label class="chk"><input type="checkbox" name="is_online" value="1" @checked(old('is_online', $mp->is_online ?? false))> 立即上架（在前台展示）</label>
                </div>
                <div class="field" style="margin-top:10px"><label>商品描述</label><textarea name="description" rows="3" maxlength="2000">{{ old('description', $mp->description ?? '') }}</textarea></div>
            </div>
        </div>
        <div style="margin-top:14px"><button class="btn btn-primary" type="submit">{{ $editing ? '保存修改' : '上架' }}</button></div>
    </form>
@endsection
