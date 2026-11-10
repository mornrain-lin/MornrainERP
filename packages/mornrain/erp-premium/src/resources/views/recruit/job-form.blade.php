@extends('layouts.app')

@section('title', $editing ? '编辑招聘职位' : '发布招聘职位')
@section('desc', '维护在招岗位：部门 / 编制 / 薪资区间与职位描述')

@section('actions')
    <a class="btn" href="{{ route('recruit.jobs') }}">← 返回</a>
@endsection

@section('content')
    <form method="post" action="{{ $editing ? route('recruit.jobs.update', $job) : route('recruit.jobs.store') }}">
        @csrf
        @if ($editing) @method('put') @endif
        <div class="card">
            <div class="card-head"><h2 class="card-title">职位信息</h2></div>
            <div class="card-body">
                <div class="form-row">
                    <div class="field"><label>职位名称 *</label><input type="text" name="job_title" value="{{ old('job_title', $job->job_title ?? '') }}" maxlength="120" required></div>
                    <div class="field"><label>所属部门</label><input type="text" name="department" value="{{ old('department', $job->department ?? '') }}" maxlength="60"></div>
                </div>
                <div class="form-row">
                    <div class="field"><label>岗位</label><input type="text" name="position" value="{{ old('position', $job->position ?? '') }}" maxlength="60"></div>
                    <div class="field"><label>招聘人数</label><input type="number" name="headcount" value="{{ old('headcount', $job->headcount ?? 1) }}" min="1" max="999"></div>
                </div>
                <div class="form-row">
                    <div class="field"><label>薪资区间</label><input type="text" name="salary_range" value="{{ old('salary_range', $job->salary_range ?? '') }}" maxlength="60" placeholder="如 8k-12k"></div>
                    <div class="field"><label>工作地点</label><input type="text" name="location" value="{{ old('location', $job->location ?? '') }}" maxlength="100"></div>
                </div>
                <div class="field" style="margin-top:10px">
                    <label class="chk"><input type="checkbox" name="status" value="closed" @checked(old('status', $job->status ?? 'open') === 'closed')> 直接关闭职位（不开放投递）</label>
                </div>
                <div class="field" style="margin-top:10px"><label>职位描述 / 任职要求</label><textarea name="description" rows="6" maxlength="4000">{{ old('description', $job->description ?? '') }}</textarea></div>
            </div>
        </div>
        <div style="margin-top:14px"><button class="btn btn-primary" type="submit">{{ $editing ? '保存修改' : '发布' }}</button></div>
    </form>
@endsection
