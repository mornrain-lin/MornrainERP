@extends('layouts.app')

@section('title', '线索管理')
@section('desc', '销售线索全生命周期：新线索 → 已接触 → 已验证 → 转客户')

@section('actions')
    <a class="btn btn-primary" href="{{ route('crm.leads.create') }}">＋ 新建线索</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-head">
            <h2 class="card-title">线索列表</h2>
            <form method="get" action="{{ route('crm.leads') }}" class="inline-form">
                <select name="status" style="width:120px">
                    <option value="">全部状态</option>
                    @foreach (['new' => '新线索', 'contacted' => '已接触', 'qualified' => '已验证', 'converted' => '已转化', 'lost' => '已流失'] as $k => $v)
                        <option value="{{ $k }}" {{ $status === $k ? 'selected' : '' }}>{{ $v }}</option>
                    @endforeach
                </select>
                <button class="btn btn-sm" type="submit">筛选</button>
            </form>
        </div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr><th>联系人</th><th>公司</th><th>电话</th><th>来源</th><th>评分</th><th>状态</th><th>负责人</th><th class="nowrap">下次跟进</th><th>操作</th></tr>
                    </thead>
                    <tbody>
                    @forelse ($list as $l)
                        <tr>
                            <td class="strong">{{ $l->name }}</td>
                            <td>{{ $l->company ?: '—' }}</td>
                            <td class="mono">{{ $l->phone ?: '—' }}</td>
                            <td class="muted">{{ $l->source ?: '—' }}</td>
                            <td class="mono {{ $l->score >= 60 ? 'strong' : 'muted' }}">{{ $l->score }}</td>
                            <td><span class="badge badge-{{ $l->statusTone($l->status) }}">{{ $l->statusLabel($l->status) }}</span></td>
                            <td class="muted">{{ $l->owner?->name ?? '—' }}</td>
                            <td class="nowrap mono muted">{{ $l->next_follow_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td class="nowrap"><a class="btn btn-sm" href="{{ route('crm.leads.show', $l) }}">查看</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><div class="empty"><div class="big">🤝</div>暂无线索，点击右上角新建</div></td></tr>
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
