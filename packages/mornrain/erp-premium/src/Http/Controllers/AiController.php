<?php

namespace Mornrain\ErpPremium\Http\Controllers;

use Mornrain\ErpPremium\Services\Ai\AiService;
use Illuminate\Http\Request;

/**
 * AI 经营助手（ai.view）
 *
 * 规则式经营洞察看板：低库存 / 热销滞销 / 利润异常 / 应付应收逾期 / 综合建议。
 */
class AiController extends Controller
{
    public function __construct(private AiService $ai) {}

    public function index(Request $request)
    {
        $days = (int) $request->query('days', 30);
        $days = in_array($days, [7, 14, 30, 60, 90]) ? $days : 30;

        $ctx = [
            'lowStock' => $this->ai->lowStock(),
            'topSellers' => $this->ai->topSellers($days),
            'slowMovers' => $this->ai->slowMovers($days),
            'profitAnomalies' => $this->ai->profitAnomalies(5.0),
            'overduePayables' => $this->ai->overduePayables(),
            'overdueReceivables' => $this->ai->overdueReceivables(),
        ];

        $trends = $this->ai->trends($days);
        $breakdown = $this->ai->revenueBreakdown($days);
        $forecast = $this->ai->forecast($days);
        $laborCost = $this->ai->laborCost();

        $suggestions = $this->ai->suggestions($ctx);
        $totalRisk = $ctx['lowStock']->count() + $ctx['profitAnomalies']->count()
            + $ctx['overduePayables']->count() + $ctx['overdueReceivables']->count();

        return view('ai.index', compact(
            'ctx', 'suggestions', 'days', 'totalRisk',
            'trends', 'breakdown', 'forecast', 'laborCost'
        ));
    }

    /** 关键词问答 */
    public function ask(Request $request)
    {
        $days = (int) $request->query('days', 30);
        $days = in_array($days, [7, 14, 30, 60, 90]) ? $days : 30;

        $data = $request->validate([
            'question' => ['required', 'string', 'max:200'],
        ]);

        $result = $this->ai->ask($data['question'], $days);

        return back()->with('ask', $result);
    }
}
