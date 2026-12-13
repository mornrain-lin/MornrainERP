@extends('layouts.app')

@php
    $wo = $workOrder;
    $inProgress = $wo->status === \App\Models\MesWorkOrder::STATUS_IN_PROGRESS;
    $draft = $wo->status === \App\Models\MesWorkOrder::STATUS_DRAFT;
    $pending = $wo->status === \App\Models\MesWorkOrder::STATUS_PENDING;
    $completed = $wo->status === \App\Models\MesWorkOrder::STATUS_COMPLETED;
@endphp

@section('title', '工单 ' . $wo->work_no)
@section('desc', ($wo->product?->name ?? '') . ' · 生产执行追踪')

@section('actions')
    <a class="btn" href="{{ route('mes.index') }}">← 返回</a>
    @if ($wo->isEditable())
        <a class="btn" href="{{ route('mes.edit', $wo) }}">编辑</a>
    @endif
    @if (!$completed && $wo->status !== \App\Models\MesWorkOrder::STATUS_CANCELLED)
        <form method="post" action="{{ route('mes.destroy', $wo) }}" onsubmit="return confirm('确认删除该工单？')" style="display:inline">
            @csrf @method('delete')
            <button class="btn btn-sm" type="submit">删除</button>
        </form>
    @endif
@endsection

