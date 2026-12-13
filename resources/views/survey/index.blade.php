@extends('layouts.app')

@section('title', '问卷')
@section('desc', '创建 · 发布 · 填写 · 结果统计')

@section('actions')
    <a class="btn btn-primary" href="{{ route('survey.create') }}">＋ 新建问卷</a>
@endsection

@section('content')
    @if (session('success'))
        <div class="alert alert-ok">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-err">{{ session('error') }}</div>
    @endif

    <div class="kpi-grid">
        <div class="kpi"><div class="kpi-label">问卷总数</div><div class="kpi-value">{{ $total }}</div><div class="kpi-foot">累计创建</div></div>
        <div class="kpi"><div class="kpi-label">进行中</div><div class="kpi-value">{{ $published }}</div><div class="kpi-foot">开放填写</div></div>
        <div class="kpi"><div class="kpi-label">答卷总数</div><div class="kpi-value">{{ $totalSubmissions }}</div><div class="kpi-foot">累计提交</div></div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">问卷列表</h2></div>
        <div class="card-body tight">
            @if ($surveys->isEmpty())
                <div class="empty"><div class="big">📋</div>还没有问卷，点击右上角新建</div>
            @else
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>问卷</th><th>状态</th><th>答卷</th><th>创建人</th><th>创建时间</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($surveys as $s)
                            <tr>
                                <td class="cell-main"><a href="{{ route('survey.show', $s) }}">{{ $s->title }}</a></td>
                                <td><span class="badge badge-{{ $s->statusTone() }}">{{ $s->statusLabel() }}</span></td>
                                <td class="num strong">{{ $s->submissions_count }}</td>
                                <td>{{ optional($s->creator)->name ?? '—' }}</td>
                                <td class="nowrap">{{ $s->created_at->format('Y-m-d H:i') }}</td>
                                <td class="nowrap">
                                    <a class="btn btn-sm" href="{{ route('survey.show', $s) }}">详情</a>
                                    @if ($s->isPublished())
                                        <a class="btn btn-sm" href="{{ route('survey.results', $s) }}">结果</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $surveys->links() }}
            @endif
        </div>
    </div>
@endsection
