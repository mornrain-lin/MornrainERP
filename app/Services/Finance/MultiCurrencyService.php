<?php

namespace App\Services\Finance;

use App\Models\FxRate;
use App\Models\FinanceAccount;
use App\Models\FinanceFlow;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * 多币种服务
 *
 * 折算链：fx_rates 台账（按日）→ config/consolidation rates 兜底 → 1
 * 账户余额与流水按币种分组，折算为本位币（CNY）口径供报表合并。
 */
class MultiCurrencyService
{
    /** 某币种某日汇率（1 外币 = N CNY；CNY 恒为 1） */
    public static function rateFor(string $currency, ?string $date = null): float
    {
        if ($currency === config('consolidation.base_currency', 'CNY')) {
            return 1.0;
        }
        $date = $date ?? Carbon::today()->toDateString();

        $rate = FxRate::where('currency', $currency)
            ->whereDate('rate_date', '<=', $date)
            ->orderByDesc('rate_date')->value('rate');
        if ($rate) {
            return (float) $rate;
        }

        $fallback = config('consolidation.rates.'.$currency);

        return $fallback !== null ? (float) $fallback : 1.0;
    }

    /** 折算：外币金额 → 本位币 */
    public static function convert(float $amount, string $currency, ?string $date = null): float
    {
        return round($amount * MultiCurrencyService::rateFor($currency, $date), 2);
    }

    /** 汇率台账维护（同日同币种覆盖） */
    public function storeRate(string $currency, string $rateDate, float $rate, ?string $note = null): FxRate
    {
        return DB::transaction(function () use ($currency, $rateDate, $rate, $note) {
            $fx = FxRate::where('currency', $currency)->whereDate('rate_date', $rateDate)->first();
            if ($fx) {
                $fx->update(['rate' => $rate, 'note' => $note ?? $fx->note, 'source' => 'manual']);

                return $fx->fresh();
            }

            return FxRate::create([
                'currency' => $currency, 'rate_date' => $rateDate,
                'rate' => $rate, 'source' => 'manual', 'note' => $note,
            ]);
        });
    }

    /** 账户余额多币种报表（本位币折算合计） */
    public function accountReport(): array
    {
        $rows = FinanceAccount::where('is_active', true)->orderBy('currency')->orderBy('id')->get();
        $byCurrency = [];
        $totalCny = 0.0;
        foreach ($rows as $account) {
            $currency = $account->currency;
            // 账户余额按记账时点的 fx_rate 快照折算；未登记时回退汇率链
            $rate = (float) $account->fx_rate;
            if ($rate <= 0 || $currency === config('consolidation.base_currency', 'CNY')) {
                $rate = self::rateFor($currency);
            }
            $cny = round((float) $account->balance * $rate, 2);
            $byCurrency[$currency] = ($byCurrency[$currency] ?? 0) + (float) $account->balance;
            $totalCny += $cny;
        }

        ksort($byCurrency);

        return [
            'by_currency' => $byCurrency,
            'total_cny' => $totalCny,
            'currencies' => array_keys($byCurrency),
        ];
    }

    /** 期间流水多币种报表（按币种收入/支出 + 本位币合计） */
    public function flowReport(string $period): array
    {
        [$start, $end] = $this->periodRange($period);
        $flows = FinanceFlow::whereBetween('occurred_on', [$start, $end])
            ->orderBy('occurred_on')->get();

        $byCurrency = [];
        $incomeCny = 0.0;
        $expenseCny = 0.0;
        foreach ($flows as $flow) {
            $currency = $flow->currency;
            $cny = MultiCurrencyService::convert((float) $flow->amount, $currency, $flow->occurred_on?->toDateString());
            $key = $currency;
            if (! isset($byCurrency[$key])) {
                $byCurrency[$key] = ['currency' => $currency, 'income' => 0.0, 'expense' => 0.0, 'income_cny' => 0.0, 'expense_cny' => 0.0];
            }
            if ($flow->direction === FinanceFlow::DIRECTION_INCOME) {
                $byCurrency[$key]['income'] += (float) $flow->amount;
                $byCurrency[$key]['income_cny'] += $cny;
                $incomeCny += $cny;
            } else {
                $byCurrency[$key]['expense'] += (float) $flow->amount;
                $byCurrency[$key]['expense_cny'] += $cny;
                $expenseCny += $cny;
            }
        }

        ksort($byCurrency);

        return [
            'period' => $period,
            'by_currency' => array_values($byCurrency),
            'income_cny' => $incomeCny,
            'expense_cny' => $expenseCny,
            'net_cny' => $incomeCny - $expenseCny,
        ];
    }

    protected function periodRange(string $period): array
    {
        $start = Carbon::createFromFormat('Y-m', $period)->startOfMonth()->toDateString();
        $end = Carbon::createFromFormat('Y-m', $period)->endOfMonth()->toDateString();

        return [$start, $end];
    }
}
