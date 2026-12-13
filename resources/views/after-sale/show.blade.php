@extends('layouts.app')

@section('title', '售后工单 '.$ticket->ticket_no)
@section('desc', '云售后 · 工单详情与处理')

@section('actions')
    <a class="btn" href="{{ route('aftersale.index') }}">返回列表</a>
@endsection

@section('content')
    @if (session('success'))
        <div class="alert alert-ok">{{ session('success') }}</div>
    @endif

    <div class="card">
        <div class="card-head">
            <h2 class="card-title">{{ $ticket->ticket_no }} · {{ $ticket->subject }}</h2>
            <div class="card-tools">
                <span class="badge badge-{{ \App\Models\AfterSaleTicket::priorityTone($ticket->priority) }}">{{ \App\Models\AfterSaleTicket::priorityLabel($ticket->priority) }}优先级</span>
                <span class="badge badge-{{ \App\Models\AfterSaleTicket::statusTone($ticket->status) }}">{{ \App\Models\AfterSaleTicket::statusLabel($ticket->status) }}</span>
            </div>
        </div>
        <div class="card-body">
            <div class="info-grid">
                <div><span>类型</span><span>{{ \App\Models\AfterSaleTicket::typeLabel($ticket->type) }}</span></div>
                <div><span>订单号</span><span class="mono">{{ $ticket->order_no ?? '—' }}</span></div>
                <div><span>客户</span><span>{{ $ticket->customer_name ?? ($ticket->customer->name ?? '—') }}</span></div>
                <div><span>联系方式</span><span>{{ $ticket->contact ?? '—' }}</span></div>
                <div><span>处理人</span><span>{{ $ticket->handler->name ?? '未指派' }}</span></div>
                <div><span>创建人</span><span>{{ $ticket->creator->name ?? '—' }}</span></div>
                <div><span>创建时间</span><span class="nowrap">{{ $ticket->created_at->format('Y-m-d H:i') }}</span></div>
                <div><span>解决时间</span><span class="nowrap">{{ $ticket->resolved_at?->format('Y-m-d H:i') ?? '—' }}</span></div>
            </div>

            <h3 class="card-title">问题描述</h3>
            <p>{{ $ticket->description }}</p>
            @if ($ticket->resolution)
                <h3 class="card-title">处理结果</h3>
                <p>{{ $ticket->resolution }}</p>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">处理操作</h2></div>
        <div class="card-body">
            <form method="POST" action="{{ route('aftersale.progress', $ticket) }}" class="form-grid">
                @csrf
                <div class="field">
                    <label>记录处理进度</label>
                    <textarea name="content" rows="2" placeholder="本次处理动作 / 与客户沟通结果" required maxlength="500"></textarea>
                </div>
                <div class="field">
                    <button type="submit" class="btn">记进度</button>
                </div>
            </form>

            <form method="POST" action="{{ route('aftersale.assign', $ticket) }}" class="form-grid">
                @csrf
                <div class="field">
                    <label>指派处理人</label>
                    <select name="handler_id" required>
                        @foreach ($handlers as $u)
                            <option value="{{ $u->id }}" @selected($ticket->handler_id === $u->id)>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <button type="submit" class="btn">指派</button>
                </div>
            </form>

            @if (! in_array($ticket->status, [\App\Models\AfterSaleTicket::STATUS_RESOLVED, \App\Models\AfterSaleTicket::STATUS_CLOSED]))
                <form method="POST" action="{{ route('aftersale.resolve', $ticket) }}" class="form-grid">
                    @csrf
                    <div class="field">
                        <label>标记解决（填写处理结果）</label>
                        <textarea name="resolution" rows="2" placeholder="最终处理结果：退款 / 换货 / 维修完成 / 已解释…" required maxlength="500"></textarea>
                    </div>
                    <div class="field">
                        <button type="submit" class="btn btn-primary">标记解决</button>
                    </div>
                </form>
            @elseif ($ticket->status === \App\Models\AfterSaleTicket::STATUS_RESOLVED)
                <form method="POST" action="{{ route('aftersale.close', $ticket) }}">
                    @csrf
                    <button type="submit" class="btn">关闭工单</button>
                </form>
            @elseif ($ticket->status === \App\Models\AfterSaleTicket::STATUS_CLOSED)
                <form method="POST" action="{{ route('aftersale.reopen', $ticket) }}">
                    @csrf
                    <button type="submit" class="btn">重新开启</button>
                </form>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">处理记录</h2></div>
        <div class="card-body tight">
            @if ($ticket->logs->isEmpty())
                <div class="empty"><div class="big">📋</div>暂无处理记录</div>
            @else
                <ul class="timeline">
                    @foreach ($ticket->logs as $log)
                        <li>
                            <span class="t-status">{{ \App\Models\AfterSaleLog::actionLabel($log->action) }}</span>
                            <span class="t-time">{{ $log->operator->name ?? '系统' }} · {{ $log->created_at->format('Y-m-d H:i') }}</span>
                            <span class="t-desc">{{ $log->content }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
@endsection
