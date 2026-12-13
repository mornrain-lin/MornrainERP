<?php

namespace App\Services\Adm;

use App\Models\AdmAsset;
use App\Models\AssetDepreciation;
use App\Models\Budget;
use Illuminate\Support\Facades\DB;

/**
 * 预算与固资折旧服务
 *
 * 预算：编制（budget_amount）→ 执行回写（actual_amount）→ 执行率对比
 * 折旧：直线法月折旧 =（原值 − 残值）/ 使用月数；累计 = 逐月叠加；净值 = 原值 − 累计
 */
class BudgetService
{
    public function createBudget(array $data): Budget
    {
        return Budget::create($data);
    }

    /** 回写实际执行（费用入账时调用） */
    public function postActual(Budget $budget, float $amount): Budget
    {
        $budget->actual_amount = (float) $budget->actual_amount + $amount;
        $budget->save();

        return $budget;
    }

    /** 预算执行对比（执行率 = actual / budget，超支标红） */
    public function comparison(string $period): array
    {
        $rows = Budget::where('period', $period)->orderBy('id')->get();
        $totalBudget = 0.0;
        $totalActual = 0.0;
        foreach ($rows as $row) {
            $totalBudget += (float) $row->budget_amount;
            $totalActual += (float) $row->actual_amount;
        }

        return [
            'period' => $period,
            'rows' => $rows,
            'total_budget' => $totalBudget,
            'total_actual' => $totalActual,
            'overdraft' => $totalActual > $totalBudget,
        ];
    }

    /** 固资月折旧计提（直线法；幂等：同期间重复计提拒绝） */
    public function depreciate(AdmAsset $asset, string $period): AssetDepreciation
    {
        return DB::transaction(function () use ($asset, $period) {
            $exists = AssetDepreciation::where('asset_id', $asset->id)->where('period', $period)->exists();
            if ($exists) {
                throw new \RuntimeException('期间 '.$period.' 已计提，请勿重复');
            }
            $cost = (float) $asset->original_value;
            $residual = (float) $asset->residual_rate / 100 * $cost;
            $useful = (int) $asset->useful_life_months;
            if ($useful <= 0) {
                throw new \InvalidArgumentException('使用寿命必须大于 0 个月');
            }
            $monthly = ($cost - $residual) / $useful;

            $previous = AssetDepreciation::where('asset_id', $asset->id)
                ->where('period', '<', $period)->orderByDesc('period')->first();
            $accumulated = (float) ($previous?->accumulated ?? 0) + $monthly;

            return AssetDepreciation::create([
                'asset_id' => $asset->id,
                'period' => $period,
                'monthly_amount' => $monthly,
                'accumulated' => $accumulated,
                'net_value' => $cost - $accumulated,
            ]);
        });
    }
}
