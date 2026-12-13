<?php

use App\Http\Middleware\EnsureApiToken;
use App\Http\Middleware\EnsurePermission;
use App\Http\Controllers\ApiIntegrationController;
use App\Http\Controllers\ApiOrderController;
use App\Http\Controllers\ApiProductController;
use App\Http\Controllers\ApiFinanceController;
use App\Http\Controllers\ApiShipmentController;
use App\Http\Controllers\ScanController;
use App\Http\Controllers\WebhookReceiveController;
use Illuminate\Http\Middleware\HandleCors;
use Illuminate\Support\Facades\Route;

/*
| REST API（Bearer 令牌认证，只读为主）
|
| 认证：Authorization: Bearer <users.api_token>
| 权限：复用 Web 端 permission 中间件；套餐门禁在控制器内按 LicenseService 校验
| CORS：HandleCors 按 config/cors.php 白名单放行浏览器跨域调用
*/

Route::middleware([HandleCors::class, EnsureApiToken::class, 'throttle:api'])->group(function () {

    Route::get('/products', [ApiProductController::class, 'index'])
        ->middleware('permission:product.view');

    Route::get('/orders', [ApiOrderController::class, 'index'])
        ->middleware('permission:order.view');

    Route::get('/orders/{order}', [ApiOrderController::class, 'show'])
        ->middleware('permission:order.view');

    Route::get('/finance/summary', [ApiFinanceController::class, 'summary'])
        ->middleware('permission:finance.flow.view');

    Route::get('/shipments/{shipment}/tracking', [ApiShipmentController::class, 'tracking'])
        ->middleware('permission:order.view');

    // ---- 移动端扫码（手持终端 / PDA，permission:product.view 读 / inventory.adjust 写）----
    Route::get('/scan/lookup/{sku}', [ScanController::class, 'lookup'])
        ->middleware('permission:product.view');
    Route::get('/scan/movements', [ScanController::class, 'movements'])
        ->middleware('permission:product.view');
    Route::post('/scan/stock', [ScanController::class, 'stock'])
        ->middleware('permission:inventory.adjust');

    // ---- 外部系统接入（令牌认证 + settings 权限）----
    Route::get('/integration/status', [ApiIntegrationController::class, 'status'])
        ->middleware('permission:settings.view');

    Route::post('/integration/sync/products', [ApiIntegrationController::class, 'syncProducts'])
        ->middleware('permission:settings.update');

    Route::post('/integration/push', [ApiIntegrationController::class, 'push'])
        ->middleware('permission:settings.update');

    Route::post('/integration/webhook/{event}', [ApiIntegrationController::class, 'dispatchWebhook'])
        ->middleware('permission:settings.update');
});

/*
| 入站 Webhook（厂商 / 第三方 → ERP）
|
| 免令牌：安全由 HMAC 签名 + 时间戳窗口保证（WebhookReceiveController）
*/
Route::middleware([HandleCors::class])->group(function () {
    Route::post('/webhooks/{event}', [WebhookReceiveController::class, 'receive']);
});
