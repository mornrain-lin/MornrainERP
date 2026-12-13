<?php

namespace App\Services\Integration;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * 出站 Webhook（HMAC 签名）
 *
 * 向任意第三方系统推送事件（订单发货 / 库存变动 / 财务凭证……），
 * 签名：X-Mornrain-Signature = sha256(timestamp.body.secret)，
 * 接收方按同算法验签，防篡改与重放（timestamp 窗口 5 分钟，由接收侧校验）。
 */
class WebhookDispatcher
{
    public function dispatch(string $endpoint, string $secret, string $event, array $payload): array
    {
        if ($endpoint === '' || ! str_starts_with($endpoint, 'http')) {
            return ['success' => false, 'error' => 'endpoint 未配置'];
        }

        $body = json_encode($payload, JSON_UNESCAPED_UNICODE);
        $timestamp = (string) time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$body, $secret);

        $response = Http::connectTimeout(5)->timeout(15)
            ->withHeaders([
                'Content-Type' => 'application/json',
                'X-Mornrain-Event' => $event,
                'X-Mornrain-Timestamp' => $timestamp,
                'X-Mornrain-Signature' => $signature,
            ])
            ->post($endpoint, $body);

        if ($response->failed()) {
            Log::warning('Webhook 推送失败', ['event' => $event, 'status' => $response->status()]);

            return ['success' => false, 'error' => 'HTTP '.$response->status()];
        }

        return ['success' => true, 'status' => $response->status()];
    }
}
