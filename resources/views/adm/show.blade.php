@extends('layouts.app')

@section('title', '资产 ' . $asset->asset_no)
@section('desc', '资产详情 · 流转记录 · 领用 / 退库 / 送修 / 报废')

@section('actions')
    <a class="btn" href="{{ route('adm.index') }}">返回列表</a>
    @if (! in_array($asset->status, [\App\Models\AdmAsset::STATUS_RETIRED], true))
        <a class="btn" href="{{ route('adm.edit', $asset) }}">编辑</a>
    @endif
@endsection

@section('content')
    <div class="card">
        <div class="card-head">
            <h2 class="card-title">{{ $asset->name }}</h2>
            <span class="badge badge-{{ \App\Models\AdmAsset::statusTone($asset->status) }}">{{ \App\Models\AdmAsset::statusLabel($asset->status) }}</span>
        </div>
        <div class="card-body">
            <div class="form-grid">
                <div class="field"><span class="field-label">资产编号</span><div class="strong mono">{{ $asset->asset_no }}</div></div>
                <div class="field"><span class="field-label">分类</span><div>{{ $asset->category }}</div></div>
                <div class="field"><span class="field-label">规格型号</span><div class="muted">{{ $asset->model ?: '—' }}</div></div>
                <div class="field"><span class="field-label">存放地点</span><div class="muted">{{ $asset->location ?: '—' }}</div></div>
                <div class="field"><span class="field-label">资产原值</span><div class="strong">¥{{ number_format($asset->original_value, 2) }}</div></div>
                <div class="field"><span class="field-label">采购日期</span><div class="muted">{{ $asset->purchase_date?->format('Y-m-d') ?? '—' }}</div></div>
                <div class="field"><span class="field-label">当前保管人</span><div>{{ $asset->custodian?->name ?? '无' }}</div></div>
                <div class="field"><span class="field-label">登记人</span><div class="muted">{{ $asset->creator?->name ?? '—' }}</div></div>
                <div class="field"><span class="field-label">备注</span><div class="muted">{{ $asset->remark ?: '—' }}</div></div>
            </div>
        </div>
    </div>

    {{-- 流转操作 --}}
    @if ($asset->status !== \App\Models\AdmAsset::STATUS_RETIRED)
        <div class="card" style="margin-top:18px">
            <div class="card-head"><h2 class="card-title">资产流转</h2></div>
            <div class="card-body" style="display:flex;gap:14px;flex-wrap:wrap;align-items:flex-end">
                @if ($asset->status === \App\Models\AdmAsset::STATUS_IDLE)
                    <form method="post" action="{{ route('adm.receive', $asset) }}" class="inline-form"
                          onsubmit="return confirm('确认领用该资产？将登记领用人为保管人')">
                        @csrf
                        <select name="target_user_id" style="width:150px" required>
                            <option value="">选择领用人</option>
                            @foreach ($users as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="remark" maxlength="255" placeholder="领用说明（选填）" style="width:180px">
                        <button class="btn btn-primary" type="submit">领用</button>
                    </form>
                @endif

                @if ($asset->status === \App\Models\AdmAsset::STATUS_IN_USE)
                    <form method="post" action="{{ route('adm.return', $asset) }}"
                          onsubmit="return confirm('确认退库？保管人将清空')">@csrf
                        <button class="btn" type="submit">退库</button>
                    </form>
                @endif

                @if (in_array($asset->status, [\App\Models\AdmAsset::STATUS_IDLE, \App\Models\AdmAsset::STATUS_IN_USE], true))
                    <form method="post" action="{{ route('adm.repair', $asset) }}" class="inline-form"
                          onsubmit="return confirm('确认送修？状态将变为维修中')">
                        @csrf
                        <input type="text" name="remark" maxlength="255" placeholder="故障描述（选填）" style="width:180px">
                        <button class="btn" type="submit">送修</button>
                    </form>
                @endif

                @if ($asset->status === \App\Models\AdmAsset::STATUS_REPAIRING)
                    <form method="post" action="{{ route('adm.repair-done', $asset) }}" class="inline-form"
                          onsubmit="return confirm('确认修复完成？资产将回到闲置')">
                        @csrf
                        <input type="text" name="remark" maxlength="255" placeholder="维修结果（选填）" style="width:180px">
                        <button class="btn" type="submit">修复完成</button>
                    </form>
                @endif

                <form method="post" action="{{ route('adm.retire', $asset) }}" class="inline-form"
                      onsubmit="return confirm('报废不可撤销，确认报废该资产？')">
                    @csrf
                    <input type="text" name="remark" maxlength="255" placeholder="报废原因（选填）" style="width:180px">
                    <button class="btn btn-danger" type="submit">报废</button>
                </form>

                @if (in_array($asset->status, [\App\Models\AdmAsset::STATUS_IDLE, \App\Models\AdmAsset::STATUS_RETIRED], true))
                    <form method="post" action="{{ route('adm.destroy', $asset) }}"
                          onsubmit="return confirm('删除资产将同时删除其流转记录，确认删除？')">@csrf @method('DELETE')
                        <button class="btn btn-danger" type="submit">删除</button>
                    </form>
                @endif
            </div>
        </div>
    @else
        <div class="card" style="margin-top:18px">
            <div class="card-body">
                <div class="alert alert-err"><span>!</span><span>该资产已报废，仅保留台账与流转记录备查</span></div>
            </div>
        </div>
    @endif

    {{-- 流转记录 --}}
    <div class="card" style="margin-top:18px">
        <div class="card-head"><h2 class="card-title">流转记录</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>时间</th><th>动作</th><th>操作人</th><th>领用人 / 保管人</th><th>说明</th></tr></thead>
                    <tbody>
                    @forelse ($asset->logs as $log)
                        <tr>
                            <td class="nowrap mono">{{ $log->created_at?->format('Y-m-d H:i') }}</td>
                            <td><span class="badge badge-{{ \App\Models\AdmAssetLog::actionTone($log->action) }}">{{ \App\Models\AdmAssetLog::actionLabel($log->action) }}</span></td>
                            <td>{{ $log->operator?->name ?? '—' }}</td>
                            <td>{{ $log->targetUser?->name ?? '—' }}</td>
                            <td class="muted">{{ $log->remark ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty">暂无流转记录</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
