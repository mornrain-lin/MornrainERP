@extends('layouts.app')

@section('title', '质检单 {{ $inspection->inspection_no }}')
@section('desc', 'IQC / OQC 判定与处置')

@section('actions')
    <a class="btn" href="{{ route('qc.index') }}">返回列表</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-head">
            <h2 class="card-title">{{ $inspection->inspection_no }}</h2>
            <span class="badge badge-{{ $inspection->result === 'pass' ? 'success' : ($inspection->result === 'fail' ? 'err' : 'muted') }}">
                {{ ['pending' => '待检', 'pass' => '合格', 'fail' => '不合格', 'conditional' => '让步'][$inspection->result] ?? $inspection->result }}
            </span>
        </div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <tbody>
                        <tr><td class="muted">类型</td><td>{{ \App\Models\QcInspection::TYPES[$inspection->type] ?? $inspection->type }}</td></tr>
                        <tr><td class="muted">商品</td><td>{{ $inspection->product?->sku }} · {{ $inspection->product?->name }}</td></tr>
                        <tr><td class="muted">供应商</td><td>{{ $inspection->supplier?->name ?? '—' }}</td></tr>
                        <tr><td class="muted">抽检 / 合格 / 不合格</td><td>{{ $inspection->sample_qty }} / {{ $inspection->pass_qty }} / {{ $inspection->fail_qty }}</td></tr>
                        <tr><td class="muted">检验员</td><td>{{ $inspection->inspector ?: '—' }}</td></tr>
                        <tr><td class="muted">检验时间</td><td class="mono">{{ $inspection->inspected_at?->format('Y-m-d H:i') ?? '—' }}</td></tr>
                        <tr><td class="muted">处置</td><td>{{ ['hold' => '待处置', 'release' => '放行', 'return' => '退货', 'conditional' => '让步接收'][$inspection->disposition] ?? $inspection->disposition }}</td></tr>
                        @if ($inspection->remark)<tr><td class="muted">备注</td><td>{{ $inspection->remark }}</td></tr>@endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if ($inspection->result === 'pending')
        <div class="card">
            <div class="card-head"><h2 class="card-title">录入判定</h2></div>
            <div class="card-body">
                <form method="post" action="{{ route('qc.judge', $inspection) }}">
                    @csrf
                    <div class="form-grid">
                        <label class="field">
                            <span class="field-label req">合格数</span>
                            <input type="number" name="pass_qty" min="0" required>
                        </label>
                        <label class="field">
                            <span class="field-label req">不合格数</span>
                            <input type="number" name="fail_qty" min="0" required>
                        </label>
                        <label class="field">
                            <span class="field-label">整体结果</span>
                            <select name="result">
                                <option value="">按明细自动</option>
                                <option value="pass">合格</option>
                                <option value="fail">不合格</option>
                                <option value="conditional">让步接收</option>
                            </select>
                        </label>
                        <label class="field">
                            <span class="field-label">处置</span>
                            <select name="disposition">
                                <option value="">默认（合格放行 / 不合格退货）</option>
                                <option value="release">放行</option>
                                <option value="return">退货</option>
                                <option value="conditional">让步接收</option>
                            </select>
                        </label>
                        <label class="field">
                            <span class="field-label">检验员</span>
                            <input type="text" name="inspector" value="{{ $inspection->inspector }}" maxlength="60">
                        </label>
                    </div>
                    <div style="margin-top:16px">
                        <button class="btn btn-primary" type="submit">提交判定</button>
                    </div>
                </form>
            </div>
        </div>
    @else
        <div class="card">
            <div class="card-head"><h2 class="card-title">处置</h2></div>
            <div class="card-body">
                <form method="post" action="{{ route('qc.disposition', $inspection) }}">
                    @csrf
                    <select name="disposition" style="width:200px">
                        <option value="release" {{ $inspection->disposition === 'release' ? 'selected' : '' }}>放行</option>
                        <option value="return" {{ $inspection->disposition === 'return' ? 'selected' : '' }}>退货</option>
                        <option value="conditional" {{ $inspection->disposition === 'conditional' ? 'selected' : '' }}>让步接收</option>
                    </select>
                    <button class="btn btn-primary btn-sm" type="submit">更新处置</button>
                    @if ($inspection->result === 'fail')
                        <span class="muted">（不合格单不可直接放行）</span>
                    @endif
                </form>
            </div>
        </div>
    @endif

    @if ($inspection->items->isNotEmpty())
        <div class="card">
            <div class="card-head"><h2 class="card-title">检验项明细</h2></div>
            <div class="card-body tight">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>检验项</th><th>标准</th><th>结果</th><th>备注</th></tr></thead>
                        <tbody>
                        @foreach ($inspection->items as $item)
                            <tr>
                                <td>{{ $item->item_name }}</td>
                                <td class="muted">{{ $item->standard ?: '—' }}</td>
                                <td>{{ ['pending' => '待检', 'pass' => '合格', 'fail' => '不合格'][$item->result] ?? $item->result }}</td>
                                <td class="muted">{{ $item->remark ?: '—' }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
@endsection
