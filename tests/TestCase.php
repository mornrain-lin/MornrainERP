<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): \Illuminate\Contracts\Foundation\Application
    {
        $app = require __DIR__ . '/../bootstrap/app.php';
        $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        // 默认以激活态运行，保证业务功能测试不受门禁干扰；
        // 门禁专项测试（PlanGatingTest / LicenseKeyTest）在各自 setUp 中回落社区版。
        \App\Services\LicenseService::activate(\App\Services\LicenseService::generateCode());
    }
}
