@extends('layouts.app')

@php($editing = $ann->exists)

@section('title', $editing ? '编辑公告 · ' . \Illuminate\Support\Str::limit($ann->title, 20) : '新建公告')
@section('desc', $editing ? '修改公告内容，发布后全员可见' : '保存为草稿后可随时发布')

@section('actions')
    <a class="btn" href="{{ route('oa.announcements') }}">← 返回列表</a>
@endsection

@section('content')
<form method="post" action="{{ $editing ? route('oa.announcements.update', $ann) : route('oa.announcements.store') }}">
    @csrf
    @if ($editing) @method('PUT') @endif

    <div class="card">
        <div class="card-head"><h2 class="card-title">公告内容</h2></div>
        <div class="card-body">
            <div class="field">
                <label>标题 *</label>
                <input type="text" name="title" maxlength="160" required
                       value="{{ old('title', $ann->title) }}" placeholder="如：关于国庆放假安排的通知">
            </div>
            <div class="field" style="margin-top:14px">
                <label>正文 *</label>
                <textarea name="content" rows="10" maxlength="5000" required
                          placeholder="公告正文（支持换行）">{{ old('content', $ann->content) }}</textarea>
            </div>
            <label style="display:flex;align-items:center;gap:8px;margin-top:14px;cursor:pointer">
                <input type="checkbox" name="is_pinned" value="1" @checked(old('is_pinned', $ann->is_pinned))>
                <span>置顶展示（发布后排在公告流最前）</span>
            </label>
        </div>
    </div>

    <div class="btn-row" style="margin-top:18px">
        <button class="btn btn-primary" type="submit">{{ $editing ? '保存修改' : '保存草稿' }}</button>
        <a class="btn" href="{{ route('oa.announcements') }}">取消</a>
    </div>
</form>
@endsection
