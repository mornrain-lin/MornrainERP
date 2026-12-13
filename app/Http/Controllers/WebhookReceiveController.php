<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * 入站 Webhook 接收（各厂商 / 第三方推送给 ERP）
 *
 * 免令牌（外部系统无法持有 ERP 用户令牌），安全由 HMAC 签名保证：
 *   X-Mornrain-Signature = sha256(X-Mornrain-Timestamp.body.SECRET)
 * timestamp 窗口 5 分钟防重放。
 */
class WebhookReceiveController extends Controller
{
    public function receive(Request $request, string $event)
    {
        // 共享密钥走请求头（不入 URL，避免进访问日志）
        $secret = (string) $request->header('X-Mornrain-Webhook-Secret', '');
        if ($secret === '') {
            return response()->json(['message' => '缺少 Webhook 密钥头'], 401);
        }

        $body = (string) $request->getContent();
        $timestamp = (string) $request->header('X-Mornrain-Timestamp', '0');
        $signature = (string) $request->header('X-Mornrain-Signature', '');

        // 时间戳窗口（秒），防重放
        if (abs(time() - (int) $timestamp) > 300) {
            return response()->json(['message' => '时间戳超出窗口'], 401);
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$body, $secret);
        if (! hash_equals($expected, $signature)) {
            Log::warning('入站 Webhook 验签失败', ['ip' => $request->ip()]);

            return response()->json(['message' => '签名校验失败'], 401);
        }

        $event = (string) $request->header('X-Mornrain-Event', 'unknown');
        $payload = json_decode($body, true) ?? [];

        Log::info('入站 Webhook 已接收', ['event' => $event]);

        // 事件落库 / 分发由各业务监听器扩展；此处先确认验签链路可用
        return response()->json([
            'received' => true,
            'event' => $event,
            'payload_keys' => array_keys(is_array($payload) ? $payload : []),
        ]);
    }
}
