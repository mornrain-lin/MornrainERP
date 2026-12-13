@extends('layouts.app')

@section('title', '请假管理')
@section('desc', '请假申请与审批（走电子审批流）')

@section('actions')
    <a class="btn btn-primary" href="{{ route('hr.leaves.create') }}">＋ 发起请假</a>
@endsection

@section('content')
    <form method="get" class="filter-bar" style="margin-bottom:14px">
        <div class="field">
            <label>状态</label>
            <select name="status" onchange="this.form.submit()">
                <option value="all" @selected($status==='all')>全部</option>
                @foreach (\App\Models\HrLeave::statusLabels() as $k => $v)<option value="{{ $k }}" @selected($status===$k)>{{ $v }}</option>@endforeach
            </select>
        </div>
    </form>

    <div class="card">
        <div class="card-head"><h2 class="card-title">请假列表</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>员工</th><th>假别</th><th>起止</th><th>天数</th><th>状态</th><th>审批人</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($list as $l)
                        <tr>
                            <td>{{ $l->employee?->name ?? '—' }}</td>
                            <td>{{ $l->typeLabel($l->type) }}</td>
                            <td class="nowrap">{{ $l->start_date?->format('m-d') }} ~ {{ $l->end_date?->format('m-d') }}</td>
                            <td>{{ $l->days }}</td>
                            <td><span class="badge badge-{{ $l->statusTone($l->status) }}">{{ $l->statusLabel($l->status) }}</span></td>
                            <td>{{ $l->approver?->name ?? '—' }}</td>
                            <td class="nowrap"><a class="btn btn-sm" href="{{ route('hr.leaves.show', $l) }}">详情</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="empty"><div class="big">🏖</div>暂无请假记录</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div style="margin-top:12px">{{ $list->links() }}</div>
        </div>
    </div>
@endsection
