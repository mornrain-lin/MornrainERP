<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Platform;
use App\Models\Shop;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * REST API（Bearer 令牌）回归测试
 *
 * 覆盖：缺令牌 401 / 无效令牌 401 / 有效令牌可读商品与订单 /
 * 令牌停用后失效；物流轨迹端点回写 events。
 */
class ApiTokenTest extends TestCase
{
    private function adminWithToken(): User
    {
        $admin = User::where('email', 'admin-api-test@mornrain.local')->first()
            ?? User::create([
                'name' => 'API 测试管理员',
                'email' => 'admin-api-test@mornrain.local',
                'password' => User::hashPassword('admin1234'),
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
            ]);

        // 存量账号可能处于停用态，API 测试前强制启用
        if (! $admin->is_active) {
            $admin->is_active = true;
            $admin->save();
        }

        return $admin;
    }

    private function token(): string
    {
        return 'api-test-token-'.Str::random(16);
    }

    public function test_missing_token_returns_401(): void
    {
        $this->getJson('/api/products')->assertStatus(401);
    }

    public function test_invalid_token_returns_401(): void
    {
        $this->withHeader('Authorization', 'Bearer not-a-real-token')
            ->getJson('/api/products')
            ->assertStatus(401);
    }

    public function test_valid_token_lists_products_and_orders(): void
    {
        $admin = $this->adminWithToken();
        $admin->api_token = $this->token();
        $admin->save();

        $products = $this->authAs($admin)->getJson('/api/products')->assertOk()
            ->json('data');
        $this->assertIsArray($products);

        $orders = $this->authAs($admin)->getJson('/api/orders')->assertOk()
            ->json('data');
        $this->assertIsArray($orders);
    }

    public function test_deactivated_token_is_rejected(): void
    {
        $admin = $this->adminWithToken();
        $admin->api_token = $this->token();
        $admin->save();
        $admin->update(['is_active' => false]);

        $this->authAs($admin)->getJson('/api/products')->assertStatus(401);
    }

    public function test_shipment_tracking_endpoint_refreshes_events(): void
    {
        $platform = Platform::first() ?? Platform::create(['code' => 'TST', 'name' => '测试平台']);
        $shop = Shop::first() ?? Shop::create(['platform_id' => $platform->id, 'name' => '测试店铺']);
        $order = Order::create([
            'order_no' => 'API-TRK-'.now()->format('His'),
            'shop_id' => $shop->id,
            'platform_id' => $platform->id,
            'status' => 'paid',
        ]);
        $shipment = Shipment::create([
            'order_id' => $order->id,
            'carrier' => 'mock',
            'tracking_no' => 'API-TRK-001',
            'status' => 'in_transit',
            'shipped_at' => now(),
        ]);

        $admin = $this->adminWithToken();
        $admin->api_token = $this->token();
        $admin->save();

        $payload = $this->authAs($admin)
            ->getJson("/api/shipments/{$shipment->id}/tracking")
            ->assertOk()
            ->json('data');

        $this->assertNotEmpty($payload['events']);
        $this->assertContains($payload['events.0.status'] ?? $payload['events'][0]['status'] ?? '', ['已揽收', '运输中', '到达目的国', '派送中', '已签收']);
    }

    private function authAs(User $user)
    {
        return $this->withHeader('Authorization', 'Bearer '.$user->api_token);
    }}
