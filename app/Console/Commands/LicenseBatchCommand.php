<?php

namespace App\Console\Commands;

use App\Services\LicenseService;
use Illuminate\Console\Command;

/**
 * 批量生成激活码（发行方）
 *
 * 用法：
 *   php artisan license:batch --count=100
 *   php artisan license:batch --count=10 --out=storage/app/keys.txt
 *
 * 单一激活码：买断制，激活即解锁全部模块。
 * 密钥写入 license_keys 台账（防重复发行），并输出到文件（一行一码），
 * 文件路径默认 storage/app/license-keys-<date>.txt。
 */
class LicenseBatchCommand extends Command
{
    protected $signature = 'license:batch
        {--count=100 : 生成数量}
        {--out= : 输出文件路径（可选）}';

    protected $description = '批量生成激活码并写入发行台账';

    public function handle(): int
    {
        $count = (int) $this->option('count');

        $codes = LicenseService::generateBatch($count);

        $defaultOut = storage_path('app/license-keys-'.now()->format('Ymd-His').'.txt');
        $out = $this->option('out') ?: $defaultOut;

        file_put_contents($out, implode(PHP_EOL, $codes).PHP_EOL);

        $this->info("已生成激活码 × {$count} 个（买断制，激活即解锁全部模块）");
        $this->line("台账状态：".json_encode(LicenseService::keyStats(), JSON_UNESCAPED_UNICODE));
        $this->line("密钥文件：{$out}");
        $this->line('一行一码，直接发给客户即可；客户登录后台「激活码」页粘贴即生效。');

        return self::SUCCESS;
    }
}
