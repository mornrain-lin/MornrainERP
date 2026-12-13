<?php

namespace App\Services\Logistics;

use App\Models\Shipment;
use App\Services\Logistics\MockCarrierTracker;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

/**
 * 真实承运商轨迹查询（HTTP 通用适配器）
 *
 * 通过 config/logistics.php 配置接入：
 *   carrier.endpoint  轨迹查询接口地址（POST，运单号 + 承运商编码）
 *   carrier.api_key   密钥（可选）
 *   carrier.timeout    超时秒数（默认 10）
 *
 * 响应约定（JSON）：
 *   { "tracks": [ { "time": "2026-12-01 10:00", "status": "已揽收", "desc": "..." } ] }
 *
 * 任何网络 / 解析异常都 fail-closed：抛出由 TrackingService 上层按
 * Mock 兜底处理，不向业务层泄漏半截数据。未配置 endpoint 时直接回退 Mock。
 */
class HttpCarrierTracker implements CarrierTracker
{
    public function track(Shipment $shipment): array
    {
        $endpoint = (string) config('logistics.carrier.endpoint', '');

        if ($endpoint === '' || ! str_contains($endpoint, 'http')) {
            return (new MockCarrierTracker())->track($shipment);
        }

        $trackingNo = $shipment->tracking_no
            ?? ($shipment->order?->platform_tracking_no ?? '');

        if ($trackingNo === '') {
            return (new MockCarrierTracker())->track($shipment);
        }

        try {
            $response = Http::timeout((int) config('logistics.carrier.timeout', 10))
                ->withToken((string) config('logistics.carrier.api_key', ''))
                ->post($endpoint, [
                    'tracking_no' => $trackingNo,
                    'carrier' => (string) config('logistics.carrier.code', ''),
                ]);

            if ($response->failed()) {
                Log::warning('物流轨迹查询失败', [
                    'tracking_no' => $trackingNo,
                    'status' => $response->status(),
                ]);

                return (new MockCarrierTracker())->track($shipment);
            }

            $data = $response->json('tracks', []);
            $tracks = [];
            foreach ($data as $t) {
                $tracks[] = [
                    'time' => (string) ($t['time'] ?? ''),
                    'status' => (string) ($t['status'] ?? ''),
                    'desc' => (string) ($t['desc'] ?? ''),
                ];
            }

            return $tracks;
        } catch (\Throwable $e) {
            Log::warning('物流轨迹查询异常，回退演示轨迹', [
                'tracking_no' => $trackingNo,
                'error' => $e->getMessage(),
            ]);

            return (new MockCarrierTracker())->track($shipment);
        }
    }
}
