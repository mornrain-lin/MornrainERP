@extends('layouts.app')

@section('title', '比价视图')
@section('desc', '同题各供应商报价对照 · 绿色为最低价')

@section('actions')
    <a class="btn" href="{{ route('rfqs.index') }}">返回列表</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-head"><h2 class="card-title">比价矩阵</h2></div>
        <div class="card-body tight">
            @if ($rows->isEmpty())
                <div class="empty"><div class="big">📊</div>无可比价的询价（请选择多张询价单）</div>
            @else
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr><th>商品</th><th>数量</th><th>最低价</th><th>最低价供应商</th><th>全部报价</th></tr>
                        </thead>
                        <tbody>
                        @foreach ($rows as $row)
                            <tr>
                                <td>{{ $row['product_name'] }}<span class="muted">（{{ $row['sku'] }}）</span></td>
                                <td>{{ $row['qty'] }}</td>
                                <td class="mono strong">{{ number_format($row['best_price'], 2) }}</td>
                                <td>{{ $row['best_supplier_name'] }}</td>
                                <td>
                                    @foreach ($row['quotes'] as $q)
                                        <div class="muted">
                                            {{ $q['supplier_name'] }}：
                                            <span class="mono {{ (float) $q['quoted_price'] === $row['best_price'] ? 'strong' : '' }}">{{ number_format($q['quoted_price'], 2) }}</span>
                                            · 交期 {{ $q['delivery_days'] ?: '—' }} 天 · 单总价 {{ number_format($q['rfq_total'], 2) }}
                                        </div>
                                    @endforeach
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
