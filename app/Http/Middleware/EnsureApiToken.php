<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * REST API Bearer 令牌认证
 *
 * 用法：Authorization: Bearer <api_token>
 * 令牌为 64 位随机串（users.api_token），管理员在「系统设置 → API 令牌」生成。
 * 无效 / 缺失令牌返回 401 JSON（shouldRenderJsonWhen 已对 api/* 生效）。
 */
class EnsureApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return response()->json(['message' => '缺少 Bearer 令牌'], 401);
        }

        $user = User::where('api_token', $token)
            ->where('is_active', true)
            ->first();

        if (! $user) {
            return response()->json(['message' => '令牌无效或已停用'], 401);
        }

        $request->setUserResolver(fn () => $user);

        return $next($request);
    }
}
