@extends('layouts.app')

@section('title', '薪资管理')
@section('desc', '工资单生成 · 个税社保计算 · 与考勤联动 · 发放')

@section('actions')
    <a class="btn btn-primary" href="{{ route('hr.salary.create') }}">＋ 生成工资单</a>
    <a class="btn" href="{{ route('hr.salary.rules') }}">⚙ 薪资规则</a>
@endsection

@section('content')
    <form method="get" class="filter-bar" style="margin-bottom:14px">
        <div class="field">
            <label>期间</label>
            <input type="month" name="period" value="{{ $period }}" onchange="this.form.submit()" style="width:170px">
        </div>
        <button class="btn btn-ghost" type="submit">筛选</button>
        <form method="post" action="{{ route('hr.salary.generate-month') }}" style="margin-left:8px" onsubmit="return confirm('将为全部在职员工生成 {{ $period ?: now()->format('Y-m') }} 工资单，重复期间自动跳过，确认？')">
            @csrf
            <input type="hidden" name="period" value="{{ $period ?: now()->format('Y-m') }}">
            <button class="btn" type="submit">批量生成（在职全部）</button>
        </form>
    </form>

    <div class="card">
        <div class="card-head"><h2 class="card-title">工资单</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>期间</th><th>员工</th><th>应发</th><th>社保</th><th>公积金</th><th>个税</th><th>考勤扣款</th><th>实发</th><th>状态</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($list as $s)
                        <tr>
                            <td class="nowrap mono">{{ $s->period }}</td>
                            <td>{{ $s->employee?->name ?? '—' }}</td>
                            <td>¥{{ number_format($s->gross_pay, 2) }}</td>
                            <td>¥{{ number_format($s->social_insurance, 2) }}</td>
                            <td>¥{{ number_format($s->housing_fund, 2) }}</td>
                            <td>¥{{ number_format($s->income_tax, 2) }}</td>
                            <td>¥{{ number_format($s->attendance_deduction, 2) }}</td>
                            <td><b>¥{{ number_format($s->net_pay, 2) }}</b></td>
                            <td><span class="badge badge-{{ $s->statusTone($s->status) }}">{{ $s->statusLabel($s->status) }}</span></td>
                            <td class="nowrap">
                                <a class="btn btn-ghost btn-sm" href="{{ route('hr.salary.show', $s) }}">详情</a>
                                @if ($s->status === \App\Models\HrSalary::STATUS_DRAFT)
                                    <form method="post" action="{{ route('hr.salary.pay', $s) }}" style="display:inline" onsubmit="return confirm('确认发放该工资单？')">
                                        @csrf
                                        <button class="btn btn-sm" type="submit">发放</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10"><div class="empty"><div class="big">💰</div>暂无工资单</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div style="margin-top:12px">{{ $list->links() }}</div>
        </div>
    </div>
@endsection
