@extends('layouts.app')

@section('title', '薪资规则')
@section('desc', '个税起征点 / 累进税率 / 社保公积金比例 / 考勤扣款')

@section('actions')
    <a class="btn" href="{{ route('hr.salary.index') }}">← 返回</a>
@endsection

@php($b = $rule->tax_brackets)
@section('content')
    <form method="post" action="{{ route('hr.salary.rules.update') }}">
        @csrf @method('put')
        <div class="card">
            <div class="card-head"><h2 class="card-title">基础参数</h2></div>
            <div class="card-body">
                <div class="form-row">
                    <div class="field"><label>规则名称</label><input type="text" name="name" maxlength="60" value="{{ old('name', $rule->name) }}" required></div>
                    <div class="field"><label>个税起征点（月）</label><input type="number" step="0.01" name="tax_threshold" min="0" value="{{ old('tax_threshold', $rule->tax_threshold) }}" required></div>
                </div>
                <div class="form-row">
                    <div class="field"><label>养老个人比例</label><input type="number" step="0.001" name="pension_rate" min="0" max="1" value="{{ old('pension_rate', $rule->pension_rate) }}" required></div>
                    <div class="field"><label>医疗个人比例</label><input type="number" step="0.001" name="medical_rate" min="0" max="1" value="{{ old('medical_rate', $rule->medical_rate) }}" required></div>
                    <div class="field"><label>失业个人比例</label><input type="number" step="0.001" name="unemployment_rate" min="0" max="1" value="{{ old('unemployment_rate', $rule->unemployment_rate) }}" required></div>
                    <div class="field"><label>公积金个人比例</label><input type="number" step="0.001" name="housing_rate" min="0" max="1" value="{{ old('housing_rate', $rule->housing_rate) }}" required></div>
                </div>
                <div class="form-row">
                    <div class="field"><label>迟到单次扣款（¥）</label><input type="number" step="0.01" name="late_deduct" min="0" value="{{ old('late_deduct', $rule->late_deduct) }}" required></div>
                    <div class="field"><label>缺勤单日扣款倍数（×日薪）</label><input type="number" step="0.01" name="deduct_per_day" min="0" max="10" value="{{ old('deduct_per_day', $rule->deduct_per_day) }}" required></div>
                </div>
                <div class="muted" style="font-size:12px">日薪 = 基本工资 / 21.75；社保个人合计 = 养老 + 医疗 + 失业；个税 = 应纳税所得 × 税率 - 速算扣除。</div>
            </div>
        </div>
        <div class="card" style="margin-top:14px">
            <div class="card-head"><h2 class="card-title">月度累进税率表（工资薪金所得）</h2></div>
            <div class="card-body">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>级距上限（元）</th><th>税率</th><th>速算扣除</th></tr></thead>
                        <tbody>
                        @for ($i = 0; $i < 6; $i++)
                            @php($bkt = $b[$i] ?? null)
                            <tr>
                                <td><input type="number" step="0.01" min="0" name="cap{{ $i + 1 }}" value="{{ old('cap' . ($i + 1), $bkt['cap'] ?? '') }}" placeholder="第{{ $i + 1 }}级上限（可空）"></td>
                                <td><input type="number" step="0.001" min="0" max="1" name="rate{{ $i + 1 }}" value="{{ old('rate' . ($i + 1), $bkt['rate'] ?? 0) }}" required></td>
                                <td><input type="number" step="0.01" min="0" name="quick{{ $i + 1 }}" value="{{ old('quick' . ($i + 1), $bkt['quick'] ?? 0) }}" required></td>
                            </tr>
                        @endfor
                        </tbody>
                    </table>
                </div>
                <div class="muted" style="font-size:12px;margin-top:8px">第 6 行为最高档（45% / 15160），级距上限固定为空（超出 80000 部分适用）。税率表用于月度预扣。</div>
            </div>
        </div>
        <div style="margin-top:14px"><button class="btn btn-primary" type="submit">保存规则</button></div>
    </form>
@endsection
