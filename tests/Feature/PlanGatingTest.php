<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\LicenseService;
use Tests\TestCase;

/**
 * 激活码 / 套餐门禁回归测试。
 *
 * 覆盖矩阵：
 *  - free：PRO / 企业版路由一律 403，企业套件菜单隐藏
 *  - pro ：解锁 PRO 路由，但仍拦截企业版路由
 *  - enterprise：全部解锁
 *  - 过期激活码回落 free；无效码拒绝
 *  - 激活端点（admin + throttle）可改变当前套餐
 *
 * 运行前请确保已执行 php artisan migrate（创建 licenses 表）。
 * 未使用 RefreshDatabase，沿用项目既有测试对「已存在数据库」的依赖方式，
 * 每个用例前通过 LicenseService::deactivate() 回落免费版以保证隔离。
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
        // 每个用例前回落免费版，保证门禁回归用例互不干扰
        LicenseService::deactivate();
    }

    public function test_free_plan_blocks_pro_routes(): void
    {
        $this->actingAs($this->admin())
            ->get('/crm')
            ->assertStatus(403);
    }

    public function test_pro_plan_unlocks_pro_routes(): void
    {
        $this->assertTrue(LicenseService::activate(LicenseService::generateCode('pro')));
        $this->assertSame('pro', LicenseService::plan());

        $this->actingAs($this->admin())
            ->get('/crm')
            ->assertStatus(200);
    }

    public function test_pro_plan_still_blocks_enterprise_routes(): void
    {
        LicenseService::activate(LicenseService::generateCode('pro'));

        $this->actingAs($this->admin())
            ->get('/mall')
            ->assertStatus(403);
    }

    public function test_enterprise_plan_unlocks_all(): void
    {
        LicenseService::activate(LicenseService::generateCode('enterprise'));
        $this->assertSame('enterprise', LicenseService::plan());

        $this->actingAs($this->admin())
            ->get('/crm')->assertStatus(200)
            ->get('/mall')->assertStatus(200);
    }

    public function test_expired_license_falls_back_to_free(): void
    {
        $code = LicenseService::generateCode('pro', now()->subYear()->format('Ymd'));
        $this->assertTrue(LicenseService::activate($code));
        $this->assertSame('free', LicenseService::plan(), '过期激活码不应解锁任何付费功能');

        $this->actingAs($this->admin())
            ->get('/crm')
            ->assertStatus(403);
    }

    public function test_invalid_code_is_rejected(): void
    {
        $this->assertFalse(LicenseService::activate('MRERP1.PRO.20270101.DEADBEEF.00000000'));
        $this->assertSame('free', LicenseService::plan());
    }

    public function test_activation_endpoint_activates_plan(): void
    {
        // 未登录跳转登录页
        $this->post('/license/activate', ['code' => 'x'])->assertRedirect('/login');

        $code = LicenseService::generateCode('pro');
        $this->actingAs($this->admin())
            ->post('/license/activate', ['code' => $code])
            ->assertRedirect();

        $this->assertSame('pro', LicenseService::plan());
    }

    public function test_menu_hides_paid_items_on_free_plan(): void
    {
        // free 套餐下，侧边栏不应渲染任何带 plan 属性的企业套件项
        $html = $this->actingAs($this->admin())->get('/')->assertStatus(200)->getContent();

        $this->assertStringNotContainsString('CRM 客户关系', $html);
        $this->assertStringNotContainsString('商城', $html);
    }
}
