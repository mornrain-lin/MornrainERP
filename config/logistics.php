<?php

return [

    /*
    |--------------------------------------------------------------------------
    | 物流轨迹对接
    |--------------------------------------------------------------------------
    |
    | carrier.endpoint 留空（或非 http 开头）时，HttpCarrierTracker 自动回退
    | MockCarrierTracker 演示轨迹，生产环境接入真实承运商 API 时填写：
    |   - endpoint：轨迹查询接口地址（POST，接受 tracking_no / carrier）
    |   - api_key ：密钥（界面永不回显明文）
    |   - code   ：承运商编码（随请求发送）
    |   - timeout：超时秒数
    |
    */

    'carrier' => [
        'endpoint' => env('LOGISTICS_CARRIER_ENDPOINT', ''),
        'api_key' => env('LOGISTICS_CARRIER_API_KEY', ''),
        'code' => env('LOGISTICS_CARRIER_CODE', ''),
        'timeout' => (int) env('LOGISTICS_CARRIER_TIMEOUT', 10),
    ],

];
