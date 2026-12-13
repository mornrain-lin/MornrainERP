@extends('layouts.app')

@section('title', $editing ? '编辑班次' : '新建班次')
@section('desc', '多班次考勤 · 班次定义（支持跨天 / 迟到宽限 / 标准工时）')

@section('actions')
    <a class="btn btn-ghost" href="{{ route('hr.shifts.index') }}">返回班次列表</a>
@endsection

@section('content')
    <div class="card" style="max-width:640px">
        <div class="card-head"><h2 class="card-title">{{ $editing ? '编辑班次' : '新建班次' }}</h2></div>
        <div class="card-body">
            <form method="post" action="{{ $editing ? route('hr.shifts.update', $shift) : route('hr.shifts.store') }}">
                @csrf
                @if($editing) @method('put') @endif

                @if($errors->any())
                    <div class="alert alert-danger">
                        @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
                    </div>
                @endif

                <div class="form-row">
                    <div class="field"><label>班次名称 *</label><input type="text" name="name" value="{{ old('name', $shift->name) }}" placeholder="如：早班 / 中班 / 晚班 / 夜班" required maxlength="40"></div>
                </div>
                <div class="form-row">
                    <div class="field"><label>开始时间 *</label><input type="time" name="start_time" value="{{ old('start_time', $shift->start_time) }}" required></div>
                    <div class="field"><label>结束时间 *</label><input type="time" name="end_time" value="{{ old('end_time', $shift->end_time) }}" required></div>
                </div>
                <div class="form-row">
                    <div class="field"><label>迟到宽限（分钟）</label><input type="number" name="grace_minutes" value="{{ old('grace_minutes', $shift->grace_minutes ?? 5) }}" min="0" max="120"></div>
                    <div class="field"><label>标签色</label>
                        <select name="color">
                            @foreach (['primary','info','success','warn','danger','muted'] as $c)
                                <option value="{{ $c }}" @selected(old('color', $shift->color ?? 'primary')==$c)>{{ $c }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="field checkbox">
                        <label><input type="checkbox" name="is_cross_day" value="1" @checked(old('is_cross_day', $shift->is_cross_day))> 结束时间跨次日（夜班）</label>
                    </div>
                </div>
                <div class="form-row">
                    <div class="field"><label>备注</label><input type="text" name="remark" value="{{ old('remark', $shift->remark) }}" maxlength="255"></div>
                </div>

                <div style="margin-top:14px">
                    <button class="btn btn-primary" type="submit">{{ $editing ? '保存修改' : '创建班次' }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection
