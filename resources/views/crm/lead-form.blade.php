@extends('layouts.app')

@section('title', '新建线索')
@section('desc', '录入潜在客户信息，进入线索池')

@section('actions')
    <a class="btn" href="{{ route('crm.leads') }}">返回列表</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-head"><h2 class="card-title">线索信息</h2></div>
        <div class="card-body">
            <form method="post" action="{{ route('crm.leads.store') }}">
                @csrf
                <div class="form-grid">
                    <label class="field">
                        <span class="field-label req">联系人</span>
                        <input type="text" name="name" maxlength="96" required>
                    </label>
                    <label class="field">
                        <span class="field-label">公司</span>
                        <input type="text" name="company" maxlength="96">
                    </label>
                    <label class="field">
                        <span class="field-label">电话</span>
                        <input type="text" name="phone" maxlength="40">
                    </label>
                    <label class="field">
                        <span class="field-label">邮箱</span>
                        <input type="email" name="email" maxlength="96">
                    </label>
                    <label class="field">
                        <span class="field-label">来源</span>
                        <input type="text" name="source" maxlength="40" placeholder="展会 / 官网 / 转介绍 / 广告">
                    </label>
                    <label class="field">
                        <span class="field-label">行业</span>
                        <input type="text" name="industry" maxlength="60">
                    </label>
                    <label class="field">
                        <span class="field-label">下次跟进</span>
                        <input type="date" name="next_follow_at">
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
                    <button class="btn btn-primary" type="submit">保存线索</button>
                    <a class="btn" href="{{ route('crm.leads') }}">取消</a>
                </div>
            </form>
        </div>
    </div>
@endsection
