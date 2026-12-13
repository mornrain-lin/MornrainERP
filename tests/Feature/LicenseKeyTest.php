<?php

namespace Tests\Feature;

use App\Services\LicenseService;
use Tests\TestCase;

/**
 * 密钥发行模式回归测试
 *
 * 覆盖：批量生成 N 个互不相同的激活码入台账；
 * 激活后台账标记 used；同一激活码二次激活被拒（防重卖）。
 * 单一激活码：ACT 激活版，买断制，永久有效。
 */
class LicenseKeyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Facades\DB::table('license_keys')->delete();
        LicenseService::deactivate();
    }

    public function test_batch_generation_creates_unique_keys_in_ledger(): void
    {
        $codes = LicenseService::generateBatch(20);

        $this->assertCount(20, $codes);
        $this->assertSame(20, count(array_unique($codes)), '批量生成的激活码必须互不相同');

        $ledger = \Illuminate\Support\Facades\DB::table('license_keys')->get();
        $this->assertCount(20, $ledger);
        $this->assertSame(20, $ledger->where('status', 'unused')->count());
    }

    public function test_activation_marks_key_used_and_blocks_resale(): void
    {
        $codes = LicenseService::generateBatch(5);
        $code = $codes[0];

        $this->assertTrue(LicenseService::activate($code));
        $this->assertSame('activated', LicenseService::plan());

        $status = \Illuminate\Support\Facades\DB::table('license_keys')
            ->where('code', $code)->value('status');
        $this->assertSame('used', $status, '激活后台账必须标记 used');

        // 同一激活码二次激活必须被拒（防一密多卖）
        $this->assertFalse(LicenseService::activate($code));
    }

    public function test_key_stats_report_by_plan_and_status(): void
    {
        LicenseService::generateBatch(3);
        LicenseService::generateBatch(2);

        $stats = LicenseService::keyStats();
        $this->assertSame(5, $stats['activated|unused'] ?? 0);
    }

    public function test_activation_code_never_expires(): void
    {
        $code = LicenseService::generateCode();

        $parsed = LicenseService::parse($code);
        $this->assertNotNull($parsed);
        $this->assertSame('activated', $parsed['plan']);
        $this->assertNull($parsed['expires_at'], '买断制激活码不得有过期时间');

        $this->assertTrue(LicenseService::activate($code));
        $this->assertSame('activated', LicenseService::plan());
        $this->assertGreaterThanOrEqual(
            LicenseService::rank('activated'),
            LicenseService::rank(LicenseService::plan()),
            '激活版等级必须不低于激活要求'
        );
    }

    public function test_permanent_batch_records_null_expiry(): void
    {
        $codes = LicenseService::generateBatch(5);

        $this->assertCount(5, $codes);
        $this->assertSame(5, count(array_unique($codes)));

        $ledger = \Illuminate\Support\Facades\DB::table('license_keys')->where('plan', 'activated')->get();
        $this->assertCount(5, $ledger);
        $this->assertNull($ledger[0]->expires_at ?? null, '买断制台账过期时间必须为 null');
    }

    public function test_forged_code_with_wrong_edition_fails(): void
    {
        // 伪造：把激活码 edition 改成 PRO 但签名仍是 ACT → 校验必须失败
        $code = LicenseService::generateCode();
        $forged = str_replace('.ACT.', '.PRO.', $code);

        $this->assertNull(LicenseService::parse($forged));
    }
}
