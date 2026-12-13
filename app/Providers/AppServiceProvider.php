<?php

namespace App\Providers;

use App\Services\Logistics\CarrierTracker;
use App\Services\Logistics\HttpCarrierTracker;
use App\Services\Logistics\TrackingService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // 物流轨迹：真实承运商 HTTP 适配器（未配置 endpoint 时内部回退 Mock）
        $this->app->bind(CarrierTracker::class, HttpCarrierTracker::class);
        $this->app->bind(TrackingService::class, fn ($app) => new TrackingService($app->make(CarrierTracker::class)));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // REST API 限流：每分钟 60 次 / IP
        \Illuminate\Support\Facades\RateLimiter::for('api', fn () => \Illuminate\Cache\RateLimiting\Limit::perMinute(60));

        // 生产环境守卫：APP_ENV=production 时强制关闭调试与详细异常，
        // 防止 .env 误留 APP_DEBUG=true 泄露堆栈与配置
        if (app()->environment('production')) {
            config(['app.debug' => false]);
        }
    }
}
