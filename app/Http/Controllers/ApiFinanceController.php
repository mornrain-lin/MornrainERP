<?php

namespace App\Http\Controllers;

use App\Models\FinanceAccount;
use App\Models\FinanceFlow;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** 财务只读接口：账户余额 + 期间收支汇总（人民币口径） */
class ApiFinanceController extends Controller
{
    public function summary(Request $request)
    {
        $from = $request->input('date_from', Carbon::now()->startOfMonth()->toDateString());
        $to = $request->input('date_to', Carbon::today()->toDateString());

        $flows = FinanceFlow::query()
            ->whereBetween('occurred_on', [$from, $to])
            ->get();

        $income = $flows->where('direction', FinanceFlow::DIRECTION_INCOME)->sum('amount');
        $expense = $flows->where('direction', FinanceFlow::DIRECTION_EXPENSE)->sum('amount');

        $accounts = FinanceAccount::query()->orderBy('id')->get()->map(fn ($a) => [
            'id' => $a->id,
            'name' => $a->name,
            'balance' => (float) $a->balance,
            'currency' => $a->currency,
        ]);

        return response()->json([
            'data' => [
                'from' => $from,
                'to' => $to,
                'income' => round((float) $income, 2),
                'expense' => round((float) $expense, 2),
                'net' => round((float) $income - (float) $expense, 2),
                'accounts' => $accounts,
            ],
        ]);
    }
}
