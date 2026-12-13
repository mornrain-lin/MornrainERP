@extends('layouts.app')

@section('title', '新建售后工单')
@section('desc', '登记客户售后问题')

@section('content')
    <div class="card">
        <div class="card-head"><h2 class="card-title">新建售后工单</h2></div>
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-err">
                    <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif

            <form method="POST" action="{{ route('aftersale.store') }}" class="form-grid">
                @csrf
                <div class="field">
                    <label>工单类型 <span class="req">*</span></label>
                    <select name="type" required>
                        @foreach (\App\Http\Controllers\AfterSaleController::types() as $val => $label)
                            <option value="{{ $val }}" @selected(old('type', 'consult') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>优先级 <span class="req">*</span></label>
                    <select name="priority" required>
                        @foreach (\App\Http\Controllers\AfterSaleController::priorities() as $val => $label)
                            <option value="{{ $val }}" @selected(old('priority', 'medium') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>主题 <span class="req">*</span></label>
                    <input type="text" name="subject" value="{{ old('subject') }}" placeholder="一句话描述问题" required maxlength="120">
                </div>
                <div class="field">
                    <label>关联订单号</label>
                    <input type="text" name="order_no" value="{{ old('order_no') }}" placeholder="可留空" maxlength="64">
                </div>
                <div class="field">
                    <label>客户名称</label>
                    <input type="text" name="customer_name" value="{{ old('customer_name') }}" maxlength="80">
                </div>
                <div class="field">
                    <label>联系方式</label>
                    <input type="text" name="contact" value="{{ old('contact') }}" placeholder="电话 / 微信 / 邮箱" maxlength="64">
                </div>
                <div class="field field-full">
                    <label>问题描述 <span class="req">*</span></label>
                    <textarea name="description" rows="5" placeholder="详细描述问题现象、诉求等" required>{{ old('description') }}</textarea>
                </div>
                <div class="field field-full">
                    <label>处理人（可稍后指派）</label>
                    <select name="handler_id">
                        <option value="">— 暂不指派 —</option>
                        @foreach ($handlers ?? \App\Models\User::orderBy('name')->get() as $u)
                            <option value="{{ $u->id }}" @selected(old('handler_id') == $u->id)>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field field-full form-actions">
                    <button type="submit" class="btn btn-primary">创建工单</button>
                    <a class="btn" href="{{ route('aftersale.index') }}">取消</a>
                </div>
            </form>
        </div>
    </div>
@endsection
