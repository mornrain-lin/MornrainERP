<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * 外部系统接入回归测试
 *
 * 覆盖：
 *  - 未配置厂商时 status 全部 configured=false（fail-closed）
 *  - sync/push 在无厂商配置时返回 422，不伪造成功
 *  - 入站 Webhook：缺密钥头 401 / 错签名 401 / 时间戳超窗 401 / 正确签名 200
 */
class IntegrationTest extends TestCase
{
    private function admin(): User
    {
        return User::where('email', 'admin-api-test@mornrain.local')->first()
            ?? User::create([
                'name' => '接入测试管理员',
                'email' => 'admin-api-test@mornrain.local',
                'password' => User::hashPassword('admin1234'),
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
            ]);
    }

    private function tokenHeader(User $user): array
    {
        $user->api_token = 'integration-test-token';
        $user->save();

        return ['Authorization' => 'Bearer '.$user->api_token];
    }

    public function test_status_reports_all_vendors_unconfigured(): void
    {
        $this->withoutExceptionHandling();
        config(['integration.sap.base_url' => '', 'integration.sap.user' => '']);
        config(['integration.microsoft.tenant_id' => '', 'integration.microsoft.client_id' => '', 'integration.microsoft.client_secret' => '']);
        config(['integration.kingdee.app_id' => '', 'integration.kingdee.app_secret' => '', 'integration.kingdee.base_url' => '']);
        config(['integration.yonyou.base_url' => '', 'integration.yonyou.app_key' => '', 'integration.yonyou.app_secret' => '']);

        $admin = $this->admin();
        $resp = $this->withHeaders($this->tokenHeader($admin))
            ->getJson('/api/integration/status')
            ->assertOk();

        foreach ($resp->json('data') as $vendor) {
            $this->assertFalse($vendor['configured'], '未配置的厂商必须 fail-closed 报告 false');
        }
    }

    public function test_sync_without_vendor_returns_422(): void
    {
        $admin = $this->admin();
        $this->withHeaders($this->tokenHeader($admin))
            ->postJson('/api/integration/sync/products')
            ->assertStatus(422);
    }

    public function test_push_without_vendor_returns_422(): void
    {
        $admin = $this->admin();
        $this->withHeaders($this->tokenHeader($admin))
            ->postJson('/api/integration/push', ['type' => 'sales_order', 'payload' => []])
            ->assertStatus(422);
    }

    public function test_inbound_webhook_rejects_bad_signature(): void
    {
        $payload = ['order_no' => 'WH-001'];
        $timestamp = (string) time();

        $this->postJson('/api/webhooks/order.shipped', $payload, [
            'X-Mornrain-Timestamp' => $timestamp,
            'X-Mornrain-Signature' => hash_hmac('sha256', 'wrong', 'test-secret'),
        ])->assertStatus(401);
    }

    public function test_inbound_webhook_accepts_valid_signature(): void
    {
        $secret = 'test-webhook-secret';
        $payload = ['order_no' => 'WH-002'];
        $timestamp = (string) time();
        $signature = hash_hmac('sha256', $timestamp.'.'.json_encode($payload), $secret);

        $resp = $this->postJson('/api/webhooks/order.shipped', $payload, [
            'X-Mornrain-Timestamp' => $timestamp,
            'X-Mornrain-Signature' => $signature,
            'X-Mornrain-Webhook-Secret' => $secret,
            'X-Mornrain-Event' => 'order.shipped',
        ]);

        $resp->assertOk();
        $this->assertSame('order.shipped', $resp->json('event'));
    }

    public function test_inbound_webhook_rejects_stale_timestamp(): void
    {
        $secret = 'test-webhook-secret';
        $payload = ['order_no' => 'WH-003'];
        $timestamp = (string) (time() - 600); // 10 分钟前，超出 5 分钟窗口
        $signature = hash_hmac('sha256', $timestamp.'.'.json_encode($payload), $secret);

        $this->postJson('/api/webhooks/order.shipped', $payload, [
            'X-Mornrain-Timestamp' => $timestamp,
            'X-Mornrain-Signature' => $signature,
            'X-Mornrain-Webhook-Secret' => $secret,
        ])->assertStatus(401);
    }
}