@section('content')
    {{-- 头部 + 状态动作 --}}
    <div class="card" style="margin-bottom:14px">
        <div class="card-head">
            <h2 class="card-title">
                <span class="badge badge-{{ $wo->statusTone($wo->status) }}">{{ $wo->statusLabel($wo->status) }}</span>
                <span class="mono">{{ $wo->work_no }}</span>
                @if ($wo->priority==='urgent')<span class="badge badge-danger">加急</span>@endif
            </h2>
            <div class="nowrap">
                @if ($draft)
                    <form method="post" action="{{ route('mes.submit', $wo) }}" style="display:inline">
                        @csrf<button class="btn btn-primary" type="submit">提交开工</button>
                    </form>
                @elseif ($pending)
                    <form method="post" action="{{ route('mes.start', $wo) }}" style="display:inline">
                        @csrf<button class="btn btn-primary" type="submit">开工</button>
                    </form>
                    <form method="post" action="{{ route('mes.cancel', $wo) }}" style="display:inline" onsubmit="return confirm('确认取消该工单？')">
                        @csrf<button class="btn btn-sm" type="submit">取消</button>
                    </form>
                @elseif ($inProgress)
                    <form method="post" action="{{ route('mes.complete', $wo) }}" style="display:inline" onsubmit="return confirm('确认完工并入库？')">
                        @csrf
                        <input type="number" name="produced_qty" value="{{ $wo->plan_qty }}" min="1" style="width:90px;display:inline-block" title="实际完工数量">
                        <button class="btn btn-primary" type="submit">完工入库</button>
                    </form>
                    <form method="post" action="{{ route('mes.cancel', $wo) }}" style="display:inline" onsubmit="return confirm('确认取消该工单？')">
                        @csrf<button class="btn btn-sm" type="submit">取消</button>
                    </form>
                @elseif ($completed)
                    <form method="post" action="{{ route('mes.reopen', $wo) }}" style="display:inline" onsubmit="return confirm('确认撤回完工？将冲销已入库数量')">
                        @csrf<button class="btn btn-sm" type="submit">撤回完工</button>
                    </form>
                @endif
            </div>
        </div>
        <div class="card-body">
            <div style="display:flex;gap:24px;flex-wrap:wrap;font-size:13px;margin-bottom:12px">
                <div><span class="muted">成品</span><br><b>{{ $wo->product?->name ?? '—' }}</b> <span class="muted mono">{{ $wo->product?->sku }}</span></div>
                <div><span class="muted">计划量</span><br><b>{{ $wo->plan_qty }}</b></div>
                <div><span class="muted">已产</span><br><b>{{ $wo->produced_qty }}</b></div>
                <div><span class="muted">车间</span><br>{{ $wo->workshop ?? '—' }}</div>
                <div><span class="muted">开工 / 交期</span><br>{{ $wo->start_at?->format('Y-m-d') ?? '—' }} ~ {{ $wo->due_at?->format('Y-m-d') ?? '—' }}</div>
                <div><span class="muted">创建人</span><br>{{ $wo->creator?->name ?? '—' }}</div>
            </div>
            <div>
                <div style="height:10px;background:var(--muted-soft);border-radius:6px;overflow:hidden">
                    <div style="height:100%;width:{{ $wo->progressPercent() }}%;background:var(--brand)"></div>
                </div>
                <div class="muted" style="font-size:12px;margin-top:4px">完成进度 {{ $wo->progressPercent() }}%</div>
            </div>
        </div>
    </div>

    <div style="display:flex;gap:16px;align-items:flex-start;flex-wrap:wrap">
        <div style="flex:2;min-width:460px">
            {{-- 工序报工 --}}
            <div class="card" style="margin-bottom:14px">
                <div class="card-head"><h2 class="card-title">工序报工</h2></div>
                <div class="card-body tight">
                    @if ($wo->operations->isEmpty())
                        <div class="empty" style="padding:18px"><div class="big">⚙️</div>未配置工序路线，可在编辑时补充</div>
                    @else
                        <div class="table-wrap">
                            <table class="tbl">
                                <thead><tr><th>序</th><th>工序</th><th>计划 / 完成</th><th>进度</th><th>负责人</th><th>状态</th></tr></thead>
                                <tbody>
                                @foreach ($wo->operations as $op)
                                    <tr>
                                        <td class="nowrap">{{ $op->step_no }}</td>
                                        <td>{{ $op->name }}</td>
                                        <td class="nowrap">{{ $op->planned_qty }} / <b>{{ $op->done_qty }}</b></td>
                                        <td style="min-width:100px">
                                            <div style="height:6px;background:var(--muted-soft);border-radius:4px;overflow:hidden">
                                                <div style="height:100%;width:{{ $op->donePercent() }}%;background:var(--brand)"></div>
                                            </div>
                                        </td>
                                        <td>{{ $op->worker ?? '—' }}</td>
                                        <td><span class="badge badge-{{ $op->statusTone($op->status) }}">{{ \App\Models\MesOperation::statusLabels()[$op->status] ?? $op->status }}</span></td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if ($inProgress)
                            <form method="post" action="{{ route('mes.operation.report', $wo) }}" class="form-inline" style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end">
                                @csrf
                                <div class="field"><label>工序</label>
                                    <select name="operation_id" required>
                                        @foreach ($wo->operations as $op)<option value="{{ $op->id }}">{{ $op->step_no }}. {{ $op->name }}</option>@endforeach
                                    </select>
                                </div>
                                <div class="field"><label>本次报工量</label><input type="number" name="done_qty" min="1" required style="width:110px"></div>
                                <div class="field"><label>报工人员</label><input type="text" name="worker" maxlength="60" style="width:120px"></div>
                                <button class="btn btn-primary" type="submit">报工</button>
                            </form>
                        @endif
                    @endif
                </div>
            </div>

            {{-- 生产领退料 --}}
            <div class="card" style="margin-bottom:14px">
                <div class="card-head"><h2 class="card-title">生产领料 / 退料</h2></div>
                <div class="card-body">
                    @if ($inProgress || $pending)
                        <form method="post" action="{{ route('mes.issue', $wo) }}" class="form-inline" style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end;margin-bottom:10px">
                            @csrf
                            <div class="field"><label>物料</label><select name="product_id" required>@foreach ($products as $p)<option value="{{ $p->id }}">{{ $p->sku }} · {{ $p->name }}</option>@endforeach</select></div>
                            <div class="field"><label>领料量</label><input type="number" name="quantity" min="1" required style="width:90px"></div>
                            <div class="field"><label>备注</label><input type="text" name="remark" maxlength="255" style="width:160px"></div>
                            <button class="btn" type="submit">领料（出库）</button>
                        </form>
                        <form method="post" action="{{ route('mes.return', $wo) }}" class="form-inline" style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end">
                            @csrf
                            <div class="field"><label>物料</label><select name="product_id" required>@foreach ($products as $p)<option value="{{ $p->id }}">{{ $p->sku }} · {{ $p->name }}</option>@endforeach</select></div>
                            <div class="field"><label>退料量</label><input type="number" name="quantity" min="1" required style="width:90px"></div>
                            <div class="field"><label>备注</label><input type="text" name="remark" maxlength="255" style="width:160px"></div>
                            <button class="btn" type="submit">退料（入库）</button>
                        </form>
                    @else
                        <div class="hint muted" style="font-size:12px">仅待开工 / 生产中的工单可领退料。</div>
                    @endif

                    <div class="table-wrap" style="margin-top:12px">
                        <table class="tbl">
                            <thead><tr><th>类型</th><th>物料</th><th>数量</th><th>操作人</th><th>时间</th><th>备注</th></tr></thead>
                            <tbody>
                            @forelse ($wo->materialIssues as $mi)
                                <tr>
                                    <td>@if ($mi->type===\App\Models\MesMaterialIssue::TYPE_RETURN)<span class="badge badge-success">退料</span>@else<span class="badge badge-warn">领料</span>@endif</td>
                                    <td>{{ $mi->product?->name ?? '—' }}</td>
                                    <td class="nowrap">{{ $mi->type===\App\Models\MesMaterialIssue::TYPE_RETURN ? '+' : '-' }}{{ $mi->quantity }}</td>
                                    <td>{{ $mi->operator?->name ?? '—' }}</td>
                                    <td class="nowrap mono">{{ $mi->created_at?->format('m-d H:i') }}</td>
                                    <td class="muted">{{ $mi->remark ?? '' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6"><div class="empty" style="padding:14px">暂无领退料记录</div></td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- 质检 --}}
            <div class="card">
                <div class="card-head"><h2 class="card-title">质量检验</h2></div>
                <div class="card-body">
                    @if ($inProgress)
                        <form method="post" action="{{ route('mes.qc', $wo) }}" class="form-inline" style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end">
                            @csrf
                            <div class="field"><label>抽检总数</label><input type="number" name="checked_qty" min="1" required style="width:90px"></div>
                            <div class="field"><label>合格</label><input type="number" name="pass_qty" min="0" value="0" required style="width:80px"></div>
                            <div class="field"><label>不合格</label><input type="number" name="fail_qty" min="0" value="0" required style="width:80px"></div>
                            <div class="field"><label>判定</label>
                                <select name="result"><option value="pass">合格</option><option value="ng">不合格</option></select>
                            </div>
                            <div class="field"><label>检验员</label><input type="text" name="inspector" maxlength="60" style="width:100px"></div>
                            <button class="btn btn-primary" type="submit">记录质检</button>
                        </form>
                    @else
                        <div class="hint muted" style="font-size:12px">仅生产中的工单可录入质检。</div>
                    @endif

                    <div class="table-wrap" style="margin-top:12px">
                        <table class="tbl">
                            <thead><tr><th>抽检</th><th>合格</th><th>不合格</th><th>判定</th><th>检验员</th><th>时间</th></tr></thead>
                            <tbody>
                            @forelse ($wo->qcRecords as $qc)
                                <tr>
                                    <td>{{ $qc->checked_qty }}</td>
                                    <td class="up">{{ $qc->pass_qty }}</td>
                                    <td class="down">{{ $qc->fail_qty }}</td>
                                    <td><span class="badge badge-{{ $qc->resultTone($qc->result) }}">{{ $qc->resultLabel($qc->result) }}</span></td>
                                    <td>{{ $qc->inspector ?? '—' }}</td>
                                    <td class="nowrap mono">{{ $qc->created_at?->format('m-d H:i') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6"><div class="empty" style="padding:14px">暂无质检记录</div></td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div style="flex:1;min-width:280px">
            <div class="card">
                <div class="card-head"><h2 class="card-title">备注</h2></div>
                <div class="card-body"><div style="white-space:pre-wrap;line-height:1.7">{{ $wo->remark ?: '—' }}</div></div>
            </div>
        </div>
    </div>
@endsection
