@extends('layouts.app')

@section('title', $editing ? '编辑员工' : '新建员工')
@section('desc', '维护员工基础档案')

@section('actions')
    <a class="btn" href="{{ route('hr.index') }}">← 返回</a>
@endsection

@section('content')
    <form method="post" action="{{ $editing ? route('hr.employees.update', $emp) : route('hr.employees.store') }}">
        @csrf
        @if ($editing) @method('put') @endif
        <div class="card">
            <div class="card-head"><h2 class="card-title">基础信息</h2></div>
            <div class="card-body">
                <div class="form-row">
                    <div class="field"><label>姓名 *</label><input type="text" name="name" value="{{ old('name', $emp->name ?? '') }}" maxlength="60" required></div>
                    <div class="field"><label>部门</label><input type="text" name="department" value="{{ old('department', $emp->department ?? '') }}" maxlength="60"></div>
                    <div class="field"><label>岗位</label><input type="text" name="position" value="{{ old('position', $emp->position ?? '') }}" maxlength="60"></div>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label>性别</label>
                        <select name="gender">
                            <option value="male" @selected(old('gender', $emp->gender ?? 'male')==='male')>男</option>
                            <option value="female" @selected(old('gender', $emp->gender ?? '')==='female')>女</option>
                        </select>
                    </div>
                    <div class="field"><label>手机</label><input type="text" name="phone" value="{{ old('phone', $emp->phone ?? '') }}" maxlength="30"></div>
                    <div class="field"><label>邮箱</label><input type="email" name="email" value="{{ old('email', $emp->email ?? '') }}" maxlength="120"></div>
                </div>
                <div class="form-row">
                    <div class="field"><label>入职日期</label><input type="date" name="hire_date" value="{{ old('hire_date', $emp->hire_date?->format('Y-m-d') ?? '') }}"></div>
                    <div class="field"><label>月薪（CNY）</label><input type="number" step="0.01" name="salary" value="{{ old('salary', $emp->salary ?? '') }}" min="0"></div>
                    <div class="field"><label>银行账号</label><input type="text" name="bank_account" value="{{ old('bank_account', $emp->bank_account ?? '') }}" maxlength="60"></div>
                </div>
                <div class="field" style="margin-top:10px"><label>备注</label><textarea name="remark" rows="2" maxlength="1000">{{ old('remark', $emp->remark ?? '') }}</textarea></div>
            </div>
        </div>
        <div style="margin-top:14px"><button class="btn btn-primary" type="submit">{{ $editing ? '保存修改' : '建档' }}</button></div>
    </form>
@endsection
