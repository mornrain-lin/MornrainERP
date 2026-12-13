<?php

namespace App\Services\Integration;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * 金蝶云星空（Kingdee Galaxy）接入客户端
 *
 * 认证：app_id + app_secret 签名（timestamp + digest），
 *       数据接口 /Kingdee.BOS.WebApi.ServicesStub.DynamicFormService.Save.common.kdsvc
 * 用途：商品档案同步（FT_Supplier / BD_Material）、单据保存。
 */
class KingdeeApiClient implements IntegrationInterface
{
    public function name(): string
    {
        return '金蝶云星空';
    }

    public function isConfigured(): bool
    {
        return filled((string) config('integration.kingdee.app_id', ''))
            && filled((string) config('integration.kingdee.app_secret', ''))
            && filled((string) config('integration.kingdee.base_url', ''));
    }

    private function appId(): string
    {
        return (string) config('integration.kingdee.app_id');
    }

    private function sign(array $payload): string
    {
        $payload['appid'] = $this->appId();
        $payload['accesstoken'] = (string) config('integration.kingdee.access_token', '');
        $payload['timestamp'] = (string) time();

        return hash_hmac('sha256', http_build_query($payload), (string) config('integration.kingdee.app_secret'));
    }

    private function post(string $method, array $form): array
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('金蝶侧未配置，拒绝请求');
        }

        $form['_sig'] = $this->sign($form);

        $response = Http::asForm()->timeout(30)->post(
            rtrim((string) config('integration.kingdee.base_url'), '/').'/Kingdee.BOS.WebApi.ServicesStub.DynamicFormService.'.$method.'.common.kdsvc',
            $form,
        );

        if ($response->failed()) {
            Log::error('金蝶接口调用失败', ['method' => $method, 'status' => $response->status()]);

            return ['success' => false, 'error' => (string) $response->body()];
        }

        $data = $response->json();
        $ok = ($data['IsSuccess'] ?? false) === true || ($data['code'] ?? null) === 200;

        return $ok ? ['success' => true, 'data' => $data['Data'] ?? null] : ['success' => false, 'error' => $data['Message'] ?? '未知错误'];
    }

    public function pullProducts(int $limit = 100): array
    {
        if (! $this->isConfigured()) {
            return [];
        }

        $result = $this->post('ExecuteBillQuery', [
            'formid' => 'BD_MATERIAL',
            'data' => json_encode([
                'FilterString' => '',
                'FieldKeys' => 'Number,Name,Category',
                'Limit' => min(max($limit, 1), 500),
                'StartRow' => 0,
            ]),
        ]);

        if (($result['success'] ?? false) !== true) {
            return [];
        }

        $rows = $result['data']['Result'] ?? [];

        return collect($rows)->map(fn ($r) => [
            'sku' => (string) ($r['Number'] ?? ''),
            'name' => (string) ($r['Name'] ?? ''),
            'category' => (string) ($r['Category'] ?? ''),
        ])->values()->all();
    }

    public function pushDocument(string $type, array $payload): array
    {
        $formId = match ($type) {
            'purchase_order' => 'PUR_PurchaseOrder',
            'sales_order' => 'SAL_SaleOrder',
            default => throw new \InvalidArgumentException("金蝶暂不支持的单据类型：{$type}"),
        };

        return $this->post('Save', ['formid' => $formId, 'data' => json_encode($payload)]);
    }
}
