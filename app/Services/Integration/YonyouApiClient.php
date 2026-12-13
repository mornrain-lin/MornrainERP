<?php

namespace App\Services\Integration;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * 用友 YonBIP / YonSuite 接入客户端
 *
 * 认证：access_token（/iuap-yoncloud/sso/oauth2/token，client_credentials）
 * 用途：物料档案（bd_material）同步、单据（采购 / 销售订单）推送。
 */
class YonyouApiClient implements IntegrationInterface
{
    public function name(): string
    {
        return '用友 YonBIP';
    }

    public function isConfigured(): bool
    {
        return filled((string) config('integration.yonyou.base_url', ''))
            && filled((string) config('integration.yonyou.app_key', ''))
            && filled((string) config('integration.yonyou.app_secret', ''));
    }

    private function accessToken(): string
    {
        $cacheKey = 'yonyou.token';

        return cache()->remember($cacheKey, 3500, function () {
            $response = Http::asForm()->timeout(15)->post(
                rtrim((string) config('integration.yonyou.base_url'), '/').'/iuap-yoncloud/sso/oauth2/token',
                [
                    'grant_type' => 'client_credentials',
                    'client_id' => (string) config('integration.yonyou.app_key'),
                    'client_secret' => (string) config('integration.yonyou.app_secret'),
                    'scope' => 'open',
                ],
            );

            if ($response->failed()) {
                Log::error('用友令牌获取失败', ['status' => $response->status()]);

                throw new \RuntimeException('用友令牌获取失败');
            }

            return (string) $response->json('access_token', '');
        });
    }

    public function pullProducts(int $limit = 100): array
    {
        if (! $this->isConfigured()) {
            return [];
        }

        $response = Http::withToken($this->accessToken())
            ->timeout(30)
            ->post(rtrim((string) config('integration.yonyou.base_url'), '/').'/iuap/api/rest/bd_material', [
                'page_size' => min(max($limit, 1), 500),
                'page_no' => 1,
            ]);

        if ($response->failed()) {
            Log::error('用友物料拉取失败', ['status' => $response->status()]);

            return [];
        }

        $rows = $response->json('data.items', []) ?? $response->json('rows', []);

        return collect($rows)->map(fn ($r) => [
            'sku' => (string) ($r['material_code'] ?? $r['number'] ?? ''),
            'name' => (string) ($r['material_name'] ?? $r['name'] ?? ''),
            'category' => (string) ($r['category'] ?? ''),
        ])->values()->all();
    }

    public function pushDocument(string $type, array $payload): array
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('用友侧未配置，拒绝推送');
        }

        $billType = match ($type) {
            'purchase_order' => 'pur_purchaseorder',
            'sales_order' => 'sal_salesorder',
            default => throw new \InvalidArgumentException("用友暂不支持的单据类型：{$type}"),
        };

        $response = Http::withToken($this->accessToken())
            ->timeout(30)
            ->post(rtrim((string) config('integration.yonyou.base_url'), '/').'/iuap/api/rest/'.$billType, $payload);

        if ($response->failed()) {
            Log::error('用友单据推送失败', ['type' => $type, 'status' => $response->status()]);

            return ['success' => false, 'error' => (string) $response->body()];
        }

        $code = $response->json('code') ?? $response->json('status') ?? 200;

        return ($code === 200 || $code === 0)
            ? ['success' => true, 'data' => $response->json('data') ?? null]
            : ['success' => false, 'error' => $response->json('message', '未知错误')];
    }
}
