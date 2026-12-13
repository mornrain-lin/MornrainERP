@extends('layouts.app')

@php($editing = $schedule->exists)

@section('title', $editing ? '编辑日程 · ' . \Illuminate\Support\Str::limit($schedule->title, 20) : '新建日程')
@section('desc', $editing ? '修改日程时间与参与人' : '登记会议 / 拜访 / 截止等安排')

@section('actions')
    <a class="btn" href="{{ route('oa.schedules') }}">← 返回列表</a>
@endsection

@section('content')
<form method="post" action="{{ $editing ? route('oa.schedules.update', $schedule) : route('oa.schedules.store') }}">
    @csrf
    @if ($editing) @method('PUT') @endif

    <div class="card">
        <div class="card-head"><h2 class="card-title">日程信息</h2></div>
        <div class="card-body">
            <div class="form-grid">
                <div class="field">
                    <label>标题 *</label>
                    <input type="text" name="title" maxlength="160" required
                           value="{{ old('title', $schedule->title) }}" placeholder="如：Q4 选品评审会">
                </div>
                <div class="field">
                    <label>类型 *</label>
                    <select name="type">
                        @foreach (\App\Models\OaSchedule::typeLabels() as $k => $v)
                            <option value="{{ $k }}" @selected(old('type', $schedule->type ?: 'meeting') === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>开始时间 *</label>
                    <input type="datetime-local" name="start_at" required
                           value="{{ old('start_at', $editing && $schedule->start_at ? $schedule->start_at->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i')) }}">
                </div>
                <div class="field">
                    <label>结束时间</label>
                    <input type="datetime-local" name="end_at"
                           value="{{ old('end_at', $editing && $schedule->end_at ? $schedule->end_at->format('Y-m-d\TH:i') : '') }}">
                </div>
                <div class="field">
                    <label>地点</label>
                    <input type="text" name="location" maxlength="120"
                           value="{{ old('location', $schedule->location) }}" placeholder="如：3F 会议室 / 腾讯会议">
                </div>
            </div>
            <div class="field" style="margin-top:14px">
                <label>参与人</label>
                <div style="display:flex;gap:12px;flex-wrap:wrap;max-height:180px;overflow:auto;border:1px solid var(--line);border-radius:8px;padding:10px">
                    @foreach ($users as $u)
                        <label style="display:flex;align-items:center;gap:6px;cursor:pointer;min-width:110px">
                            <input type="checkbox" name="participant_ids[]" value="{{ $u->id }}"
                                @checked($editing && $schedule->participants->contains($u->id))>
                            <span>{{ $u->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
            <div class="field" style="margin-top:14px">
                <label>备注</label>
                <textarea name="remark" rows="3" maxlength="1000"
                          placeholder="议程、准备材料等（选填）">{{ old('remark', $schedule->remark) }}</textarea>
            </div>
        </div>
    </div>

    <div class="btn-row" style="margin-top:18px">
        <button class="btn btn-primary" type="submit">{{ $editing ? '保存修改' : '创建日程' }}</button>
        <a class="btn" href="{{ route('oa.schedules') }}">取消</a>
    </div>
</form>
@endsection
