<?php

return [

    /*
    |--------------------------------------------------------------------------
    | 外部系统接入
    |--------------------------------------------------------------------------
    |
    | 每个厂商一段配置，密钥只从 env 读，界面永不回显。
    | 全部留空 = 对应客户端 isConfigured()=false，业务侧 fail-closed 跳过同步。
    |
    */

    'sap' => [
        'base_url' => env('SAP_BASE_URL', ''),
        'user' => env('SAP_USER', ''),
        'password' => env('SAP_PASSWORD', ''),
        'sap_client' => env('SAP_CLIENT', '000'),
        // OAuth client credentials（与 Basic 二选一，优先 OAuth）
        'oauth_token_endpoint' => env('SAP_OAUTH_TOKEN_ENDPOINT', ''),
        'client_id' => env('SAP_CLIENT_ID', ''),
        'client_secret' => env('SAP_CLIENT_SECRET', ''),
    ],

    'microsoft' => [
        'tenant_id' => env('MICROSOFT_TENANT_ID', ''),
        'client_id' => env('MICROSOFT_CLIENT_ID', ''),
        'client_secret' => env('MICROSOFT_CLIENT_SECRET', ''),
        'audience' => env('MICROSOFT_AUDIENCE', 'https://graph.microsoft.com'),
    ],

    'kingdee' => [
        'base_url' => env('KINGDEE_BASE_URL', ''),
        'app_id' => env('KINGDEE_APP_ID', ''),
        'app_secret' => env('KINGDEE_APP_SECRET', ''),
        'access_token' => env('KINGDEE_ACCESS_TOKEN', ''),
    ],

    'yonyou' => [
        'base_url' => env('YONYOU_BASE_URL', ''),
        'app_key' => env('YONYOU_APP_KEY', ''),
        'app_secret' => env('YONYOU_APP_SECRET', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | 出站 Webhook
    |--------------------------------------------------------------------------
    |
    | event => [endpoint, secret]；推送时按事件名取配置。
    |
    */

    'webhooks' => [
        'order.shipped' => [
            'endpoint' => env('WEBHOOK_ORDER_SHIPPED_URL', ''),
            'secret' => env('WEBHOOK_ORDER_SHIPPED_SECRET', ''),
        ],
        'inventory.adjusted' => [
            'endpoint' => env('WEBHOOK_INVENTORY_ADJUSTED_URL', ''),
            'secret' => env('WEBHOOK_INVENTORY_ADJUSTED_SECRET', ''),
        ],
    ],

];
