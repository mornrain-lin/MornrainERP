<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\FinanceFlow;
use App\Models\Product;
use App\Models\QcInspection;
use App\Models\SaleOrder;
use App\Models\Supplier;
use App\Models\SupplierRfq;
use App\Services\Purchasing\RfqService;
use App\Services\Finance\AgingService;
use App\Services\Quality\QcService;
use App\Services\Sales\CreditService;
use App\Services\Sales\PriceListService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 大厂 ERP 缺口第一批回归：质检（IQC/OQC）、询价比价定标、客户信用、阶梯价
 */
class ClassicGapsPart1Test extends TestCase
{
    use RefreshDatabase;

    private QcService $qc;
    private RfqService $rfq;
    private CreditService $credit;
    private PriceListService $prices;

    protected function setUp(): void
    {
        parent::setUp();
        $this->qc = app(QcService::class);
        $this->rfq = app(RfqService::class);
        $this->credit = app(CreditService::class);
        $this->prices = app(PriceListService::class);
    }

    public function test_qc_judgement_quantities_must_sum_to_sample(): void
    {
        $product = Product::create(['sku' => 'QC-P1', 'name' => '质检商品', 'price' => 10]);
        $inspection = $this->qc->createInspection([
            'type' => QcInspection::TYPE_IQC, 'product_id' => $product->id, 'sample_qty' => 20,
        ]);

        $this->expectException(\RuntimeException::class);
        $this->qc->judge($inspection, ['pass_qty' => 15, 'fail_qty' => 6]);
    }

    public function test_qc_pass_auto_release_fail_blocks_release(): void
    {
        $product = Product::create(['sku' => 'QC-P2', 'name' => '质检商品2', 'price' => 10]);
        $inspection = $this->qc->createInspection([
            'type' => QcInspection::TYPE_IQC, 'product_id' => $product->id, 'sample_qty' => 10,
        ]);

        // 全部合格 → 默认放行
        $inspection = $this->qc->judge($inspection, ['pass_qty' => 10, 'fail_qty' => 0]);
        $this->assertSame(QcInspection::RESULT_PASS, $inspection->result);
        $this->assertSame(QcInspection::DISPOSITION_RELEASE, $inspection->disposition);

        // 不合格单禁止 release
        $fail = $this->qc->createInspection([
            'type' => QcInspection::TYPE_OQC, 'product_id' => $product->id, 'sample_qty' => 10,
        ]);
        $fail = $this->qc->judge($fail, ['pass_qty' => 4, 'fail_qty' => 6]);
        $this->assertSame(QcInspection::RESULT_FAIL, $fail->result);
        $this->expectException(\RuntimeException::class);
        $this->qc->setDisposition($fail, QcInspection::DISPOSITION_RELEASE);
    }

    public function test_qc_pass_rate(): void
    {
        $product = Product::create(['sku' => 'QC-P3', 'name' => '质检商品3', 'price' => 10]);
        for ($i = 0; $i < 3; $i++) {
            $inspection = $this->qc->createInspection([
                'type' => QcInspection::TYPE_IQC, 'product_id' => $product->id, 'sample_qty' => 5,
            ]);
            $this->qc->judge($inspection, ['pass_qty' => 5, 'fail_qty' => 0]);
        }
        $bad = $this->qc->createInspection([
            'type' => QcInspection::TYPE_IQC, 'product_id' => $product->id, 'sample_qty' => 5,
        ]);
        $this->qc->judge($bad, ['pass_qty' => 1, 'fail_qty' => 4]);

        $this->assertSame(75.0, QcInspection::passRate(), '3/4 一次合格');
    }

    public function test_rfq_compare_and_award(): void
    {
        $product = Product::create(['sku' => 'RFQ-P1', 'name' => '询价商品', 'price' => 100]);
        $a = Supplier::create(['name' => '供应商A']);
        $b = Supplier::create(['name' => '供应商B']);

        $rfqA = $this->rfq->createRfq(['supplier_id' => $a->id, 'title' => '三月采购', 'items' => [
            ['product_id' => $product->id, 'qty' => 100, 'quoted_price' => 90],
        ]]);
        $rfqB = $this->rfq->createRfq(['supplier_id' => $b->id, 'title' => '三月采购', 'items' => [
            ['product_id' => $product->id, 'qty' => 100, 'quoted_price' => 85],
        ]]);

        $rows = $this->rfq->compare([$rfqA->fresh(['items.product', 'supplier']), $rfqB->fresh(['items.product', 'supplier'])]);
        $this->assertCount(1, $rows);
        $this->assertSame(85.0, $rows[0]['best_price']);
        $this->assertSame($rfqB->id, $rows[0]['best_rfq_id'], 'B 报价更低为最优');

        $this->rfq->award($rfqB);
        $this->assertSame(SupplierRfq::STATUS_AWARDED, $rfqB->fresh()->status);
        $this->assertSame(SupplierRfq::STATUS_CANCELLED, $rfqA->fresh()->status, '同题其余自动取消');
    }

