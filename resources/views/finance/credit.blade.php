@extends('layouts.app')

@section('title', '客户信用台账')
@section('desc', '额度 / 已用 / 可用 / 占用率（已用 = 未收销售款）')

@section('content')
    <div class="card">
        <div class="card-head"><h2 class="card-title">信用额度</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>客户</th><th>额度</th><th>已用</th><th>可用</th><th>占用率</th></tr></thead>
                    <tbody>
                    @forelse ($rows as $row)
                        @php $util = $row['utilization']; @endphp
                        <tr>
                            <td class="strong">{{ $row['customer']->name }}</td>
                            <td class="mono">{{ $row['limit'] > 0 ? number_format($row['limit'], 2) : '不限' }}</td>
                            <td class="mono">{{ number_format($row['used'], 2) }}</td>
                            <td class="mono {{ $row['available'] !== INF && $row['available'] < $row['limit'] * 0.2 ? 'err' : '' }}">
                                {{ $row['available'] === INF ? '不限' : number_format($row['available'], 2) }}
                            </td>
                            <td class="mono {{ $util >= 80 ? 'err' : ($util >= 60 ? '' : '') }}">{{ $util }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="empty"><div class="big">🏦</div>暂无客户</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
