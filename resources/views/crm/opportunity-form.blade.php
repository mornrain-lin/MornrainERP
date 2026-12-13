@extends('layouts.app')

@section('title', '新建商机')
@section('desc', '录入商机信息，进入销售管道')

@section('actions')
    <a class="btn" href="{{ route('crm.opportunities') }}">返回列表</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-head"><h2 class="card-title">商机信息</h2></div>
        <div class="card-body">
            <form method="post" action="{{ route('crm.opportunities.store') }}">
                @csrf
                <div class="form-grid">
                    <label class="field" style="grid-column: 1 / -1">
                        <span class="field-label req">商机名称</span>
                        <input type="text" name="name" maxlength="120" placeholder="如：春季批量采购合作" required>
                    </label>
                    <label class="field">
                        <span class="field-label">关联客户</span>
                        <select name="customer_id">
                            <option value="">未关联</option>
                            @foreach ($customers as $c)
                                <option value="{{ $c->id }}" {{ isset($presetCustomerId) && (int) $presetCustomerId === $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="field">
                        <span class="field-label">来源线索</span>
                        <select name="lead_id">
                            <option value="">无</option>
                            @foreach ($leads as $l)
                                <option value="{{ $l->id }}" {{ isset($presetLeadId) && (int) $presetLeadId === $l->id ? 'selected' : '' }}>{{ $l->name }}{{ $l->company ? ' · ' . $l->company : '' }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="field">
                        <span class="field-label">预计金额（¥）</span>
                        <input type="number" name="amount" step="0.01" min="0" value="0">
                    </label>
                    <label class="field">
                        <span class="field-label">成交概率（%）</span>
                        <input type="number" name="probability" min="0" max="100" value="20">
                    </label>
                    <label class="field">
                        <span class="field-label">预计成交日</span>
                        <input type="date" name="expected_close_at">
                    </label>
                    <label class="field">
                        <span class="field-label">负责人</span>
                        <select name="owner_id">
                            <option value="">未分配</option>
                            @foreach ($owners as $u)<option value="{{ $u->id }}" {{ auth()->id() === $u->id ? 'selected' : '' }}>{{ $u->name }}</option>@endforeach
                        </select>
                    </label>
                    <label class="field" style="grid-column: 1 / -1">
                        <span class="field-label">备注</span>
                        <input type="text" name="remark" maxlength="255" placeholder="选填">
                    </label>
                </div>
                <div style="margin-top:16px">
                    <button class="btn btn-primary" type="submit">保存商机</button>
                    <a class="btn" href="{{ route('crm.opportunities') }}">取消</a>
                </div>
            </form>
        </div>
    </div>
@endsection
