<?php

namespace Tests\Feature;

use App\Models\BatchLot;
use App\Models\Customer;
use App\Models\MesWorkOrder;
use App\Models\PaymentSchedule;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Models\User;
use App\Services\Finance\PaymentPlanService;
use App\Services\Inventory\BatchService;
use App\Services\Mes\SchedulingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * 大厂 ERP 缺口第二批回归：付款计划 / 现金流预测、批次追溯 FEFO、轻量 APS 排产
 */
class ClassicGapsPart2Test extends TestCase
{
    use RefreshDatabase;

    private PaymentPlanService $plans;
    private BatchService $batches;
    private SchedulingService $scheduling;

    protected function setUp(): void
    {
        parent::setUp();
        $this->plans = app(PaymentPlanService::class);
        $this->batches = app(BatchService::class);
        $this->scheduling = app(SchedulingService::class);
    }

    // ---------- 付款计划 ----------

    public function test_forecast_aggregates_inflow_outflow_by_due_date(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-01'));
        $supplier = Supplier::create(['name' => '供应商甲']);
        $customer = Customer::create(['name' => '客户乙', 'is_active' => true]);

        $this->plans->createSchedule([
            'counterparty_type' => 'supplier', 'counterparty_id' => $supplier->id,
            'direction' => 'pay', 'amount' => 500, 'due_date' => '2026-06-05',
        ]);
        $this->plans->createSchedule([
            'counterparty_type' => 'customer', 'customer_id' => $customer->id,
            'direction' => 'collect', 'amount' => 800, 'due_date' => '2026-06-05',
        ]);
        // 超窗口的不计入
        $this->plans->createSchedule([
            'counterparty_type' => 'supplier', 'counterparty_id' => $supplier->id,
            'direction' => 'pay', 'amount' => 999, 'due_date' => '2026-07-15',
        ]);

        $forecast = $this->plans->forecast(30);

        $this->assertSame(800.0, $forecast['inflow']);
        $this->assertSame(500.0, $forecast['outflow']);
        $this->assertSame(300.0, $forecast['net']);
        $this->assertArrayHasKey('2026-06-05', $forecast['by_day']);
        $this->assertSame(800.0, $forecast['by_day']['2026-06-05']['inflow']);
        $this->assertSame(500.0, $forecast['by_day']['2026-06-05']['outflow']);
    }

    public function test_settle_and_cancel_flow(): void
    {
        $schedule = $this->plans->createSchedule([
            'counterparty_type' => 'supplier', 'counterparty_id' => Supplier::create(['name' => 'S'])->id,
            'direction' => 'pay', 'amount' => 100, 'due_date' => '2026-06-10',
        ]);

        $this->plans->settle($schedule->fresh());
        $this->assertSame(PaymentSchedule::STATUS_PAID, $schedule->fresh()->status);
        $this->assertNotNull($schedule->fresh()->settled_at);

        // 已结清不可取消
        $this->expectException(\RuntimeException::class);
        $this->plans->cancel($schedule->fresh());
    }

    public function test_overdue_list_flags_past_due_planned(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-10'));
        $supplier = Supplier::create(['name' => 'S']);
        $this->plans->createSchedule([
            'counterparty_type' => 'supplier', 'counterparty_id' => $supplier->id,
            'direction' => 'pay', 'amount' => 100, 'due_date' => '2026-06-01',
        ]);
        $this->plans->createSchedule([
            'counterparty_type' => 'supplier', 'counterparty_id' => $supplier->id,
            'direction' => 'pay', 'amount' => 100, 'due_date' => '2026-06-20',
        ]);

        $overdue = $this->plans->overdue();

        $this->assertCount(1, $overdue);
        $this->assertSame('2026-06-01', $overdue->first()->due_date->format('Y-m-d'));
    }

    // ---------- 批次追溯 / FEFO ----------

    public function test_fefo_issue_picks_nearest_expiry_first(): void
    {
        $product = Product::create(['sku' => 'B-FEFO', 'name' => '物料', 'price' => 10]);
        $warehouse = Warehouse::create(['name' => '主仓']);
        $this->batches->receive([
            'batch_no' => 'LOT-FAR', 'product_id' => $product->id, 'warehouse_id' => $warehouse->id,
            'received_qty' => 10, 'production_date' => '2026-01-01', 'expiry_date' => '2027-12-31',
        ]);
        $this->batches->receive([
            'batch_no' => 'LOT-NEAR', 'product_id' => $product->id, 'warehouse_id' => $warehouse->id,
            'received_qty' => 10, 'production_date' => '2026-01-01', 'expiry_date' => '2026-06-30',
        ]);

        $consumed = $this->batches->issue($product->id, 6, null, $warehouse->id);

        $this->assertCount(1, $consumed);
        $this->assertSame('LOT-NEAR', $consumed[0]->batch_no);
        $this->assertSame(4, $consumed[0]->remaining_qty);
        $this->assertSame(14, WarehouseStock::where('warehouse_id', $warehouse->id)->where('product_id', $product->id)->value('stock'));
        // 远的批次不动
        $this->assertSame(10, BatchLot::where('batch_no', 'LOT-FAR')->value('remaining_qty'));
    }

