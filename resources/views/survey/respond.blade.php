@extends('layouts.app')

@section('title', $survey->title)
@section('desc', '参与问卷填写')

@section('actions')
    <a class="btn" href="{{ route('survey.index') }}">返回列表</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-head"><h2 class="card-title">{{ $survey->title }}</h2></div>
        <div class="card-body">
            @if (session('error'))
                <div class="alert alert-err">{{ session('error') }}</div>
            @endif

            @if ($survey->description)
                <p class="muted" style="margin-top:0">{{ $survey->description }}</p>
            @endif
            @if ($survey->ends_at)
                <p class="muted" style="font-size:12px">截止时间：{{ $survey->ends_at->format('Y-m-d H:i') }}</p>
            @endif

            <form method="POST" action="{{ route('survey.submit', $survey) }}" class="form-grid">
                @csrf
                @foreach ($survey->questions as $q)
                    <div class="field field-full" style="border-bottom:1px solid var(--line-2);padding-bottom:14px">
                        <label class="field-label">
                            {{ $loop->iteration }}. {{ $q->title }}
                            @if ($q->required) <span class="req">*</span> @endif
                        </label>

                        @if ($q->type === 'single')
                            @foreach ($q->options as $o)
                                <label style="display:flex;align-items:center;gap:6px;font-size:14px">
                                    <input type="radio" name="answers[{{ $q->id }}]" value="{{ $o->id }}" {{ $q->required ? 'required' : '' }}>
                                    {{ $o->label }}
                                </label>
                            @endforeach
                        @elseif ($q->type === 'multi')
                            @foreach ($q->options as $o)
                                <label style="display:flex;align-items:center;gap:6px;font-size:14px">
                                    <input type="checkbox" name="answers[{{ $q->id }}][]" value="{{ $o->id }}">
                                    {{ $o->label }}
                                </label>
                            @endforeach
                        @elseif ($q->type === 'score')
                            <select name="answers[{{ $q->id }}]" {{ $q->required ? 'required' : '' }}>
                                <option value="">请选择评分</option>
                                @for ($i = 1; $i <= 5; $i++)
                                    <option value="{{ $i }}">{{ $i }} 分</option>
                                @endfor
                            </select>
                        @else
                            <textarea name="answers[{{ $q->id }}]" rows="3" placeholder="请输入您的回答" {{ $q->required ? 'required' : '' }}></textarea>
                        @endif
                    </div>
                @endforeach

                <div class="field field-full">
                    <button type="submit" class="btn btn-primary">提交问卷</button>
                </div>
            </form>
        </div>
    </div>
@endsection
