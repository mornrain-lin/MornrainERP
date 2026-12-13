@extends('layouts.app')

@section('title', 'OA 办公')
@section('desc', '公告广播 · 团队日程 · 协同办公')

@section('actions')
    <a class="btn" href="{{ route('oa.schedules') }}">日程</a>
    <a class="btn" href="{{ route('oa.announcements') }}">公告管理</a>
    <a class="btn btn-primary" href="{{ route('oa.announcements.create') }}">＋ 发公告</a>
@endsection

@section('content')
    <div style="display:flex;gap:18px;align-items:flex-start;flex-wrap:wrap">
        {{-- 公告流 --}}
        <div style="flex:2;min-width:420px">
            @forelse ($announcements as $ann)
                <div class="card" style="margin-bottom:14px">
                    <div class="card-head">
                        <h2 class="card-title">
                            @if ($ann->is_pinned)<span class="badge badge-danger" style="margin-right:6px">置顶</span>@endif
                            <a href="{{ route('oa.announcements.show', $ann) }}">{{ $ann->title }}</a>
                        </h2>
                        <span class="muted" style="font-size:12px">{{ $ann->published_at?->format('Y-m-d H:i') }}</span>
                    </div>
                    <div class="card-body">
                        <div style="white-space:pre-wrap;line-height:1.7">{{ \Illuminate\Support\Str::limit($ann->content, 220) }}</div>
                        <div class="muted" style="font-size:12px;margin-top:10px">
                            {{ $ann->creator?->name ?? '—' }} 发布 ·
                            <a href="{{ route('oa.announcements.show', $ann) }}">查看全文</a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="card">
                    <div class="card-body"><div class="empty"><div class="big">📢</div>暂无公告</div></div>
                </div>
            @endforelse
        </div>

        {{-- 侧栏：我的日程 + 我的草稿 --}}
        <div style="flex:1;min-width:300px">
            <div class="card" style="margin-bottom:14px">
                <div class="card-head">
                    <h2 class="card-title">我的近期日程</h2>
                    <a class="btn btn-sm" href="{{ route('oa.schedules.create') }}">＋ 新建</a>
                </div>
                <div class="card-body tight">
                    <div class="table-wrap">
                        <table class="tbl">
                            <tbody>
                            @forelse ($schedules as $s)
                                <tr>
                                    <td class="nowrap mono" style="width:96px">{{ $s->start_at?->format('m-d H:i') }}</td>
                                    <td>
                                        <span class="badge badge-{{ \App\Models\OaSchedule::typeTone($s->type) }}">{{ \App\Models\OaSchedule::typeLabel($s->type) }}</span>
                                        {{ $s->title }}
                                        @if ($s->location)<div class="muted" style="font-size:12px">📍 {{ $s->location }}</div>@endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td><div class="empty" style="padding:18px"><div class="big">📅</div>近 14 天没有日程</div></td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div style="margin-top:10px"><a class="btn btn-sm" href="{{ route('oa.schedules') }}">查看全部日程</a></div>
                </div>
            </div>

            @if ($myDrafts->isNotEmpty())
                <div class="card">
                    <div class="card-head"><h2 class="card-title">我的草稿</h2></div>
                    <div class="card-body tight">
                        <div class="table-wrap">
                            <table class="tbl">
                                <tbody>
                                @foreach ($myDrafts as $d)
                                    <tr>
                                        <td>{{ $d->title }}</td>
                                        <td class="nowrap">
                                            <a class="btn btn-sm" href="{{ route('oa.announcements.edit', $d) }}">编辑</a>
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
