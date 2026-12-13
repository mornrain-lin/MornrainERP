<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\LicenseService;
use App\Support\Premium;
use Tests\TestCase;

/**
 * 激活码 / 门禁回归测试（双态模型版）。
 *
 * 社区版（free，30 个核心模块）与激活版（activated，解锁全部 69 个模块）
 * 代码全部内联在主仓库中；功能门禁由 LicenseService + EnsurePlan 中间件控制。
 * 验证三条防线：
 *
 *  1. LicenseService 门禁引擎（fail-closed）：定级、激活、无效/篡改
 *     拒绝、解除激活回落社区版；
 *  2. premium.locked 锁定桩 + 激活端点：未登录跳登录页、登录后展示升级引导页、
 *     激活端点可改变当前状态；
 *  3. 菜单策略：社区版下，激活模块以「升级」入口常驻侧边栏，其链接指向 premium.locked。
 *
 * 运行前请确保已执行 php artisan migrate（创建 licenses 表）。
 * 每个用例前通过 LicenseService::deactivate() 回落社区版以保证隔离。
 */
class PlanGatingTest extends TestCase
{
    protected function admin(): User
    {
        return User::where('role', User::ROLE_ADMIN)->first()
            ?? User::create([
                'name' => '许可证测试管理员',
                'email' => 'admin-license-test@mornrain.local',
                'password' => User::hashPassword('admin1234'),
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
            ]);
    }

    protected function setUp(): void
    {
        parent::setUp();
        // 每个用例前回落社区版，保证门禁回归用例互不干扰
        LicenseService::deactivate();
    }

    /* ----------------------------------------------------------------
     * 1. LicenseService 门禁引擎（fail-closed）
     * ---------------------------------------------------------------- */

    public function test_plan_ranks_are_ordered(): void
    {
        $this->assertSame(0, LicenseService::rank('free'));
        $this->assertSame(1, LicenseService::rank('activated'));

        // 历史套餐（pro / enterprise / permanent）平滑映射为激活版
        $this->assertSame(1, LicenseService::rank('pro'));
        $this->assertSame(1, LicenseService::rank('enterprise'));
        $this->assertSame(1, LicenseService::rank('permanent'));

        // 未知套餐等价于 free，fail-closed 不越权
        $this->assertSame(0, LicenseService::rank('unknown'));
    }

    public function test_activation_code_unlocks_all_features(): void
    {
        $this->assertTrue(LicenseService::activate(LicenseService::generateCode()));
        $this->assertSame('activated', LicenseService::plan());
    }

    public function test_invalid_code_is_rejected(): void
    {
        $this->assertFalse(LicenseService::activate('MRERP1.ACT.PERP.DEADBEEF.00000000'));
        $this->assertSame('free', LicenseService::plan());
    }

    public function test_non_activation_edition_is_rejected(): void
    {
        // 历史三档码（PRO/ENT/PERM）不再被接受，必须使用新激活码
        $this->assertFalse(LicenseService::activate('MRERP1.PRO.20270101.DEADBEEF.00000000'));
        $this->assertSame('free', LicenseService::plan());
    }

    public function test_tampered_checksum_is_rejected(): void
    {
        $code = LicenseService::generateCode();
        // 翻转校验段（第 5 段，8 位大写十六进制）最后一个字符，破坏签名
        $parts = explode('.', $code);
        $check = $parts[4];
        $last = substr($check, -1);
        $replacement = $last === '0' ? '1' : '0';
        $parts[4] = substr($check, 0, -1).$replacement;
        $tampered = implode('.', $parts);

        $this->assertFalse(LicenseService::activate($tampered), '校验段被篡改的激活码必须被拒绝');
        $this->assertSame('free', LicenseService::plan());
    }

    public function test_deactivate_returns_to_community(): void
    {
        LicenseService::activate(LicenseService::generateCode());
        $this->assertSame('activated', LicenseService::plan());

        LicenseService::deactivate();
        $this->assertSame('free', LicenseService::plan());
    }

    /* ----------------------------------------------------------------
     * 2. premium.locked 锁定桩 + 激活端点
     * ---------------------------------------------------------------- */

    public function test_locked_stub_requires_authentication(): void
    {
        // premium.locked 位于 auth 组内，未登录时 auth 中间件先于控制器生效，
        // 因此实际行为是重定向到登录页（控制器内的 abort_unless 是冗余防御）。
        $this->get('/premium/locked/crm')->assertRedirect('/login');
    }

    public function test_locked_stub_renders_upgrade_page(): void
    {
        $html = $this->actingAs($this->admin())
            ->get('/premium/locked/crm')
            ->assertStatus(200)
            ->getContent();

        // 升级引导页展示模块名与「收费版/升级」语义，且不暴露任何收费业务逻辑
        $this->assertStringContainsString('CRM 客户关系', $html);
        $this->assertStringContainsString('收费版', $html);
        $this->assertStringContainsString('升级', $html);
    }

    public function test_activation_endpoint_requires_auth(): void
    {
        $this->post('/license/activate', ['code' => 'x'])->assertRedirect('/login');
    }

    public function test_activation_endpoint_activates(): void
    {
        $code = LicenseService::generateCode();

        $this->actingAs($this->admin())
            ->post('/license/activate', ['code' => $code])
            ->assertRedirect();

        $this->assertSame('activated', LicenseService::plan());
    }

    public function test_activation_endpoint_rejects_invalid_code(): void
    {
        $this->actingAs($this->admin())
            ->post('/license/activate', ['code' => 'not-a-real-code'])
            ->assertRedirect()
            ->assertSessionHasErrors('code');

        $this->assertSame('free', LicenseService::plan(), '无效激活码不得改变状态');
    }

    /* ----------------------------------------------------------------
     * 3. 菜单策略：社区版下激活项以「升级」入口常驻
     * ---------------------------------------------------------------- */

    public function test_menu_shows_upgrade_entry_when_plan_insufficient(): void
    {
        // 社区版下，激活模块菜单应展示为「升级」入口
        $html = $this->actingAs($this->admin())->get('/')->assertStatus(200)->getContent();

        // 激活模块标签仍可见，但标记为「升级」入口
        $this->assertStringContainsString('CRM 客户关系', $html);
        $this->assertStringContainsString('商城', $html);
        $this->assertStringContainsString('升级', $html);

        // 升级入口指向 premium.locked 路由（锁定桩）
        $this->assertStringContainsString('premium/locked', $html);
    }

    public function test_premium_probe_reports_installed(): void
    {
        // 统一仓库：代码已内联，Premium::installed() 始终为 true
        $this->assertTrue(Premium::installed());
        $this->assertArrayHasKey('crm', Premium::modules());
        $this->assertArrayHasKey('mall', Premium::modules());
        $this->assertCount(14, Premium::modules());
    }
}
