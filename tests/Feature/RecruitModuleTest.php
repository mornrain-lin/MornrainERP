<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Services\LicenseService;

class RecruitModuleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        LicenseService::activate(LicenseService::generateCode("pro"));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/recruit')->assertRedirect('/login');
    }

    public function test_admin_can_access_recruit_index(): void
    {
        $user = User::where('role', User::ROLE_ADMIN)->first() ?? User::create(['name'=>'模块测试管理员','email'=>'modtest@mornrain.local','password'=>User::hashPassword('admin1234'),'role'=>User::ROLE_ADMIN,'is_active'=>true]);
        $this->actingAs($user)
            ->get('/recruit')
            ->assertStatus(200)
            ->assertSee('招聘管理');
    }

    public function test_admin_can_access_key_pages(): void
    {
        $user = User::where('role', User::ROLE_ADMIN)->first() ?? User::create(['name'=>'模块测试管理员','email'=>'modtest@mornrain.local','password'=>User::hashPassword('admin1234'),'role'=>User::ROLE_ADMIN,'is_active'=>true]);
        foreach (['/recruit/jobs', '/recruit/jobs/create', '/recruit/candidates', '/recruit/candidates/create'] as $uri) {
            $this->actingAs($user)->get($uri)->assertStatus(200);
        }
        $this->assertTrue(true);
    }

    public function test_staff_without_permission_gets_403(): void
    {
        $user = User::where('role', User::ROLE_STAFF)->first() ?? User::create(['name'=>'模块测试员工','email'=>'staff-modtest@mornrain.local','password'=>User::hashPassword('staff1234'),'role'=>User::ROLE_STAFF,'is_active'=>true]);
        $this->actingAs($user)
            ->get('/recruit')
            ->assertStatus(403);
    }
}
