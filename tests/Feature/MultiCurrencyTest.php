<?php

namespace Tests\Feature;

use App\Models\FinanceAccount;
use App\Models\FinanceFlow;
use App\Models\FxRate;
use App\Services\Finance\MultiCurrencyService;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * 多币种回归测试：汇率查找链、折算、账户/流水报表
 */
class MultiCurrencyTest extends TestCase
{
    private MultiCurrencyService $fx;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fx = app(MultiCurrencyService::class);
        FxRate::query()->delete();
        FinanceFlow::query()->delete();
        FinanceAccount::query()->delete();
    }

    public function test_rate_lookup_chain_ledger_then_config(): void
    {
        $this->assertSame(1.0, $this->fx->rateFor('CNY'), '本位币恒为 1');

        // 台账无记录 → config/consolidation 兜底
        $configRate = $this->fx->rateFor('USD');
        $this->assertGreaterThan(0, $configRate, 'config 兜底汇率必须存在');

        // 台账登记后优先取台账
        $this->fx->storeRate('USD', Carbon::today()->toDateString(), 7.25);
        $this->assertEquals(7.25, $this->fx->rateFor('USD'), '台账汇率优先于 config');
    }

    public function test_convert_applies_rate(): void
    {
        $this->fx->storeRate('USD', Carbon::today()->toDateString(), 7.2);

        $this->assertEquals(72.0, $this->fx->convert(10, 'USD'), '10 USD = 72 CNY');
        $this->assertEquals(10.0, $this->fx->convert(10, 'CNY'), '本位币不折算');
    }

    public function test_account_report_groups_by_currency(): void
    {
        FinanceAccount::create(['name' => '美元户', 'type' => 'bank', 'currency' => 'USD', 'balance' => 100, 'fx_rate' => 7.2]);
        FinanceAccount::create(['name' => '人民币户', 'type' => 'cash', 'currency' => 'CNY', 'balance' => 500]);

        $report = $this->fx->accountReport();
        $this->assertEquals(100.0, $report['by_currency']['USD']);
        $this->assertEquals(500.0, $report['by_currency']['CNY']);
        $this->assertEqualsWithDelta(1220.0, $report['total_cny'], 0.01, '折算合计 = 720 + 500');
    }

    public function test_flow_report_converts_by_period(): void
    {
        $account = FinanceAccount::create(['name' => '折算户', 'type' => 'cash', 'currency' => 'CNY']);
        $period = Carbon::now()->format('Y-m');
        $this->fx->storeRate('USD', Carbon::now()->toDateString(), 7.0);
        FinanceFlow::create([
            'flow_no' => 'FX-FLOW-1', 'direction' => FinanceFlow::DIRECTION_INCOME,
            'category' => 'sales', 'amount' => 100, 'currency' => 'USD',
            'occurred_on' => Carbon::now()->toDateString(), 'account_id' => $account->id,
        ]);
        FinanceFlow::create([
            'flow_no' => 'FX-FLOW-2', 'direction' => FinanceFlow::DIRECTION_EXPENSE,
            'category' => 'buy', 'amount' => 200, 'currency' => 'CNY',
            'occurred_on' => Carbon::now()->toDateString(), 'account_id' => $account->id,
        ]);

        $report = $this->fx->flowReport($period);
        $this->assertEqualsWithDelta(700.0, $report['income_cny'], 0.01);
        $this->assertEquals(200.0, $report['expense_cny']);
        $this->assertCount(2, $report['by_currency'], 'USD 与 CNY 两行');
    }
}
