@extends('layouts.app')

@php($editing = $asset->exists)

@section('title', $editing ? '编辑资产 · ' . $asset->asset_no : '登记资产')
@section('desc', $editing
    ? ($asset->status === \App\Models\AdmAsset::STATUS_RETIRED ? '已报废资产仅可修改备注' : '修改资产台账信息')
    : '录入资产基本信息，登记后默认为「闲置」状态')

@section('actions')
    <a class="btn" href="{{ route('adm.index') }}">← 返回列表</a>
@endsection

@section('content')
<form method="post" action="{{ $editing ? route('adm.update', $asset) : route('adm.store') }}">
    @csrf
    @if ($editing) @method('PUT') @endif

    <div class="card">
        <div class="card-head"><h2 class="card-title">资产信息</h2></div>
        <div class="card-body">
            <div class="form-grid">
                <div class="field">
                    <label>资产名称 *</label>
                    <input type="text" name="name" maxlength="120" required
                           value="{{ old('name', $asset->name) }}" placeholder="如：MacBook Pro 14">
                </div>
                <div class="field">
                    <label>分类 *</label>
                    <select name="category">
                        @foreach (\App\Models\AdmAsset::CATEGORIES as $c)
                            <option value="{{ $c }}" @selected(old('category', $asset->category ?: '电子设备') === $c)>{{ $c }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>规格型号</label>
                    <input type="text" name="model" maxlength="120"
                           value="{{ old('model', $asset->model) }}" placeholder="如：M3 Pro / 18G / 512G">
                </div>
                <div class="field">
                    <label>存放地点</label>
                    <input type="text" name="location" maxlength="120"
                           value="{{ old('location', $asset->location) }}" placeholder="如：深圳办公室 · 工位 A1">
                </div>
                <div class="field">
                    <label>采购日期</label>
                    <input type="date" name="purchase_date"
                           value="{{ old('purchase_date', $editing && $asset->purchase_date ? $asset->purchase_date->toDateString() : '') }}">
                </div>
                <div class="field">
                    <label>资产原值(CNY)</label>
                    <input type="number" name="original_value" step="0.01" min="0"
                           value="{{ old('original_value', $asset->original_value) }}" placeholder="0">
                </div>
                <div class="field">
                    <label>当前保管人</label>
                    <select name="custodian_id">
                        <option value="">无</option>
                        @foreach ($users as $u)
                            <option value="{{ $u->id }}" @selected(old('custodian_id', $asset->custodian_id) == $u->id)>{{ $u->name }}</option>
                        @endforeach
                    </select>
                    <div class="hint">领用动作会自动登记领用人为保管人</div>
                </div>
            </div>
            <div class="field" style="margin-top:14px">
                <label>备注</label>
                <textarea name="remark" rows="2" maxlength="500"
                          placeholder="资产来源、序列号、备注等（选填）">{{ old('remark', $asset->remark) }}</textarea>
            </div>
        </div>
    </div>

    <div class="btn-row" style="margin-top:18px">
        <button class="btn btn-primary" type="submit">{{ $editing ? '保存修改' : '登记资产' }}</button>
        <a class="btn" href="{{ route('adm.index') }}">取消</a>
    </div>
</form>
@endsection
