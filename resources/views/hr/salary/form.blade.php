@extends('layouts.app')

@section('title', '生成工资单')
@section('desc', '实发 = 应发 - 社保 - 公积金 - 个税 - 考勤扣款 - 手动扣款')

@section('actions')
    <a class="btn" href="{{ route('hr.salary.index') }}">← 返回</a>
@endsection

@section('content')
    <form method="post" action="{{ route('hr.salary.store') }}">
        @csrf
        <div class="card">
            <div class="card-head"><h2 class="card-title">薪资结构</h2></div>
            <div class="card-body">
                <div class="form-row">
                    <div class="field">
                        <label>员工 *</label>
                        <select name="employee_id" required>
                            <option value="">请选择</option>
                            @foreach ($employees as $e)<option value="{{ $e->id }}" @selected(old('employee_id')==$e->id)>{{ $e->name }}（现薪 ¥{{ number_format($e->salary,2) }}）</option>@endforeach
                        </select>
                    </div>
                    <div class="field"><label>期间（YYYY-MM）*</label><input type="month" name="period" value="{{ old('period', $defaultPeriod) }}" required></div>
                </div>
                <div class="form-row">
                    <div class="field"><label>基本工资 *</label><input type="number" step="0.01" name="base_salary" min="0" value="{{ old('base_salary') }}" required></div>
                    <div class="field"><label>奖金</label><input type="number" step="0.01" name="bonus" min="0" value="{{ old('bonus', 0) }}"></div>
                    <div class="field"><label>手动扣款</label><input type="number" step="0.01" name="deductions" min="0" value="{{ old('deductions', 0) }}"></div>
                </div>
                <div class="field" style="margin-top:10px"><label>备注</label><textarea name="remark" rows="2" maxlength="500">{{ old('remark') }}</textarea></div>
                <div class="muted" style="font-size:12px;margin-top:8px">社保/公积金/个税/考勤扣款按「薪资规则」自动计算；同员工同期间仅可生成一次。</div>
            </div>
        </div>
        <div style="margin-top:14px"><button class="btn btn-primary" type="submit">生成工资单</button></div>
    </form>
@endsection
