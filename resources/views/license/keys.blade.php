@extends('layouts.app')

@section('title', '密钥发行台账')
@section('desc', '批量生成的激活码清单：一行一码，卖一套发一个')

@section('content')
<div class="card">
    <div class="card-head">
        <h2 class="card-title">密钥发行台账</h2>
        <a class="btn" href="{{ route('license.index') }}">← 激活管理</a>
    </div>
    <div class="card-body">
        <div class="kpi-grid">
            @foreach (['unused' => '未售出', 'used' => '已售出', 'void' => '已作废'] as $status => $label)
                <div class="kpi">
                    <div class="kpi-label">{{ $label }}</div>
                    <div class="kpi-value">
                        {{ $stats[$plan.'|'.$status] ?? 0 }}
                        @if ($status === 'unused') <span class="badge badge-info">可发放</span> @endif
                    </div>
                </div>
            @endforeach
        </div>

        <div class="alert alert-ok">
            批量生成：<code>php artisan license:batch --plan=pro --count=100 --expires=20271231</code>
            <span class="muted">（enterprise 同理；生成后密钥文件在 storage/app/，一行一码）</span>
        </div>

        @if ($keys->isEmpty())
            <div class="empty">没有未售出的密钥。生成新批次后在此查看，一行一码发给客户。</div>
        @else
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>#</th><th>激活码（点击复制）</th><th>套餐</th><th>到期</th></tr></thead>
                    <tbody>
                    @foreach ($keys as $k)
                        <tr>
                            <td class="muted">{{ $k->id }}</td>
                            <td class="mono copy-cell" data-code="{{ $k->code }}">{{ $k->code }}</td>
                            <td>{{ strtoupper($k->plan) }}</td>
                            <td class="muted">{{ $k->expires_at?->format('Y-m-d') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <p class="muted">客户登录后台「激活码」页粘贴即生效；已售出的密钥自动失效，无法二次激活。</p>
        @endif
    </div>
</div>

<script>
document.querySelectorAll('.copy-cell').forEach(function (el) {
    el.addEventListener('click', function () {
        var code = this.dataset.code;
        if (navigator.clipboard) {
            navigator.clipboard.writeText(code);
        }
        var note = document.createElement('span');
        note.className = 'badge badge-success';
        note.textContent = '已复制';
        this.appendChild(note);
        setTimeout(function () { note.remove(); }, 1200);
    });
});
</script>
@endsection
