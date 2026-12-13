<?php

namespace Tests\Feature;

use App\Models\Bom;
use App\Models\CostVariance;
use App\Models\Product;
use App\Models\PurchaseRequisition;
use App\Services\Finance\CostingService;
use App\Services\Inventory\MrpService;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 标准成本 + MRP 回归测试
 *
 * 覆盖：采购价格差异公式、用量差异公式、BOM 工单成本滚算、
 * MRP 净需求（毛需求 − 库存 − 安全库存）落请购。
 */
class CostingTest extends TestCase
{
    private CostingService $costing;
    private MrpService $mrp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->costing = app(CostingService::class);
        $this->mrp = app(MrpService::class);
        CostVariance::query()->delete();
        PurchaseRequisition::query()->delete();
        Bom::query()->delete();
        WarehouseStock::query()->delete();
        Product::query()->delete();
        Warehouse::query()->delete();
        \App\Models\User::where('email', 'mrp-test@mornrain.test')->delete();
        $this->warehouse = Warehouse::create(['code' => 'WH-TEST', 'name' => '测试仓']);
        $this->user = \App\Models\User::create([
            'name' => 'MRP测试员', 'email' => 'mrp-test@mornrain.test', 'password' => bcrypt('x'),
        ]);
    }

    public function test_purchase_price_variance_formula(): void
    {
        $product = Product::create([
            'sku' => 'P-COST-1', 'name' => '测试商品', 'cost_price' => 10,
            'standard_cost' => 12,
        ]);

        $variance = $this->costing->recordPurchaseVariance($product, 100, 13);
        // (13 − 12) × 100 = 100 不利差异
        $this->assertEquals(100.0, (float) $variance->variance_amount);
        $this->assertSame(CostVariance::TYPE_PRICE, $variance->variance_type);

        $favorable = $this->costing->recordPurchaseVariance($product, 50, 11);
        $this->assertEquals(-50.0, (float) $favorable->variance_amount, '低于标准价为有利差异（负）');
    }

    public function test_usage_variance_formula(): void
    {
        $variance = $this->costing->recordUsageVariance(
            Product::create(['sku' => 'U-1', 'name' => '用量件', 'standard_cost' => 5]),
            120, 100, 5,
        );
        // (120 − 100) × 5 = 100 不利
        $this->assertEquals(100.0, (float) $variance->variance_amount);
        $this->assertSame(CostVariance::TYPE_USAGE, $variance->variance_type);
    }

    public function test_work_order_cost_rollup_from_bom(): void
    {
        $material = Product::create(['sku' => 'M-1', 'name' => '原料', 'standard_cost' => 2]);
        $finished = Product::create(['sku' => 'F-1', 'name' => '成品', 'standard_cost' => 0]);
        $bom = Bom::create(['bom_no' => 'BOM202612120001', 'product_id' => $finished->id]);
        $bom->items()->create(['material_product_id' => $material->id, 'qty_per' => 3, 'scrap_rate' => 10]);

        $rollup = $this->costing->rollupWorkOrderCost($bom, 100);
        // 单耗 3 × (1+10%) × 2 = 6.6/件 × 100 = 660
        $this->assertEqualsWithDelta(6.6, (float) $rollup['standard_unit_cost'], 0.001);
        $this->assertEqualsWithDelta(660.0, (float) $rollup['total_cost'], 0.01);
    }

    public function test_mrp_net_requirement_generates_requisition(): void
    {
        $material = Product::create(['sku' => 'M-2', 'name' => 'MRP物料', 'cost_price' => 8, 'safety_stock' => 20]);
        WarehouseStock::create(['warehouse_id' => $this->warehouse->id, 'product_id' => $material->id, 'stock' => 30]);

        $result = $this->mrp->run([['product_id' => $material->id, 'qty' => 100]], $this->user->id);
        // 净需求 = 100 − 30 − 20 = 50
        $this->assertNotNull($result['requisition_id']);
        $req = PurchaseRequisition::find($result['requisition_id']);
        $this->assertCount(1, $req->items);
        $this->assertEquals(50, (int) $req->items[0]->quantity);
    }

    public function test_mrp_sufficient_stock_skips_requisition(): void
    {
        $material = Product::create(['sku' => 'M-3', 'name' => '充足物料', 'safety_stock' => 10]);
        WarehouseStock::create(['warehouse_id' => $this->warehouse->id, 'product_id' => $material->id, 'stock' => 500]);

        $result = $this->mrp->run([['product_id' => $material->id, 'qty' => 100]]);

        $this->assertNull($result['requisition_id'], '库存充足不应生成请购');
    }

    public function test_mrp_explodes_bom_recursively(): void
    {
        $raw = Product::create(['sku' => 'RAW', 'name' => '原料', 'safety_stock' => 0]);
        $semi = Product::create(['sku' => 'SEMI', 'name' => '半成品', 'safety_stock' => 0]);
        $bomSemi = Bom::create(['bom_no' => 'B1', 'product_id' => $semi->id]);
        $bomSemi->items()->create(['material_product_id' => $raw->id, 'qty_per' => 2, 'scrap_rate' => 0]);
        $finished = Product::create(['sku' => 'FIN', 'name' => '成品', 'safety_stock' => 0]);
        $bomFin = Bom::create(['bom_no' => 'B2', 'product_id' => $finished->id]);
        $bomFin->items()->create(['material_product_id' => $semi->id, 'qty_per' => 1, 'scrap_rate' => 0]);

        // 成品需求 10 → 半成品毛需求 10 → 原料毛需求 20
        $gross = $this->mrp->explode([[$finished->id, 10]]);

        $this->assertEquals(20.0, (float) $gross[$raw->id], 'BOM 递归展开：原料净毛需求 = 10 × 2');
        $this->assertArrayHasKey($semi->id, $gross);
    }
}