    public function test_fefo_issue_insufficient_throws_and_rolls_back(): void
    {
        $product = Product::create(['sku' => 'B-SHORT', 'name' => '物料2', 'price' => 10]);
        $this->batches->receive([
            'batch_no' => 'LOT-1', 'product_id' => $product->id, 'received_qty' => 3,
        ]);

        $this->expectException(\RuntimeException::class);
        $this->batches->issue($product->id, 5, null, null);

        // 事务回滚：批次剩余量未被扣
        $this->assertSame(3, BatchLot::where('batch_no', 'LOT-1')->value('remaining_qty'));
    }

    public function test_expire_scan_and_trace_chain(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-01'));
        $product = Product::create(['sku' => 'B-TRACE', 'name' => '物料3', 'price' => 10]);
        $supplier = Supplier::create(['name' => '供应商']);
        $lot = $this->batches->receive([
            'batch_no' => 'LOT-EXP', 'product_id' => $product->id, 'supplier_id' => $supplier->id,
            'received_qty' => 20, 'expiry_date' => '2026-05-01',
        ]);

        $affected = $this->batches->expireScan();
        $this->assertSame(1, $affected);
        $this->assertSame(BatchLot::STATUS_EXPIRED, $lot->fresh()->status);

        $trace = $this->batches->trace($lot->fresh());
        $this->assertSame('LOT-EXP', $trace['batch']->batch_no);
        $this->assertNotNull($trace['batch']->supplier);
        $this->assertCount(1, $trace['in']);
        $this->assertCount(0, $trace['out']);
    }

    // ---------- 轻量 APS 排产 ----------

    public function test_plan_sequences_urgent_first_then_due_date_within_workshop(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-01'));
        $user = User::where('role', User::ROLE_ADMIN)->first() ?? User::create(['name'=>'排产测试管理员','email'=>'aps@mornrain.local','password'=>User::hashPassword('admin1234'),'role'=>User::ROLE_ADMIN,'is_active'=>true]);
        $product = Product::create(['sku' => 'APS-1', 'name' => '工单物料', 'price' => 10]);
        // 常规但应清日早
        MesWorkOrder::create([
            'work_no' => 'WO-A', 'product_id' => $product->id, 'plan_qty' => 1000,
            'status' => MesWorkOrder::STATUS_DRAFT, 'workshop' => '一车间', 'due_at' => '2026-06-10', 'created_by' => $user->id,
        ]);
        // 加急但应清日晚
        MesWorkOrder::create([
            'work_no' => 'WO-B', 'product_id' => $product->id, 'plan_qty' => 1000,
            'status' => MesWorkOrder::STATUS_PENDING, 'priority' => MesWorkOrder::PRIORITY_URGENT,
            'workshop' => '一车间', 'due_at' => '2026-06-20', 'created_by' => $user->id,
        ]);

        $planned = $this->scheduling->plan('一车间');

        $this->assertCount(2, $planned);
        // 加急先排：WO-B 的 planned_start 早于 WO-A
        $b = collect($planned)->firstWhere('work_no', 'WO-B');
        $a = collect($planned)->firstWhere('work_no', 'WO-A');
        $this->assertLessThan($a['planned_start'], $b['planned_start']);
        // WO-B 占满 6/1-6/2（1000/1000 = 1 天工期），WO-A 顺延到 6/3
        $this->assertSame('2026-06-01', $b['planned_start']);
        $this->assertSame('2026-06-02', $a['planned_start']);
        $this->assertSame('WO-B', MesWorkOrder::where('work_no', 'WO-B')->value('work_no'));
        $this->assertSame('2026-06-01', MesWorkOrder::where('work_no', 'WO-B')->value('planned_start')->format('Y-m-d'));
    }

    public function test_plan_skips_in_progress_and_load_view_buckets_by_workshop(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-01'));
        $user = User::where('role', User::ROLE_ADMIN)->first() ?? User::create(['name'=>'排产测试管理员','email'=>'aps2@mornrain.local','password'=>User::hashPassword('admin1234'),'role'=>User::ROLE_ADMIN,'is_active'=>true]);
        $product = Product::create(['sku' => 'APS-2', 'name' => '物料', 'price' => 10]);
        MesWorkOrder::create([
            'work_no' => 'WO-RUN', 'product_id' => $product->id, 'plan_qty' => 500, 'produced_qty' => 100,
            'status' => MesWorkOrder::STATUS_IN_PROGRESS, 'workshop' => '二车间', 'created_by' => $user->id,
        ]);

        $planned = $this->scheduling->plan('二车间');
        $this->assertCount(0, $planned);

        $load = $this->scheduling->load();
        $this->assertCount(1, $load);
        $this->assertSame('二车间', $load[0]['workshop']);
        $this->assertSame(1, $load[0]['orders']);
        $this->assertSame(500, $load[0]['plan_qty']);
        $this->assertSame(100, $load[0]['produced_qty']);
    }
}
