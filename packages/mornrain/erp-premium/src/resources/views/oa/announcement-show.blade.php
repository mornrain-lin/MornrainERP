@extends('layouts.app')

@section('title', '公告 · ' . \Illuminate\Support\Str::limit($ann->title, 24))
@section('desc', '公告详情')

@section('actions')
    <a class="btn" href="{{ route('oa.announcements') }}">← 返回列表</a>
    <a class="btn" href="{{ route('oa.announcements.edit', $ann) }}">编辑</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-head">
            <h2 class="card-title">
                @if ($ann->is_pinned)<span class="badge badge-danger" style="margin-right:6px">置顶</span>@endif
                {{ $ann->title }}
            </h2>
            <span class="badge badge-{{ \App\Models\OaAnnouncement::statusTone($ann->status) }}">{{ \App\Models\OaAnnouncement::statusLabel($ann->status) }}</span>
        </div>
        <div class="card-body">
            <div class="muted" style="font-size:12px;margin-bottom:14px">
                {{ $ann->creator?->name ?? '—' }} ·
                {{ $ann->published_at?->format('Y-m-d H:i') ?? $ann->created_at?->format('Y-m-d H:i') }}
            </div>
            <div style="white-space:pre-wrap;line-height:1.8">{{ $ann->content }}</div>
        </div>
        <div class="card-body" style="border-top:1px solid var(--line);display:flex;gap:10px;flex-wrap:wrap">
            @if ($ann->status === \App\Models\OaAnnouncement::STATUS_DRAFT)
                <form method="post" action="{{ route('oa.announcements.publish', $ann) }}"
                      onsubmit="return confirm('发布后全员可见，确认发布？')">@csrf
                    <button class="btn btn-primary" type="submit">发布</button>
                </form>
            @else
                <form method="post" action="{{ route('oa.announcements.unpublish', $ann) }}"
                      onsubmit="return confirm('撤回后全员不可见，确认撤回？')">@csrf
                    <button class="btn" type="submit">撤回</button>
                </form>
            @endif
            <form method="post" action="{{ route('oa.announcements.pin', $ann) }}">@csrf
                <button class="btn" type="submit">{{ $ann->is_pinned ? '取消置顶' : '置顶' }}</button>
            </form>
            <form method="post" action="{{ route('oa.announcements.destroy', $ann) }}"
                  onsubmit="return confirm('确认删除该公告？')">@csrf @method('DELETE')
                <button class="btn btn-danger" type="submit">删除</button>
            </form>
        </div>
    </div>
@endsection
