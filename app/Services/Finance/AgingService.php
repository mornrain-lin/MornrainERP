<?php

namespace App\Services\Finance;

use App\Models\FinanceFlow;
use Illuminate\Support\Carbon;

/**
 * 应收应付账龄（SAP FI 核心报表口径）
 *
 * 应收 = income 流水（别人欠我们），应付 = expense 流水（我们欠别人）
 * 按 occurred_on 距今天数分桶：0-30 / 31-60 / 61-90 / 91-180 / 180+
 */
class AgingService
{
    public const BUCKETS = [
        'current' => '账龄 0-30 天',
        'd31_60' => '账龄 31-60 天',
        'd61_90' => '账龄 61-90 天',
        'd91_180' => '账龄 91-180 天',
        'd180_plus' => '账龄 180 天以上',
    ];

    public function aging(?string $asOf = null): array
    {
        $asOf = $asOf ? Carbon::parse($asOf)->startOfDay() : Carbon::today()->startOfDay();

        $flows = FinanceFlow::query()->get(['direction', 'amount', 'occurred_on']);

        return [
            'as_of' => $asOf->toDateString(),
            'receivable' => $this->splitByDirection($flows, $asOf, true),
            'payable' => $this->splitByDirection($flows, $asOf, false),
        ];
    }

    /** 按方向独立分桶（避免正负混池） */
    private function splitByDirection($flows, $asOf, bool $income): array
    {
        $buckets = array_fill_keys(array_keys(self::BUCKETS), 0.0);
        foreach ($flows as $flow) {
            if ($flow->occurred_on === null || $flow->direction !== ($income ? 'income' : 'expense')) {
                continue;
            }
            $ageDays = (int) floor(($asOf->timestamp - $flow->occurred_on->timestamp) / 86400);
            if ($ageDays < 0) {
                $ageDays = 0; // 未来流水计入当期
            }
            $buckets[$this->bucketKey($ageDays)] += (float) $flow->amount;
        }

        return $buckets;
    }

    private function bucketKey(int $ageDays): string
    {
        return match (true) {
            $ageDays <= 30 => 'current',
            $ageDays <= 60 => 'd31_60',
            $ageDays <= 90 => 'd61_90',
            $ageDays <= 180 => 'd91_180',
            default => 'd180_plus',
        };
    }
}
