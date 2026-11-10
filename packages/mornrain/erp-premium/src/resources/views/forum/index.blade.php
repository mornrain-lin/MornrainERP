@extends('layouts.app')

@section('title', '论坛')
@section('desc', '版块 · 帖子 · 内部讨论交流')

@section('actions')
    <a class="btn btn-primary" href="{{ route('forum.create') }}">＋ 发帖</a>
@endsection

@section('content')
    @if (session('success'))
        <div class="alert alert-ok">{{ session('success') }}</div>
    @endif

    <div class="kpi-grid">
        <div class="kpi"><div class="kpi-label">版块</div><div class="kpi-value">{{ $boards->count() }}</div><div class="kpi-foot">全部讨论区</div></div>
        <div class="kpi"><div class="kpi-label">帖子总数</div><div class="kpi-value">{{ $totalThreads }}</div><div class="kpi-foot">累计发帖</div></div>
        <div class="kpi"><div class="kpi-label">回帖总数</div><div class="kpi-value">{{ $totalPosts }}</div><div class="kpi-foot">累计回复</div></div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">版块</h2></div>
        <div class="card-body tight">
            @if ($boards->isEmpty())
                <div class="empty"><div class="big">💬</div>暂无版块</div>
            @else
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>版块</th><th>介绍</th><th>帖子</th><th>最后回复</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($boards as $b)
                            <tr>
                                <td class="cell-main">{{ $b->icon }} <a href="{{ route('forum.board', $b) }}">{{ $b->name }}</a></td>
                                <td>{{ $b->description }}</td>
                                <td class="num strong">{{ $b->threads_count }}</td>
                                <td class="nowrap">{{ optional($b->threads()->latest('last_posted_at')->first())->last_posted_at?->format('Y-m-d H:i') ?? '—' }}</td>
                                <td><a class="btn btn-sm" href="{{ route('forum.board', $b) }}">进入</a></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">最新帖子</h2></div>
        <div class="card-body tight">
            @if ($latestThreads->isEmpty())
                <div class="empty"><div class="big">✍️</div>还没有帖子，来发第一帖吧</div>
            @else
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>标题</th><th>版块</th><th>作者</th><th>回复</th><th>发布时间</th></tr></thead>
                        <tbody>
                        @foreach ($latestThreads as $t)
                            <tr>
                                <td class="cell-main">
                                    @if ($t->isPinned())<span class="badge badge-warn">置顶</span>@endif
                                    @if ($t->isFeatured())<span class="badge badge-success">精</span>@endif
                                    <a href="{{ route('forum.show', $t) }}">{{ $t->title }}</a>
                                </td>
                                <td>{{ $t->board->name }}</td>
                                <td>{{ $t->author->name }}</td>
                                <td class="num">{{ $t->reply_count }}</td>
                                <td class="nowrap">{{ $t->created_at->format('Y-m-d H:i') }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
