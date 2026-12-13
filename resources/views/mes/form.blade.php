@extends('layouts.app')

@section('title', $editing ? '编辑工单' : '新建工单')
@section('desc', '维护生产工单与工序路线')

@section('actions')
    <a class="btn" href="{{ route('mes.index') }}">← 返回</a>
@endsection

@section('content')
    <form method="post" action="{{ $editing ? route('mes.update', $wo) : route('mes.store') }}">
        @csrf
        @if ($editing) @method('put') @endif

        <div class="card" style="margin-bottom:14px">
            <div class="card-head"><h2 class="card-title">基础信息</h2></div>
            <div class="card-body">
                <div class="form-row">
                    <div class="field">
                        <label>成品 *</label>
                        <select name="product_id" required>
                            <option value="">请选择成品</option>
                            @foreach ($products as $p)
                                <option value="{{ $p->id }}" @selected(old('product_id', $wo->product_id ?? null)==$p->id)>
                                    {{ $p->sku }} · {{ $p->name }}（库存 {{ $p->stock }}）
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label>计划产量 *</label>
                        <input type="number" name="plan_qty" min="1" value="{{ old('plan_qty', $wo->plan_qty ?? '') }}" required>
                    </div>
                    <div class="field">
                        <label>优先级</label>
                        <select name="priority">
                            <option value="normal" @selected(old('priority', $wo->priority ?? 'normal')==='normal')>常规</option>
                            <option value="urgent" @selected(old('priority', $wo->priority ?? '')==='urgent')>加急</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label>车间 / 产线</label>
                        <input type="text" name="workshop" value="{{ old('workshop', $wo->workshop ?? '') }}" maxlength="80" placeholder="如：一号车间">
                    </div>
                    <div class="field"><label>开工日期</label><input type="date" name="start_at" value="{{ old('start_at', $wo->start_at?->format('Y-m-d') ?? '') }}"></div>
                    <div class="field"><label>交期</label><input type="date" name="due_at" value="{{ old('due_at', $wo->due_at?->format('Y-m-d') ?? '') }}"></div>
                </div>
                <div class="field" style="margin-top:10px">
                    <label>备注</label>
                    <textarea name="remark" rows="2" maxlength="1000">{{ old('remark', $wo->remark ?? '') }}</textarea>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <h2 class="card-title">工序路线</h2>
                <button type="button" class="btn btn-sm" onclick="addOp()">＋ 添加工序</button>
            </div>
            <div class="card-body">
                <div id="ops">
                    @foreach (old('operations', $wo->operations ?? []) as $i => $op)
                        @php
                            $idx = is_numeric($i) ? $i : $loop->index;
                            $name = is_array($op) ? ($op['name'] ?? '') : ($op->name ?? '');
                            $qty = is_array($op) ? ($op['planned_qty'] ?? '') : ($op->planned_qty ?? '');
                        @endphp
                        <div class="op-row" style="display:flex;gap:10px;margin-bottom:8px;align-items:center">
                            <input type="text" name="operations[{{ $idx }}][name]" value="{{ $name }}" placeholder="工序名" style="flex:2">
                            <input type="number" name="operations[{{ $idx }}][planned_qty]" value="{{ $qty }}" placeholder="计划量" style="flex:1" min="0">
                            <button type="button" class="btn btn-sm" onclick="this.parentNode.remove()">删除</button>
                        </div>
                    @endforeach
                </div>
                <div class="hint muted" style="font-size:12px">工序为可选项；不填则仅按工单维度报工与完工。</div>
            </div>
        </div>

        <div style="margin-top:14px">
            <button class="btn btn-primary" type="submit">{{ $editing ? '保存修改' : '创建工单' }}</button>
        </div>
    </form>

    <script>
        let opSeq = {{ isset($wo) ? ($wo->operations->count() ?: 0) : 0 }};
        function addOp() {
            const div = document.createElement('div');
            div.className = 'op-row';
            div.style.cssText = 'display:flex;gap:10px;margin-bottom:8px;align-items:center';
            div.innerHTML =
                '<input type="text" name="operations[' + opSeq + '][name]" placeholder="工序名" style="flex:2">' +
                '<input type="number" name="operations[' + opSeq + '][planned_qty]" placeholder="计划量" style="flex:1" min="0">' +
                '<button type="button" class="btn btn-sm" onclick="this.parentNode.remove()">删除</button>';
            document.getElementById('ops').appendChild(div);
            opSeq++;
        }
    </script>
@endsection
