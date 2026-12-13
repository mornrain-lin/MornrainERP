@extends('layouts.app')

@section('title', '云售后')
@section('desc', '售后工单 · 登记 / 指派 / 处理 / 解决')

@section('actions')
    <a class="btn btn-primary" href="{{ route('aftersale.create') }}">＋ 新建工单</a>
@endsection

@section('content')
    <div class="kpi-grid">
        <div class="kpi"><div class="kpi-label">待处理</div><div class="kpi-value">{{ $pending }}</div><div class="kpi-foot">新工单待指派</div></div>
        <div class="kpi"><div class="kpi-label">处理中</div><div class="kpi-value">{{ $processing }}</div><div class="kpi-foot">正在跟进</div></div>
        <div class="kpi"><div class="kpi-label">待客户确认</div><div class="kpi-value">{{ $waiting }}</div><div class="kpi-foot">等客户反馈</div></div>
        <div class="kpi"><div class="kpi-label">已解决</div><div class="kpi-value">{{ $resolved }}</div><div class="kpi-foot">已给出处理结果</div></div>
        <div class="kpi"><div class="kpi-label">已关闭</div><div class="kpi-value">{{ $closed }}</div><div class="kpi-foot">归档结束</div></div>
        @if ($urgent > 0)
            <div class="kpi"><div class="kpi-label">紧急未结</div><div class="kpi-value">{{ $urgent }}</div><div class="kpi-foot">高优先级未解决</div></div>
        @endif
    </div>

    <div class="card">
        <div class="card-head">
            <h2 class="card-title">工单列表</h2>
            <div class="card-tools">
                <a class="btn btn-sm {{ $status === 'all' ? 'btn-primary' : '' }}" href="{{ route('aftersale.index') }}">全部</a>
                @foreach (['pending' => '待处理', 'processing' => '处理中', 'waiting' => '待确认', 'resolved' => '已解决', 'closed' => '已关闭'] as $k => $label)
                    <a class="btn btn-sm {{ $status === $k ? 'btn-primary' : '' }}" href="{{ route('aftersale.index', ['status' => $k]) }}">{{ $label }}</a>
                @endforeach
            </div>
        </div>
        <div class="card-body tight">
            @if ($list->isEmpty())
                <div class="empty"><div class="big">🎫</div>暂无售后工单</div>
            @else
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>工单号</th><th>类型</th><th>主题</th><th>客户</th><th>订单号</th><th>优先级</th><th>状态</th><th>处理人</th><th>创建时间</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($list as $t)
                            <tr>
                                <td class="mono">{{ $t->ticket_no }}</td>
                                <td>{{ \App\Models\AfterSaleTicket::typeLabel($t->type) }}</td>
                                <td class="cell-main">{{ $t->subject }}</td>
                                <td>{{ $t->customer_name ?? ($t->customer->name ?? '—') }}</td>
                                <td class="mono">{{ $t->order_no ?? '—' }}</td>
                                <td><span class="badge badge-{{ \App\Models\AfterSaleTicket::priorityTone($t->priority) }}">{{ \App\Models\AfterSaleTicket::priorityLabel($t->priority) }}</span></td>
                                <td><span class="badge badge-{{ \App\Models\AfterSaleTicket::statusTone($t->status) }}">{{ \App\Models\AfterSaleTicket::statusLabel($t->status) }}</span></td>
                                <td>{{ $t->handler->name ?? '—' }}</td>
                                <td class="nowrap">{{ $t->created_at->format('Y-m-d H:i') }}</td>
                                <td><a class="btn btn-sm" href="{{ route('aftersale.show', $t) }}">处理</a></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="pagination-wrap">{{ $list->links() }}</div>
            @endif
        </div>
    </div>
@endsection
