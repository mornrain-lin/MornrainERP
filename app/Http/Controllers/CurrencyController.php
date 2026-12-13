<?php

namespace App\Http\Controllers;

use App\Services\Finance\MultiCurrencyService;
use Illuminate\Http\Request;

/** 多币种：汇率台账维护 + 账户/流水多币种折算报表 */
class CurrencyController extends Controller
{
    public function __construct(private MultiCurrencyService $fx) {}

    public function index(Request $request)
    {
        $period = $request->string('period', now()->format('Y-m'));

        return view('currencies.index', [
            'rates' => \App\Models\FxRate::orderByDesc('rate_date')->limit(30)->get(),
            'accounts' => $this->fx->accountReport(),
            'flows' => $this->fx->flowReport($period),
            'period' => $period,
        ]);
    }

    public function rateStore(Request $request)
    {
        $data = $request->validate([
            'currency' => 'required|string|size:3',
            'rate_date' => 'required|date',
            'rate' => 'required|numeric|gt:0',
            'note' => 'nullable|string|max:128',
        ]);

        $fx = $this->fx->storeRate($data['currency'], $data['rate_date'], (float) $data['rate'], $data['note']);

        return back()->with('ok', "{$data['currency']} {$data['rate_date']} 汇率已保存：1 外币 = {$fx->rate} CNY");
    }
}