    public function test_award_rejects_awarded_rfq(): void
    {
        $supplier = Supplier::create(['name' => '独家']);
        $rfq = $this->rfq->createRfq(['supplier_id' => $supplier->id, 'title' => 'T', 'items' => []]);
        $this->rfq->award($rfq);
        $this->expectException(\RuntimeException::class);
        $this->rfq->award($rfq->fresh());
    }

    public function test_credit_check_blocks_over_limit(): void
    {
        $customer = Customer::create(['name' => '信用客户', 'credit_limit' => 1000]);
        $product = Product::create(['sku' => 'CR-P1', 'name' => '商品', 'price' => 10]);

        // 未收订单 600（total 1000 paid 400）
        SaleOrder::create([
            'so_no' => 'SO-CR-1', 'customer_id' => $customer->id,
            'total_amount' => 1000, 'paid_amount' => 400, 'status' => SaleOrder::STATUS_CONFIRMED,
        ]);
        $this->assertSame(600.0, $this->credit->usedCredit($customer), '已用 = 未收 600');

        // 新订单 500 → 600+500 > 1000 拒绝
        $reason = $this->credit->check($customer, 500);
        $this->assertNotNull($reason, '超额应拒绝');

        // 新订单 400 → 600+400 = 1000 通过
        $this->assertNull($this->credit->check($customer, 400));

        // 0 额度不限
        $unlimited = Customer::create(['name' => '无额度客户', 'credit_limit' => 0]);
        $this->assertNull($this->credit->check($unlimited, 999999));
    }

    public function test_aging_buckets_receivable_and_payable(): void
    {
        $account = \App\Models\FinanceAccount::create(['name' => '对账户', 'type' => 'bank', 'balance' => 0]);
        // 应收：10 天前收入 100（current）、40 天前收入 200（d31_60）
        FinanceFlow::create([
            'flow_no' => 'AF-1', 'direction' => FinanceFlow::DIRECTION_INCOME, 'category' => FinanceFlow::CAT_SALES,
            'amount' => 100, 'occurred_on' => now()->subDays(10)->toDateString(), 'account_id' => $account->id,
        ]);
        FinanceFlow::create([
            'flow_no' => 'AF-2', 'direction' => FinanceFlow::DIRECTION_INCOME, 'category' => FinanceFlow::CAT_SALES,
            'amount' => 200, 'occurred_on' => now()->subDays(40)->toDateString(), 'account_id' => $account->id,
        ]);
        // 应付：70 天前支出 300（d61_90）
        FinanceFlow::create([
            'flow_no' => 'AF-3', 'direction' => FinanceFlow::DIRECTION_EXPENSE, 'category' => FinanceFlow::CAT_PURCHASE,
            'amount' => 300, 'occurred_on' => now()->subDays(70)->toDateString(), 'account_id' => $account->id,
        ]);

        $aging = app(AgingService::class)->aging();
        $this->assertSame(100.0, $aging['receivable']['current'], '10 天前收入计入 0-30 桶');
        $this->assertSame(200.0, $aging['receivable']['d31_60'], '40 天前收入计入 31-60 桶');
        $this->assertSame(0.0, $aging['receivable']['d61_90']);
        $this->assertSame(300.0, $aging['payable']['d61_90'], '70 天前支出计入 61-90 应付桶');
        $this->assertSame(0.0, $aging['payable']['current']);
    }

    public function test_price_list_tier_resolution_and_window(): void
    {
        $customer = Customer::create(['name' => '阶梯客户']);
        $product = Product::create(['sku' => 'PL-P1', 'name' => '阶梯商品', 'price' => 100]);

        $this->prices->upsertTier($customer->id, $product->id, 0, 100);
        $this->prices->upsertTier($customer->id, $product->id, 100, 90);
        $this->prices->upsertTier($customer->id, $product->id, 500, 80);

        $this->assertSame(100.0, $this->prices->resolvePrice(50, $customer->id, $product->id), '50 命中基础档');
        $this->assertSame(90.0, $this->prices->resolvePrice(100, $customer->id, $product->id), '100 命中第二档');
        $this->assertSame(80.0, $this->prices->resolvePrice(999, $customer->id, $product->id), '999 命中最高档');

        // 过期阶梯失效
        $expired = \App\Models\CustomerPriceItem::create([
            'customer_id' => $customer->id, 'product_id' => $product->id,
            'min_qty' => 0, 'price' => 50,
            'valid_from' => now()->subDays(10), 'valid_to' => now()->subDay(),
        ]);
        $this->assertSame(100.0, $this->prices->resolvePrice(10, $customer->id, $product->id), '过期阶梯回退基础档');
        $expired->update(['is_active' => false]);
    }
}
