<?php

namespace App\Services\Integration;

use App\Models\Product;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * SAP S/4HANA OData v4 接入客户端
 *
 * 认证：Basic（sap_client / user / password）或 OAuth client credentials
 *   （sap_oauth_token_endpoint + sap_client_id + sap_client_secret）
 * 数据：拉取 /sap/opu/odata4/A_SRV/SA_PRODUCT 商品主数据；
 *      推送 Business Partner / 采购订单走 /sap/opu/odata4/API_BUSINESS_PARTNER 等。
 *
 * 全部走 config/integration.php 的 sap.* 段；未配置时 isConfigured()=false，
 * 调用方必须 fail-closed（跳过同步并告警），不得伪造成功。
 */
class SapOdataClient implements IntegrationInterface
{
    public function name(): string
    {
        return 'SAP S/4HANA';
    }

    public function isConfigured(): bool
    {
        return filled((string) config('integration.sap.base_url', ''))
            && filled((string) config('integration.sap.user', ''))
            && filled((string) config('integration.sap.password', ''));
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('integration.sap.base_url', ''), '/');
    }

    private function authHeaders(): array
    {
        // OAuth 优先，其次 Basic
        if (filled((string) config('integration.sap.oauth_token_endpoint', ''))) {
            $token = $this->fetchOAuthToken();

            return ['Authorization' => 'Bearer '.$token];
        }

        $user = rawurlencode((string) config('integration.sap.user'));
        $pass = rawurlencode((string) config('integration.sap.password'));

        return ['Authorization' => 'Basic '.base64_encode("{$user}:{$pass}")];
    }

    private function fetchOAuthToken(): string
    {
        $response = Http::asForm()->timeout(15)->post(
            (string) config('integration.sap.oauth_token_endpoint'),
            [
                'grant_type' => 'client_credentials',
                'client_id' => (string) config('integration.sap.client_id', ''),
                'client_secret' => (string) config('integration.sap.client_secret', ''),
                'sap_client' => (string) config('integration.sap.sap_client', '000'),
            ],
        );

        if ($response->failed()) {
            Log::error('SAP OAuth 令牌获取失败', ['status' => $response->status()]);

            throw new \RuntimeException('SAP OAuth 令牌获取失败');
        }

        return (string) $response->json('access_token', '');
    }

    public function pullProducts(int $limit = 100): array
    {
        if (! $this->isConfigured()) {
            return [];
        }

        $response = Http::withHeaders($this->authHeaders())
            ->timeout(30)
            ->get("{$this->baseUrl()}/sap/opu/odata4/API_PRODUCT_MASTER/SRV/ProductSet", [
                '$top' => min(max($limit, 1), 500),
                '$select' => 'Product,ProductDescription,BaseUnitOfMeasure,ProductCategory',
            ]);

        if ($response->failed()) {
            Log::error('SAP 商品主数据拉取失败', ['status' => $response->status()]);

            return [];
        }

        $items = [];
        foreach ($response->json('value', []) as $row) {
            $items[] = [
                'sku' => (string) ($row['Product'] ?? ''),
                'name' => (string) ($row['ProductDescription'] ?? ''),
                'category' => (string) ($row['ProductCategory'] ?? ''),
            ];
        }

        return $items;
    }

    public function pushDocument(string $type, array $payload): array
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('SAP 未配置，拒绝推送');
        }

        // OData v4 POST：创建实体；返回实体 key 与 ETag
        $entitySet = match ($type) {
            'purchase_order' => 'A_PurchaseOrder/ PurchaseOrderSet',
            'sales_order' => 'A_SalesOrder/SalesOrderSet',
            default => throw new \InvalidArgumentException("SAP 暂不支持的单据类型：{$type}"),
        };

        $response = Http::withHeaders($this->authHeaders())
            ->timeout(30)
            ->post("{$this->baseUrl()}/sap/opu/odata4/{$entitySet}", $payload);

        if ($response->failed()) {
            Log::error('SAP 单据推送失败', ['type' => $type, 'status' => $response->status()]);

            return ['success' => false, 'error' => (string) $response->body()];
        }

        return ['success' => true, 'etag' => $response->header('ETag', '')];
    }
}
