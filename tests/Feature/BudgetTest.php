<?php

namespace Tests\Feature;

use App\Models\AdmAsset;
use App\Models\AssetDepreciation;
use App\Models\Budget;
use App\Services\Adm\BudgetService;
use Tests\TestCase;

/**
 * 预算与固资折旧回归测试
 *
 * 覆盖：预算编制与执行回写、超支判定、直线法折旧公式、重复计提拒绝。
 */
class BudgetTest extends TestCase
{
    private BudgetService $budgets;

    protected function setUp(): void
    {
        parent::setUp();
        $this->budgets = app(BudgetService::class);
        Budget::query()->delete();
        AssetDepreciation::query()->delete();
        AdmAsset::query()->delete();
    }

    public function test_budget_comparison_flags_overdraft(): void
    {
        $this->budgets->createBudget([
            'period' => '2026-12', 'department' => '采购部', 'budget_amount' => 10000,
        ]);
        $budget = Budget::where('department', '采购部')->first();
        $this->budgets->postActual($budget, 12000);

        $comparison = $this->budgets->comparison('2026-12');
        $this->assertTrue($comparison['overdraft'], '执行超预算必须标记超支');
        $this->assertEquals(12000.0, $comparison['total_actual']);
        $this->assertEquals(10000.0, $comparison['total_budget']);
    }

    public function test_depreciation_straight_line_formula(): void
    {
        // 原值 12000，残值率 5%（600），寿命 36 个月 → 月折旧 (12000−600)/36 = 316.67
        $asset = AdmAsset::create([
            'asset_no' => 'AST-DEPR-1', 'name' => '折旧测试设备',
            'original_value' => 12000, 'residual_rate' => 5, 'useful_life_months' => 36,
        ]);

        $dep = $this->budgets->depreciate($asset, '2026-12');
        $this->assertEqualsWithDelta(316.67, (float) $dep->monthly_amount, 0.01);
        $this->assertEqualsWithDelta(316.67, (float) $dep->accumulated, 0.01);
        $this->assertEqualsWithDelta(11683.33, (float) $dep->net_value, 0.01);

        // 次月累计叠加（月折旧按两位小数存储：316.67 × 2）
        $dep2 = $this->budgets->depreciate($asset, '2027-01');
        $this->assertEqualsWithDelta(633.34, (float) $dep2->accumulated, 0.01);
        $this->assertEqualsWithDelta(11366.66, (float) $dep2->net_value, 0.01);
    }

    public function test_double_depreciation_is_rejected(): void
    {
        $asset = AdmAsset::create([
            'asset_no' => 'AST-DEPR-2', 'name' => '重复计提设备',
            'original_value' => 3600, 'useful_life_months' => 12,
        ]);
        $this->budgets->depreciate($asset, '2026-12');

        $this->expectException(\RuntimeException::class);
        $this->budgets->depreciate($asset, '2026-12');
    }

    public function test_depreciation_rejects_zero_life(): void
    {
        $asset = AdmAsset::create([
            'asset_no' => 'AST-DEPR-3', 'name' => '零寿命设备',
            'original_value' => 1000, 'useful_life_months' => 0,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->budgets->depreciate($asset, '2026-12');
    }
}
