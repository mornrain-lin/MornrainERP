<?php

return [

    /*
    |--------------------------------------------------------------------------
    | CORS（浏览器跨域）
    |--------------------------------------------------------------------------
    |
    | 仅对 /api/* 生效。allowed_origins 用逗号分隔的白名单（env CORS_ALLOWED_ORIGINS），
    | 生产环境务必收敛到实际前端域名；支持 * 仅限纯内网调试。
    |
    */

    'paths' => ['api/*'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    'allowed_origins' => array_filter(array_map('trim', explode(',', (string) env('CORS_ALLOWED_ORIGINS', '')))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => true,

];
