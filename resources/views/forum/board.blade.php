@extends('layouts.app')

@section('title', $board->name)
@section('desc', $board->description)

@section('actions')
    <a class="btn" href="{{ route('forum.index') }}">版块</a>
    <a class="btn btn-primary" href="{{ route('forum.create') }}">＋ 发帖</a>
@endsection

@section('content')
    @if (session('success'))
        <div class="alert alert-ok">{{ session('success') }}</div>
    @endif

    <div class="card">
        <div class="card-head">
            <h2 class="card-title">{{ $board->icon }} {{ $board->name }}</h2>
            <span class="badge badge-muted">{{ $threads->total() }} 帖</span>
        </div>
        <div class="card-body tight">
            @if ($threads->isEmpty())
                <div class="empty"><div class="big">📭</div>该版块暂无帖子，来发第一帖吧</div>
            @else
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>标题</th><th>作者</th><th>回复</th><th>浏览</th><th>最后回复</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($threads as $t)
                            <tr>
                                <td class="cell-main">
                                    @if ($t->isPinned())<span class="badge badge-warn">置顶</span>@endif
                                    @if ($t->isFeatured())<span class="badge badge-success">精</span>@endif
                                    @if ($t->isLocked())<span class="badge badge-muted">锁</span>@endif
                                    <a href="{{ route('forum.show', $t) }}">{{ $t->title }}</a>
                                </td>
                                <td>{{ $t->author->name }}</td>
                                <td class="num">{{ $t->reply_count }}</td>
                                <td class="num">{{ $t->view_count }}</td>
                                <td class="nowrap">{{ $t->last_posted_at?->format('Y-m-d H:i') ?? '—' }}</td>
                                <td><a class="btn btn-sm" href="{{ route('forum.show', $t) }}">查看</a></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="pagination-wrap">{{ $threads->links() }}</div>
            @endif
        </div>
    </div>
@endsection
