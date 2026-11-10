@extends('layouts.app')

@section('title', $editing ? '编辑候选人' : '登记候选人')
@section('desc', '登记简历信息并选择应聘职位')

@section('actions')
    <a class="btn" href="{{ route('recruit.candidates') }}">← 返回</a>
@endsection

@section('content')
    <form method="post" action="{{ $editing ? route('recruit.candidates.update', $candidate) : route('recruit.candidates.store') }}">
        @csrf
        @if ($editing) @method('put') @endif
        <div class="card">
            <div class="card-head"><h2 class="card-title">候选人信息</h2></div>
            <div class="card-body">
                <div class="form-row">
                    <div class="field">
                        <label>应聘职位 *</label>
                        <select name="job_id" required>
                            <option value="">— 选择职位 —</option>
                            @foreach ($jobs as $j)
                                <option value="{{ $j->id }}" @selected(old('job_id', $candidate->job_id ?? '') == $j->id)>{{ $j->job_title }} @if(!$j->isOpen())（已关闭）@endif</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field"><label>姓名 *</label><input type="text" name="name" value="{{ old('name', $candidate->name ?? '') }}" maxlength="60" required></div>
                </div>
                <div class="form-row">
                    <div class="field"><label>手机号 *</label><input type="text" name="phone" value="{{ old('phone', $candidate->phone ?? '') }}" maxlength="30" required></div>
                    <div class="field"><label>邮箱</label><input type="email" name="email" value="{{ old('email', $candidate->email ?? '') }}" maxlength="120"></div>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label>性别</label>
                        <select name="gender">
                            <option value="male" @selected(old('gender', $candidate->gender ?? 'male')==='male')>男</option>
                            <option value="female" @selected(old('gender', $candidate->gender ?? 'male')==='female')>女</option>
                        </select>
                    </div>
                    <div class="field">
                        <label>来源</label>
                        <select name="source">
                            <option value="internal" @selected(old('source', $candidate->source ?? 'internal')==='internal')>内推</option>
                            <option value="referral" @selected(old('source', $candidate->source ?? '')==='referral')>内部推荐</option>
                            <option value="website" @selected(old('source', $candidate->source ?? '')==='website')>招聘网站</option>
                            <option value="other" @selected(old('source', $candidate->source ?? '')==='other')>其他</option>
                        </select>
                    </div>
                </div>
                <div class="field" style="margin-top:10px"><label>期望薪资（CNY / 月）</label><input type="number" step="0.01" name="salary_expect" value="{{ old('salary_expect', $candidate->salary_expect ?? '') }}" min="0"></div>
                <div class="field" style="margin-top:10px"><label>简历摘要</label><textarea name="resume_text" rows="6" maxlength="4000">{{ old('resume_text', $candidate->resume_text ?? '') }}</textarea></div>
            </div>
        </div>
        <div style="margin-top:14px"><button class="btn btn-primary" type="submit">{{ $editing ? '保存修改' : '登记' }}</button></div>
    </form>
@endsection
