@extends('layouts.app')

@section('title', '发布帖子')
@section('desc', '选择版块，写下你的内容')

@section('actions')
    <a class="btn" href="{{ route('forum.index') }}">返回论坛</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-head"><h2 class="card-title">发布帖子</h2></div>
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-err">
                    <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif

            <form method="POST" action="{{ route('forum.store') }}" class="form-grid">
                @csrf
                <div class="field">
                    <label>版块 <span class="req">*</span></label>
                    <select name="board_id" required>
                        @foreach ($boards as $b)
                            <option value="{{ $b->id }}" @selected(old('board_id') == $b->id)>{{ $b->icon }} {{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>标题 <span class="req">*</span></label>
                    <input type="text" name="title" value="{{ old('title') }}" placeholder="一句话概括帖子主题" required maxlength="120">
                </div>
                <div class="field field-full">
                    <label>内容 <span class="req">*</span></label>
                    <textarea name="content" rows="8" placeholder="详细描述内容…" required maxlength="5000">{{ old('content') }}</textarea>
                </div>
                <div class="field field-full">
                    <button type="submit" class="btn btn-primary">发布</button>
                    <a class="btn" href="{{ route('forum.index') }}">取消</a>
                </div>
            </form>
        </div>
    </div>
@endsection
