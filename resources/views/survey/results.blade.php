@extends('layouts.app')

@section('title', '问卷结果：'.$survey->title)
@section('desc', '答卷统计与题目分布')

@section('actions')
    <a class="btn" href="{{ route('survey.show', $survey) }}">返回详情</a>
@endsection

@section('content')
    <div class="kpi-grid">
        <div class="kpi"><div class="kpi-label">答卷总数</div><div class="kpi-value">{{ $stats['total'] }}</div><div class="kpi-foot">有效提交</div></div>
        <div class="kpi"><div class="kpi-label">状态</div><div class="kpi-value"><span class="badge badge-{{ $survey->statusTone() }}">{{ $survey->statusLabel() }}</span></div><div class="kpi-foot">{{ $survey->isOpen() ? '开放填写中' : '已截止' }}</div></div>
    </div>

    @foreach ($stats['questions'] as $item)
        <div class="card">
            <div class="card-head"><h2 class="card-title">{{ $item['question']->title }} <span class="badge badge-info">{{ $item['question']->typeLabel() }}</span></h2></div>
            <div class="card-body">
                @if ($item['type'] === 'choice')
                    @foreach ($item['options'] as $row)
                        <div style="margin-bottom:10px">
                            <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:4px">
                                <span>{{ $row['option']->label }}</span>
                                <span class="num strong">{{ $row['count'] }}（{{ $row['percent'] }}%）</span>
                            </div>
                            <div class="bar-track"><div class="bar-fill" style="width: {{ $row['percent'] }}%"></div></div>
                        </div>
                    @endforeach
                    <p class="muted" style="margin:8px 0 0;font-size:12px">回答人数：{{ $item['count'] }}</p>
                @elseif ($item['type'] === 'score')
                    @if ($item['count'] > 0)
                        <p class="strong" style="font-size:18px;margin:0">平均分 {{ $item['average'] }} <span class="muted" style="font-size:12px">/ 5 分（{{ $item['count'] }} 人评分）</span></p>
                        <div class="bar-track" style="margin-top:8px"><div class="bar-fill" style="width: {{ $item['average'] * 20 }}%"></div></div>
                    @else
                        <p class="muted" style="margin:0">暂无评分数据</p>
                    @endif
                @else
                    @if ($item['answers']->isEmpty())
                        <p class="muted" style="margin:0">暂无文本回答</p>
                    @else
                        <ul style="margin:0;padding-left:18px">
                            @foreach ($item['answers'] as $ans)
                                <li style="margin-bottom:4px">{{ $ans }}</li>
                            @endforeach
                        </ul>
                    @endif
                @endif
            </div>
        </div>
    @endforeach
@endsection
