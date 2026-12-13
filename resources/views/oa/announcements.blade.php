@extends('layouts.app')

@section('title', '公告管理')
@section('desc', '公告草稿 / 发布 / 置顶 / 撤回')

@section('actions')
    <a class="btn" href="{{ route('oa.index') }}">← OA 首页</a>
    <a class="btn btn-primary" href="{{ route('oa.announcements.create') }}">＋ 新建公告</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-head">
            <h2 class="card-title">公告列表</h2>
            <form method="get" action="{{ route('oa.announcements') }}" class="inline-form">
                <select name="status" style="width:110px">
                    <option value="all">全部状态</option>
                    <option value="published" @selected($status === 'published')>已发布</option>
                    <option value="draft" @selected($status === 'draft')>草稿</option>
                </select>
                <button class="btn btn-sm" type="submit">筛选</button>
            </form>
        </div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr>
                        <th>标题</th><th>状态</th><th>置顶</th><th>发布人</th>
                        <th class="nowrap">发布时间</th><th class="nowrap">创建时间</th><th>操作</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($list as $ann)
                        <tr>
                            <td class="strong">{{ \Illuminate\Support\Str::limit($ann->title, 40) }}</td>
                            <td><span class="badge badge-{{ \App\Models\OaAnnouncement::statusTone($ann->status) }}">{{ \App\Models\OaAnnouncement::statusLabel($ann->status) }}</span></td>
                            <td>@if ($ann->is_pinned)<span class="badge badge-danger">置顶</span>@else<span class="muted">—</span>@endif</td>
                            <td>{{ $ann->creator?->name ?? '—' }}</td>
                            <td class="nowrap mono">{{ $ann->published_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td class="nowrap mono">{{ $ann->created_at?->format('Y-m-d H:i') }}</td>
                            <td class="nowrap">
                                <a class="btn btn-sm" href="{{ route('oa.announcements.show', $ann) }}">查看</a>
                                <a class="btn btn-sm" href="{{ route('oa.announcements.edit', $ann) }}">编辑</a>
                                @if ($ann->status === \App\Models\OaAnnouncement::STATUS_DRAFT)
                                    <form method="post" action="{{ route('oa.announcements.publish', $ann) }}" style="display:inline">@csrf
                                        <button class="btn btn-sm btn-primary" type="submit">发布</button>
                                    </form>
                                @else
                                    <form method="post" action="{{ route('oa.announcements.unpublish', $ann) }}" style="display:inline"
                                          onsubmit="return confirm('撤回后全员不可见，确认撤回？')">@csrf
                                        <button class="btn btn-sm" type="submit">撤回</button>
                                    </form>
                                @endif
                                <form method="post" action="{{ route('oa.announcements.pin', $ann) }}" style="display:inline">@csrf
                                    <button class="btn btn-sm" type="submit">{{ $ann->is_pinned ? '取消置顶' : '置顶' }}</button>
                                </form>
                                <form method="post" action="{{ route('oa.announcements.destroy', $ann) }}" style="display:inline"
                                      onsubmit="return confirm('确认删除该公告？')">@csrf @method('DELETE')
                                    <button class="btn btn-sm btn-danger" type="submit">删除</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="empty"><div class="big">📢</div>暂无公告，点击右上角新建</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($list->hasPages())
            <div class="pagination-wrap">{{ $list->links() }}</div>
        @endif
    </div>
@endsection
