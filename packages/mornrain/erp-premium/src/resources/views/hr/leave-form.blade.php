@extends('layouts.app')

@section('title', '发起请假')
@section('desc', '提交后进入审批流 hr.leave')

@section('actions')
    <a class="btn" href="{{ route('hr.leaves') }}">← 返回</a>
@endsection

@section('content')
    <form method="post" action="{{ route('hr.leaves.store') }}">
        @csrf
        <div class="card">
            <div class="card-head"><h2 class="card-title">请假信息</h2></div>
            <div class="card-body">
                <div class="form-row">
                    <div class="field">
                        <label>请假员工 *</label>
                        <select name="employee_id" required>
                            <option value="">请选择</option>
                            @foreach ($employees as $e)<option value="{{ $e->id }}" @selected(old('employee_id')==$e->id)>{{ $e->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label>假别</label>
                        <select name="type">
                            <option value="annual">年假</option>
                            <option value="sick">病假</option>
                            <option value="personal">事假</option>
                            <option value="other">其他</option>
                        </select>
                    </div>
                    <div class="field"><label>天数 *</label><input type="number" step="0.5" name="days" min="0.5" value="{{ old('days') }}" required></div>
                </div>
                <div class="form-row">
                    <div class="field"><label>开始日期 *</label><input type="date" name="start_date" value="{{ old('start_date') }}" required></div>
                    <div class="field"><label>结束日期</label><input type="date" name="end_date" value="{{ old('end_date') }}"></div>
                </div>
                <div class="field" style="margin-top:10px"><label>事由</label><textarea name="reason" rows="2" maxlength="500">{{ old('reason') }}</textarea></div>
            </div>
        </div>
        <div style="margin-top:14px"><button class="btn btn-primary" type="submit">提交申请</button></div>
    </form>
@endsection
