@php
    $labels = [
        'wechat' => '微信支付',
        'alipay' => '支付宝',
        'bank'   => '银行转账',
        'cash'   => '货到付款',
    ];
@endphp
{{ $labels[$m] ?? ($m ?: '—') }}
