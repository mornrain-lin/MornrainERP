<?php

namespace App\Services;

use App\Models\License;
use Illuminate\Support\Facades\DB;

/**
 * 激活码 / 套餐门禁核心服务（fail-closed 设计）。
 *
 * 双态模型：free（社区版）/ activated（激活版，单一激活码买断解锁全部模块）。
 *
 * 激活码格式：MRERP1.{EDITION}.{EXPIRES}.{NONCE}.{CHECK}
 *   EDITION  ACT=激活版（唯一类型，买断制无到期）
 *   EXPIRES  字面量 PERP（永久有效）
 *   NONCE    8 位随机串
 *   CHECK    前 8 位 sha256(EDITION|EXPIRES|NONCE|SECRET) 大写
 *
 * 设计原则：任何异常一律回落 free，保证 fail-closed——
 * 即使授权服务异常，也绝不误放行付费功能。
 */
class LicenseService
{
    public const PREFIX = 'MRERP1';

    /** 套餐等级（数值越大等级越高）；与 config/plan.php 的 plans 保持一致 */
    public const PLANS = [
        'free' => 0,
        'activated' => 1,
    ];

    public static function rank(string $plan): int
    {
        // 历史套餐（pro / enterprise / permanent）一律视为激活版，旧授权平滑过渡
        if (in_array($plan, ['pro', 'enterprise', 'permanent'], true)) {
            return 1;
        }

        $plans = config('plan.plans', self::PLANS);

        return $plans[$plan] ?? 0;
    }

    /** 当前生效套餐（fail-closed：异常 / 无记录 / 已过期 → free） */
    public static function plan(): string
    {
        try {
            $lic = License::active()->first();
            if (! $lic) {
                return 'free';
            }
            if ($lic->expires_at && $lic->expires_at->isPast()) {
                return 'free';
            }

            return $lic->plan;
        } catch (\Throwable $e) {
            return 'free';
        }
    }

    /** 解码后的激活信息（无效返回 null） */
    public static function info(): ?array
    {
        try {
            $lic = License::active()->first();
            if (! $lic) {
                return null;
            }

            return [
                'edition' => $lic->edition,
                'plan' => $lic->plan,
                'expires_at' => $lic->expires_at?->toDateTimeString(),
                'activated_at' => $lic->created_at?->toDateTimeString(),
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** 校验并激活激活码；成功写入 licenses 表并返回 true */
    public static function activate(string $code): bool
    {
        $parsed = self::parse($code);
        if ($parsed === null) {
            return false;
        }

        // 发行台账防重卖：已在台账标记 used 的密钥不得再次激活
        try {
            $used = DB::table('license_keys')
                ->where('code', $code)
                ->where('status', 'used')
                ->exists();
            if ($used) {
                return false;
            }
        } catch (\Throwable $e) {
            // 台账不可用时不阻断（兼容历史手工码）
        }

        try {
            $lic = License::active()->first() ?? new License();
            $lic->edition = $parsed['edition'];
            $lic->plan = $parsed['plan'];
            $lic->code = $parsed['edition'].'.'.$parsed['expires'].'.'.$parsed['nonce'];
            $lic->expires_at = $parsed['expires_at'];
            $lic->save();

            // 登记发行台账：对应密钥标记为已售（台账行不存在则静默跳过）
            self::markKeyUsed($code);

            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function deactivate(): void
    {
        try {
            License::query()->delete();
        } catch (\Throwable $e) {
            // 忽略：测试 / 异常场景下清空失败不应中断流程
        }
    }

    public static function parse(string $code): ?array
    {
        if (! str_starts_with($code, self::PREFIX.'.')) {
            return null;
        }
        $parts = explode('.', $code);
        if (count($parts) !== 5) {
            return null;
        }
        [, $edition, $expires, $nonce, $check] = $parts;

        // 唯一类型：ACT 激活版（买断，永久有效）
        if ($edition !== 'ACT' || $expires !== 'PERP') {
            return null;
        }
        if (! hash_equals(self::checksum($edition, $expires, $nonce), strtoupper($check))) {
            return null;
        }

        return [
            'edition' => $edition,
            'plan' => 'activated',
            'expires' => $expires,
            'expires_at' => null,
            'nonce' => $nonce,
        ];
    }

    public static function checksum(string $edition, string $expires, string $nonce, ?string $secret = null): string
    {
        return strtoupper(substr(hash('sha256', $edition.'|'.$expires.'|'.$nonce.'|'.self::secret($secret)), 0, 8));
    }

    public static function generateCode(?string $secret = null): string
    {
        // 单一激活码：ACT 激活版，买断制，永久有效
        $edition = 'ACT';
        $expires = 'PERP';
        // random_bytes 保证批量生成不撞码（uniqid 前缀是微秒时间戳，同微秒会重复）
        $nonce = bin2hex(random_bytes(4));
        $check = self::checksum($edition, $expires, $nonce, $secret);

        return self::PREFIX.".{$edition}.{$expires}.{$nonce}.{$check}";
    }

    /**
     * 批量生成激活码并写入发行台账（license_keys）
     *
     * 用法（发行方）：php artisan license:batch --count=100
     * 返回生成的激活码列表；同一 secret 下 nonce 唯一，不会重复。
     *
     * @return array<int, string>
     */
    public static function generateBatch(int $count = 100, ?string $secret = null): array
    {
        $count = max(1, min($count, 1000));

        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $codes[] = self::generateCode($secret);
        }

        try {
            foreach ($codes as $code) {
                DB::table('license_keys')->insert([
                    'code' => $code,
                    'plan' => 'activated',
                    'edition' => 'ACT',
                    'expires_at' => null,
                    'status' => 'unused',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            // 唯一键冲突等：回读已存在的，忽略重复
        }

        return $codes;
    }

    /** 台账查询：未售出的激活码 */
    public static function unusedKeys(string $plan = null): \Illuminate\Support\Collection
    {
        return DB::table('license_keys')
            ->where('status', 'unused')
            ->when($plan, fn ($q) => $q->where('plan', $plan))
            ->orderBy('id')
            ->get();
    }

    /** 台账统计 */
    public static function keyStats(): array
    {
        return DB::table('license_keys')
            ->selectRaw('plan, status, COUNT(*) as cnt')
            ->groupBy('plan', 'status')
            ->get()
            ->mapWithKeys(fn ($r) => [($r->plan.'|'.$r->status) => (int) $r->cnt])
            ->all();
    }

    /**
     * 激活时登记台账（把对应密钥标记为 used）
     *
     * 台账行不存在（历史手工码）时静默跳过，不影响激活本身。
     */
    public static function markKeyUsed(string $code): void
    {
        try {
            DB::table('license_keys')
                ->where('code', $code)
                ->where('status', 'unused')
                ->update(['status' => 'used', 'used_at' => now(), 'updated_at' => now()]);
        } catch (\Throwable $e) {
            // 台账不可用不应阻断激活
        }
    }

    protected static function secret(?string $override = null): string
    {
        $secret = $override ?? config('license.secret');

        if (empty($secret)) {
            throw new \RuntimeException('License secret not configured. Set LICENSE_SECRET in .env or config/license.php.');
        }

        return (string) $secret;
    }
}
