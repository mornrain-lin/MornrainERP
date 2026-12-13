@extends('layouts.app')

@section('title', '应收应付账龄')
@section('desc', '按 0-30 / 31-60 / 61-90 / 91-180 / 180+ 天分桶（{{ $aging['as_of'] }}）')

@section('actions')
    <form method="get" action="{{ route('finance_gaps.aging') }}" class="inline-form">
        <input type="date" name="as_of" value="{{ $asOf }}" style="width:150px">
        <button class="btn btn-sm" type="submit">切换基准日</button>
    </form>
@endsection

@section('content')
    @foreach (['receivable' => '应收（收入流水）', 'payable' => '应付（支出流水）'] as $key => $label)
        <div class="card">
            <div class="card-head"><h2 class="card-title">{{ $label }}</h2></div>
            <div class="card-body tight">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>账龄区间</th><th>金额</th></tr></thead>
                        <tbody>
                        @foreach ($buckets as $code => $label2)
                            <tr>
                                <td>{{ $label2 }}</td>
                                <td class="mono {{ $aging[$key][$code] > 0 ? 'strong' : 'muted' }}">
                                    {{ number_format($aging[$key][$code], 2) }}
                                </td>
                            </tr>
                        @endforeach
                        <tr>
                            <td class="strong">合计</td>
                            <td class="mono strong">{{ number_format(array_sum($aging[$key]), 2) }}</td>
                        </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endforeach
@endsection
