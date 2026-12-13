@extends('layouts.app')

@section('title', '质检管理')
@section('desc', 'IQC 来料检 / OQC 出货检 · 一次合格率 {{ $passRate }}%')

@section('actions')
    <a class="btn btn-primary" href="{{ route('qc.create') }}">＋ 新建质检单</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-head">
            <h2 class="card-title">质检台账</h2>
            <form method="get" action="{{ route('qc.index') }}" class="inline-form">
                <select name="type" style="width:120px">
                    <option value="">全部类型</option>
                    @foreach (\App\Models\QcInspection::TYPES as $k => $v)
                        <option value="{{ $k }}" {{ $type === $k ? 'selected' : '' }}>{{ $v }}</option>
                    @endforeach
                </select>
                <button class="btn btn-sm" type="submit">筛选</button>
            </form>
        </div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr><th>质检单号</th><th>类型</th><th>商品</th><th>供应商</th><th>抽检</th><th>合格</th><th>不合格</th><th>结果</th><th>处置</th><th>操作</th></tr>
                    </thead>
                    <tbody>
                    @forelse ($inspections as $i)
                        @php
                            $resultMap = ['pending' => ['待检', 'muted'], 'pass' => ['合格', 'success'], 'fail' => ['不合格', 'err'], 'conditional' => ['让步', 'warn']];
                            [$rl, $rt] = $resultMap[$i->result] ?? ['未知', 'muted'];
                            $dispMap = ['hold' => '待处置', 'release' => '放行', 'return' => '退货', 'conditional' => '让步接收'];
                        @endphp
                        <tr>
                            <td class="mono">{{ $i->inspection_no }}</td>
                            <td>{{ \App\Models\QcInspection::TYPES[$i->type] ?? $i->type }}</td>
                            <td>{{ $i->product?->name ?? '—' }}</td>
                            <td class="muted">{{ $i->supplier?->name ?? '—' }}</td>
                            <td>{{ $i->sample_qty }}</td>
                            <td>{{ $i->pass_qty }}</td>
                            <td class="{{ $i->fail_qty > 0 ? 'err' : '' }}">{{ $i->fail_qty }}</td>
                            <td><span class="badge badge-{{ $rt }}">{{ $rl }}</span></td>
                            <td>{{ $dispMap[$i->disposition] ?? $i->disposition }}</td>
                            <td class="nowrap"><a class="btn btn-sm" href="{{ route('qc.show', $i) }}">查看</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="10"><div class="empty"><div class="big">🔬</div>暂无质检单</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="pager">{{ $inspections->links() }}</div>
        </div>
    </div>
@endsection
