<?php

namespace Mornrain\ErpPremium;

use Illuminate\Support\ServiceProvider;

/**
 * 收费版模块包服务提供者（由 mornrain/erp-premium 私有包提供）。
 *
 * 该包不随公开仓库分发。安装后本类自动注册收费路由、视图与迁移；
 * 未安装时公开仓库的 premium.locked 桩接管对应入口，免费版功能不受影响。
 */
class PremiumServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // 收费版无额外容器绑定；配置沿用公开仓库的 config/plan.php 与 config/modules.php
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/routes/web.php');
        $this->loadViewsFrom(__DIR__.'/resources/views', 'erp-premium');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }
}
