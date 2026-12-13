<?php

namespace Tests\Feature;

use App\Models\GlAccount;
use App\Models\GlBalance;
use App\Models\Voucher;
use App\Services\Finance\AccountingService;
use Tests\TestCase;

/**
 * 总账会计回归测试
 *
 * 覆盖：凭证创建借贷平衡校验、过账滚动总账余额、作废回滚、
 * 结账后拒绝过账、试算平衡表借贷相等。
 */
class AccountingTest extends TestCase
{
    private AccountingService $accounting;

    protected function setUp(): void
    {
        parent::setUp();
        GlBalance::query()->delete();
        Voucher::query()->delete();
        GlAccount::query()->delete();
        $this->accounting = app(AccountingService::class);

        $this->cash = GlAccount::create([
            'code' => '1001', 'name' => '库存现金', 'category' => 'asset', 'direction' => 'debit',
        ]);
        $this->revenue = GlAccount::create([
            'code' => '6001', 'name' => '主营业务收入', 'category' => 'profit_loss', 'direction' => 'credit',
        ]);
    }

    private GlAccount $cash;
    private GlAccount $revenue;

    public function test_unbalanced_voucher_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->accounting->createVoucher([
            'voucher_date' => now()->toDateString(), 'word' => '记',
        ], [
            ['account_id' => $this->cash->id, 'debit' => 100, 'credit' => 0, 'summary' => '测试'],
            ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 90, 'summary' => '测试'],
        ]);
    }

    public function test_posting_rolls_gl_balances_and_trial_balances(): void
    {
        $voucher = $this->accounting->createVoucher([
            'voucher_date' => now()->toDateString(), 'word' => '记',
        ], [
            ['account_id' => $this->cash->id, 'debit' => 1000, 'credit' => 0, 'summary' => '收到货款'],
            ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 1000, 'summary' => '收到货款'],
        ]);
        $this->assertSame(Voucher::STATUS_DRAFT, $voucher->status);

        $posted = $this->accounting->post($voucher, 1);
        $this->assertSame(Voucher::STATUS_POSTED, $posted->status);

        $period = now()->format('Y-m');
        $cashBalance = GlBalance::where('account_id', $this->cash->id)->where('period', $period)->first();
        $revenueBalance = GlBalance::where('account_id', $this->revenue->id)->where('period', $period)->first();

        $this->assertNotNull($cashBalance);
        $this->assertEquals(1000.0, (float) $cashBalance->end_balance, '资产科目期末余额=借方发生');
        $this->assertEquals(1000.0, (float) $revenueBalance->end_balance, '贷方科目期末余额=贷方发生');

        $trial = $this->accounting->trialBalance($period);
        $this->assertTrue($trial['balanced'], '试算平衡表借贷必须相等');
        $this->assertEquals(1000.0, $trial['total_debit']);
        $this->assertEquals(1000.0, $trial['total_credit']);
    }

    public function test_void_of_posted_voucher_reverses_balances(): void
    {
        $voucher = $this->accounting->createVoucher([
            'voucher_date' => now()->toDateString(), 'word' => '记',
        ], [
            ['account_id' => $this->cash->id, 'debit' => 500, 'credit' => 0, 'summary' => '测试'],
            ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 500, 'summary' => '测试'],
        ]);
        $this->accounting->post($voucher, 1);

        $this->accounting->void($voucher, 1, '误录作废');

        $period = now()->format('Y-m');
        $cashBalance = GlBalance::where('account_id', $this->cash->id)->where('period', $period)->first();
        $this->assertEquals(0.0, (float) $cashBalance->end_balance, '作废后余额必须回滚为 0');

        $this->assertSame(Voucher::STATUS_VOID, $voucher->fresh()->status);
    }

    public function test_posting_to_closed_period_is_rejected(): void
    {
        $voucher = $this->accounting->createVoucher([
            'voucher_date' => now()->toDateString(), 'word' => '记',
        ], [
            ['account_id' => $this->cash->id, 'debit' => 100, 'credit' => 0, 'summary' => '测试'],
            ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 100, 'summary' => '测试'],
        ]);
        $this->accounting->post($voucher, 1);

        $period = now()->format('Y-m');
        $this->accounting->closePeriod($period);

        $voucher2 = $this->accounting->createVoucher([
            'voucher_date' => now()->toDateString(), 'word' => '记',
        ], [
            ['account_id' => $this->cash->id, 'debit' => 200, 'credit' => 0, 'summary' => '测试2'],
            ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 200, 'summary' => '测试2'],
        ]);

        $this->expectException(\RuntimeException::class);
        $this->accounting->post($voucher2, 1);
    }

    public function test_credit_account_balance_sign_follows_direction(): void
    {
        $liability = GlAccount::create([
            'code' => '2001', 'name' => '应付账款', 'category' => 'liability', 'direction' => 'credit',
        ]);
        $voucher = $this->accounting->createVoucher([
            'voucher_date' => now()->toDateString(), 'word' => '记',
        ], [
            ['account_id' => $this->cash->id, 'debit' => 300, 'credit' => 0, 'summary' => '赊购入库'],
            ['account_id' => $liability->id, 'debit' => 0, 'credit' => 300, 'summary' => '赊购入库'],
        ]);
        $this->accounting->post($voucher, 1);

        $period = now()->format('Y-m');
        $bal = GlBalance::where('account_id', $liability->id)->where('period', $period)->first();
        $this->assertEquals(300.0, (float) $bal->end_balance, '贷方科目余额按贷方为正累计');

        $trial = $this->accounting->trialBalance($period);
        $this->assertTrue($trial['balanced']);
    }
}
