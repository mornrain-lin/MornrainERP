<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Role;
use App\Models\StockMovement;
use App\Models\User;
use Tests\TestCase;

/**
 * 移动端扫码 API 回归测试：SKU 解析、扫码出入库、库存不足拒绝
 */
class ScanApiTest extends TestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        // 引用表清理（容错：历史遗留数据外键阻止时跳过，不影响本测试）
        foreach (['stock_movements', 'warehouse_stocks', 'bom_items', 'boms', 'cost_variances',
                  'order_items', 'purchase_order_items', 'sale_order_items', 'retail_sale_items'] as $table) {
            try {
                \Illuminate\Support\Facades\DB::table($table)->delete();
            } catch (\Throwable $e) {
                // 跳过被引用阻塞的表
            }
        }
        try {
            Product::query()->delete();
        } catch (\Throwable $e) {
            // 历史数据阻塞时跳过，测试用独立 SKU 避免冲突
        }
        \App\Models\User::where('email', 'scan-admin@mornrain.test')->delete();
        $this->admin = User::create([
            'name' => '扫码管理员', 'email' => 'scan-admin@mornrain.test',
            'password' => bcrypt('x'), 'is_active' => true,
        ]);
        $role = Role::where('name', 'admin')->first()
            ?? Role::create(['name' => 'admin', 'label' => '管理员', 'is_super' => true]);
        $this->admin->roles()->attach($role->id);
        $this->admin->api_token = 'scan-test-token-'.uniqid();
        $this->admin->save();
    }

    private function authAs(): static
    {
        return $this->withHeader('Authorization', 'Bearer '.$this->admin->api_token);
    }

    public function test_lookup_resolves_sku_to_product(): void
    {
        Product::create(['sku' => 'SCAN-L', 'name' => '扫码商品', 'stock' => 7]);

        $res = $this->authAs()->getJson('/api/scan/lookup/SCAN-L');
        $res->assertOk();
        $res->assertJsonPath('product.sku', 'SCAN-L');
        $res->assertJsonPath('product.stock', 7);
    }

    public function test_scan_increases_stock(): void
    {
        Product::create(['sku' => 'SCAN-IN', 'name' => '入库商品', 'stock' => 10]);

        $res = $this->authAs()->postJson('/api/scan/stock', ['sku' => 'SCAN-IN', 'quantity' => 5, 'direction' => 'in']);

        $res->assertOk();
        $res->assertJsonPath('balance_after', 15);
        $this->assertEquals(15, (int) Product::where('sku', 'SCAN-IN')->value('stock'));
        $this->assertEquals(1, StockMovement::where('type', 'scan_in')->count());
    }

    public function test_scan_out_rejected_when_insufficient(): void
    {
        Product::create(['sku' => 'SCAN-OUT', 'name' => '缺货商品', 'stock' => 2]);

        $res = $this->authAs()->postJson('/api/scan/stock', ['sku' => 'SCAN-OUT', 'quantity' => 5, 'direction' => 'out']);

        $res->assertStatus(422);
        $res->assertJsonPath('message', '库存不足：当前 2，请求出库 5');
        $this->assertEquals(2, (int) Product::where('sku', 'SCAN-OUT')->value('stock'), '拒绝后库存不得变动');
    }

    public function test_unknown_sku_returns_404(): void
    {
        $res = $this->authAs()->getJson('/api/scan/lookup/NOPE');

        $res->assertStatus(404);
    }
}
