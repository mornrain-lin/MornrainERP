@extends('layouts.app')

@section('title', $thread->title)
@section('desc', '论坛 · '.$thread->board->name)

@section('actions')
    <a class="btn" href="{{ route('forum.board', $thread->board) }}">返回版块</a>
    <form method="POST" action="{{ route('forum.toggleLock', $thread) }}" class="inline-form">
        @csrf<button class="btn">@if ($thread->isLocked())解锁@else锁定@endif</button>
    </form>
    <form method="POST" action="{{ route('forum.togglePin', $thread) }}" class="inline-form">
        @csrf<button class="btn">@if ($thread->isPinned())取消置顶@else置顶@endif</button>
    </form>
    <form method="POST" action="{{ route('forum.toggleFeature', $thread) }}" class="inline-form">
        @csrf<button class="btn">@if ($thread->isFeatured())取消加精@else加精@endif</button>
    </form>
@endsection

@section('content')
    @if (session('success'))
        <div class="alert alert-ok">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-err">{{ session('error') }}</div>
    @endif

    <div class="card">
        <div class="card-head">
            <h2 class="card-title">
                @if ($thread->isPinned())<span class="badge badge-warn">置顶</span>@endif
                @if ($thread->isFeatured())<span class="badge badge-success">精</span>@endif
                @if ($thread->isLocked())<span class="badge badge-muted">已锁定</span>@endif
                {{ $thread->title }}
            </h2>
            <span class="badge badge-muted">{{ $thread->board->name }}</span>
        </div>
        <div class="card-body">
            <p>作者 <strong>{{ $thread->author->name }}</strong> · {{ $thread->created_at->format('Y-m-d H:i') }} · 浏览 {{ $thread->view_count }} · 回复 {{ $thread->reply_count }}</p>
            <p>{{ $thread->content }}</p>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">回帖（{{ $posts->total() }}）</h2></div>
        <div class="card-body tight">
            @if ($posts->isEmpty())
                <div class="empty"><div class="big">💭</div>暂无回帖</div>
            @else
                <ul class="timeline">
                    @foreach ($posts as $p)
                        <li>
                            <span class="t-status">{{ $p->author->name }}</span>
                            <span class="t-time">{{ $p->created_at->format('Y-m-d H:i') }}</span>
                            <span class="t-desc">{{ $p->content }}</span>
                        </li>
                    @endforeach
                </ul>
                <div class="pagination-wrap">{{ $posts->links() }}</div>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">发表回复</h2></div>
        <div class="card-body">
            @if ($thread->isLocked())
                <div class="empty"><div class="big">🔒</div>该帖子已锁定，无法回复</div>
            @else
                <form method="POST" action="{{ route('forum.reply', $thread) }}" class="form-grid">
                    @csrf
                    <div class="field field-full">
                        <textarea name="content" rows="4" placeholder="写下你的回复…" required maxlength="5000"></textarea>
                    </div>
                    <div class="field field-full">
                        <button type="submit" class="btn btn-primary">回复</button>
                    </div>
                </form>
            @endif
        </div>
    </div>
@endsection
