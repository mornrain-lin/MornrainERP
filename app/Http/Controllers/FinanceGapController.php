<?php

namespace App\Http\Controllers;

use App\Services\Finance\AgingService;
use App\Services\Sales\CreditService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * 应收应付账龄 + 客户信用台账（SAP FI 报表）
 */
class FinanceGapController extends Controller
{
    public function __construct(
        private AgingService $aging,
        private CreditService $credit,
    ) {}

    /** 账龄分析：应收 /应付按 0-30/31-60/61-90/91-180/180+ 分桶 */
    public function aging(Request $request): View
    {
        $asOf = $request->query('as_of');
        if ($asOf && ! strtotime($asOf)) {
            $asOf = null;
        }

        return view('finance.aging', [
            'aging' => $this->aging->aging($asOf),
            'buckets' => AgingService::BUCKETS,
            'asOf' => $asOf,
        ]);
    }

    /** 客户信用台账：额度 / 已用 / 可用 / 占用率 */
    public function credit(): View
    {
        return view('finance.credit', [
            'rows' => $this->credit->creditReport(),
        ]);
    }
}
