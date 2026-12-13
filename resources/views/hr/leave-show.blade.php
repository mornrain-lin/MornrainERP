@extends('layouts.app')

@php $l = $leave; @endphp
@section('title', '请假详情')
@section('desc', ($l->employee?->name ?? '') . ' · ' . $l->typeLabel($l->type))

@section('actions')
    <a class="btn" href="{{ route('hr.leaves') }}">← 返回</a>
    @if ($l->status === \App\Models\HrLeave::STATUS_PENDING)
        <form method="post" action="{{ route('hr.leaves.cancel', $l) }}" style="display:inline" onsubmit="return confirm('确认撤回该请假申请？')">
            @csrf
            <button class="btn btn-sm" type="submit">撤回申请</button>
        </form>
    @endif
@endsection

@section('content')
    <div class="card">
        <div class="card-head">
            <h2 class="card-title">
                <span class="badge badge-{{ $l->statusTone($l->status) }}">{{ $l->statusLabel($l->status) }}</span>
                {{ $l->typeLabel($l->type) }} · {{ $l->days }} 天
            </h2>
            @if ($l->workflowInstance)
                <a class="btn btn-sm" href="{{ route('workflows.show', $l->workflowInstance) }}">查看审批进度</a>
            @endif
        </div>
        <div class="card-body">
            <div style="display:flex;gap:24px;flex-wrap:wrap;font-size:13px">
                <div><span class="muted">员工</span><br>{{ $l->employee?->name ?? '—' }}</div>
                <div><span class="muted">起止</span><br>{{ $l->start_date?->format('Y-m-d') }} ~ {{ $l->end_date?->format('Y-m-d') }}</div>
                <div><span class="muted">天数</span><br>{{ $l->days }}</div>
                <div><span class="muted">审批人</span><br>{{ $l->approver?->name ?? '—' }}</div>
                <div><span class="muted">审批时间</span><br>{{ $l->approved_at?->format('Y-m-d H:i') ?? '—' }}</div>
            </div>
            @if ($l->reason)<div class="muted" style="font-size:12px;margin-top:10px">事由：{{ $l->reason }}</div>@endif
        </div>
    </div>
@endsection
