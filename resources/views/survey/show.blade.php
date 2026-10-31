@extends('layouts.app')

@section('title', $survey->title)
@section('desc', '问卷详情与题目预览')

@section('actions')
    <a class="btn" href="{{ route('survey.index') }}">返回列表</a>
    @if ($survey->isOpen())
        <a class="btn" href="{{ route('survey.respond', $survey) }}" target="_blank">填写入口</a>
    @endif
@endsection

@section('content')
    @if (session('success'))
        <div class="alert alert-ok">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-err">{{ session('error') }}</div>
    @endif

    <div class="kpi-grid">
        <div class="kpi"><div class="kpi-label">状态</div><div class="kpi-value"><span class="badge badge-{{ $survey->statusTone() }}">{{ $survey->statusLabel() }}</span></div><div class="kpi-foot">{{ $survey->isOpen() ? '开放填写中' : '当前不可填写' }}</div></div>
        <div class="kpi"><div class="kpi-label">题目</div><div class="kpi-value">{{ $survey->questions->count() }}</div><div class="kpi-foot">问卷题目数</div></div>
        <div class="kpi"><div class="kpi-label">答卷</div><div class="kpi-value">{{ $survey->submissions()->count() }}</div><div class="kpi-foot">已收到提交</div></div>
        @if ($survey->ends_at)
            <div class="kpi"><div class="kpi-label">截止时间</div><div class="kpi-value">{{ $survey->ends_at->format('m-d H:i') }}</div><div class="kpi-foot">{{ $survey->ends_at->isPast() ? '已截止' : '剩余进行' }}</div></div>
        @endif
    </div>

    <div class="card">
        <div class="card-head">
            <h2 class="card-title">问卷信息</h2>
            <div class="head-actions">
                @if ($survey->status === 'draft')
                    <form method="POST" action="{{ route('survey.publish', $survey) }}" style="display:inline">
                        @csrf
                        <button type="submit" class="btn btn-primary btn-sm">发布问卷</button>
                    </form>
                @elseif ($survey->isPublished())
                    <form method="POST" action="{{ route('survey.close', $survey) }}" style="display:inline">
                        @csrf
                        <button type="submit" class="btn btn-sm">结束问卷</button>
                    </form>
                @endif
                <a class="btn btn-sm" href="{{ route('survey.edit', $survey) }}">编辑</a>
                <a class="btn btn-sm" href="{{ route('survey.results', $survey) }}">结果统计</a>
                @if ($survey->status !== 'published')
                    <form method="POST" action="{{ route('survey.destroy', $survey) }}" style="display:inline"
                          onsubmit="return confirm('确定删除该问卷及其全部数据吗？')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-danger">删除</button>
                    </form>
                @endif
            </div>
        </div>
        <div class="card-body">
            <div class="field">
                <label class="field-label">问卷说明</label>
                <p class="muted" style="margin:0">{{ $survey->description ?: '（无说明）' }}</p>
            </div>
            <p class="muted" style="margin:8px 0 0;font-size:12px">创建人：{{ optional($survey->creator)->name ?? '—' }} · 创建于 {{ $survey->created_at->format('Y-m-d H:i') }}</p>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">题目预览</h2></div>
        <div class="card-body tight">
            @if ($survey->questions->isEmpty())
                <div class="empty"><div class="big">📝</div>暂无题目</div>
            @else
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>#</th><th>题型</th><th>题目</th><th>必答</th></tr></thead>
                        <tbody>
                        @foreach ($survey->questions as $i => $q)
                            <tr>
                                <td class="num">{{ $i + 1 }}</td>
                                <td><span class="badge badge-info">{{ $q->typeLabel() }}</span></td>
                                <td class="cell-main">
                                    {{ $q->title }}
                                    @if ($q->hasOptions())
                                        <div class="muted" style="font-size:12px;margin-top:4px">{{ $q->options->pluck('label')->implode(' / ') }}</div>
                                    @endif
                                </td>
                                <td>{{ $q->required ? '是' : '否' }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
