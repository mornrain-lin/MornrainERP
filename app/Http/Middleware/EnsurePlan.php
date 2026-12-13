<?php

namespace App\Http\Middleware;

use App\Services\LicenseService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 激活门禁中间件：plan:activated
 *
 *  - 未登录 → 跳转登录页（与 auth 中间件保持一致的行为）
 *  - 当前为社区版（free）→ 403（核心拦截点）
 *  - 与 permission 中间件相互独立，可叠加使用：
 *      ->middleware(['permission:crm.view','plan:activated'])
 *
 * 任何 LicenseService 异常都会因 fail-closed 回落 free，从而触发 403，不会误放行。
 */
class EnsurePlan
{
    public function handle(Request $request, Closure $next, string $required): Response
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }

        $current = LicenseService::plan();
        if (LicenseService::rank($current) < LicenseService::rank($required)) {
            abort(403, '当前为社区版，该功能需激活后使用：请在「激活码管理」页输入激活码解锁全部功能');
        }

        return $next($request);
    }
}
