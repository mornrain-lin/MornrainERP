@extends('layouts.app')

@section('title', '薪资管理')
@section('desc', '月度薪资结构与发放')

@section('actions')
    <a class="btn btn-primary" href="{{ route('hr.salary.create') }}">＋ 生成薪资单</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-head"><h2 class="card-title">薪资单</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>期间</th><th>员工</th><th>基本</th><th>奖金</th><th>扣款</th><th>实发</th><th>状态</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($list as $s)
                        <tr>
                            <td class="nowrap mono">{{ $s->period }}</td>
                            <td>{{ $s->employee?->name ?? '—' }}</td>
                            <td>¥{{ number_format($s->base_salary, 2) }}</td>
                            <td>¥{{ number_format($s->bonus, 2) }}</td>
                            <td>¥{{ number_format($s->deductions, 2) }}</td>
                            <td><b>¥{{ number_format($s->net_pay, 2) }}</b></td>
                            <td><span class="badge badge-{{ $s->statusTone($s->status) }}">{{ $s->statusLabel($s->status) }}</span></td>
                            <td class="nowrap">
                                @if ($s->status === \App\Models\HrSalary::STATUS_DRAFT)
                                    <form method="post" action="{{ route('hr.salary.pay', $s) }}" style="display:inline" onsubmit="return confirm('确认发放该薪资单？')">
                                        @csrf
                                        <button class="btn btn-sm" type="submit">发放</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><div class="empty"><div class="big">💰</div>暂无薪资单</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div style="margin-top:12px">{{ $list->links() }}</div>
        </div>
    </div>
@endsection
