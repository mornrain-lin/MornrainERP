<?php

namespace App\Http\Controllers;

use App\Models\AdmAsset;
use App\Models\AssetDepreciation;
use App\Models\Budget;
use App\Services\Adm\BudgetService;
use Illuminate\Http\Request;

/** 预算管理 + 固资折旧计提 */
class BudgetController extends Controller
{
    public function __construct(private BudgetService $budgets) {}

    public function index(Request $request)
    {
        $period = $request->string('period', now()->format('Y-m'));

        return view('budget.index', [
            'comparison' => $this->budgets->comparison($period),
            'depreciations' => AssetDepreciation::latest()->limit(20)->get(),
            'period' => $period,
        ]);
    }

    public function budgetStore(Request $request)
    {
        $data = $request->validate([
            'period' => 'required|date_format:Y-m',
            'department' => 'nullable|string|max:64',
            'account_id' => 'nullable|integer|exists:gl_accounts,id',
            'budget_amount' => 'required|numeric|gte:0',
        ]);

        $budget = $this->budgets->createBudget($data);

        return back()->with('ok', "{$data['period']} 预算已编制（¥{$budget->budget_amount}）");
    }

    public function depreciate(Request $request, AdmAsset $asset)
    {
        $period = $request->validate(['period' => 'required|date_format:Y-m'])['period'];
        $dep = $this->budgets->depreciate($asset, $period);

        return back()->with('ok', "资产 {$asset->name} {$period} 折旧已计提（月折旧 ¥{$dep->monthly_amount}）");
    }
}
