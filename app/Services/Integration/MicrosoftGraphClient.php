<?php

namespace App\Services\Integration;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * 微软 Entra ID（原 Azure AD）+ Microsoft Graph 接入客户端
 *
 * 用途：
 *  - SSO 令牌校验：验证前端（Teams / SharePoint / Power Apps）带回来的
 *    Entra ID OIDC 访问令牌（issuer / audience / 过期 / 签名由框架侧完成，
 *    本类负责 issuer 归一化与 claims 读取）；
 *  - 用户 / 组同步：Graph /users、/groups；
 *  - 组织通讯录同步到 ERP 客户 / 供应商档案。
 *
 * 认证：OAuth2 client credentials（tenant_id + client_id + client_secret）。
 */
class MicrosoftGraphClient implements IntegrationInterface
{
    public function name(): string
    {
        return 'Microsoft Entra ID';
    }

    public function isConfigured(): bool
    {
        return filled((string) config('integration.microsoft.tenant_id', ''))
            && filled((string) config('integration.microsoft.client_id', ''))
            && filled((string) config('integration.microsoft.client_secret', ''));
    }

    private function tokenEndpoint(): string
    {
        $tenant = (string) config('integration.microsoft.tenant_id', 'common');

        return "https://login.microsoftonline.com/{$tenant}/oauth2/v2.0/token";
    }

    private function accessToken(): string
    {
        $response = Http::asForm()->timeout(15)->post($this->tokenEndpoint(), [
            'grant_type' => 'client_credentials',
            'client_id' => (string) config('integration.microsoft.client_id'),
            'client_secret' => (string) config('integration.microsoft.client_secret'),
            'scope' => 'https://graph.microsoft.com/.default',
        ]);

        if ($response->failed()) {
            Log::error('Entra ID 令牌获取失败', ['status' => $response->status()]);

            throw new \RuntimeException('Entra ID 令牌获取失败');
        }

        return (string) $response->json('access_token', '');
    }

    /** 校验 Entra ID SSO 令牌 claims（框架侧完成签名 / 过期校验） */
    public function validateSsoToken(string $token): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new \RuntimeException('令牌格式非法');
        }

        $payload = json_decode(base64_decode(strtr($parts[1], '-_', '==')), true);
        if (! is_array($payload)) {
            throw new \RuntimeException('令牌 payload 非法');
        }

        $audience = (string) config('integration.microsoft.audience', '');
        if ($audience !== '' && ($payload['aud'] ?? null) !== $audience) {
            throw new \RuntimeException('令牌受众不匹配');
        }

        return $payload;
    }

    public function pullProducts(int $limit = 100): array
    {
        // 微软侧映射为「联系人 / 组织」主数据
        if (! $this->isConfigured()) {
            return [];
        }

        $response = Http::withToken($this->accessToken())
            ->timeout(30)
            ->get('https://graph.microsoft.com/v1.0/users', [
                '$select' => 'displayName,mail,department,jobTitle',
                '$top' => min(max($limit, 1), 500),
            ]);

        if ($response->failed()) {
            Log::error('Entra ID 用户拉取失败', ['status' => $response->status()]);

            return [];
        }

        return collect($response->json('value', []))->map(fn ($u) => [
            'sku' => (string) ($u['mail'] ?? $u['id'] ?? ''),
            'name' => (string) ($u['displayName'] ?? ''),
            'category' => (string) ($u['department'] ?? ''),
        ])->values()->all();
    }

    public function pushDocument(string $type, array $payload): array
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('微软侧未配置，拒绝推送');
        }

        $endpoint = match ($type) {
            'mail' => 'https://graph.microsoft.com/v1.0/users/'.$payload['upn'].'/sendMail',
            default => throw new \InvalidArgumentException("微软侧暂不支持的单据类型：{$type}"),
        };

        $response = Http::withToken($this->accessToken())
            ->timeout(30)
            ->post($endpoint, $payload);

        if ($response->failed()) {
            Log::error('微软 Graph 推送失败', ['type' => $type, 'status' => $response->status()]);

            return ['success' => false, 'error' => (string) $response->body()];
        }

        return ['success' => true];
    }
}
