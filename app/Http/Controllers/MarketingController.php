<?php

namespace App\Http\Controllers;

use App\Models\MarketingCampaign;
use App\Models\MarketingTouch;
use App\Services\Crm\MarketingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * 营销自动化（CRM 扩展）
 *
 *  - 活动：新建（draft）→ 启动（active）→ 暂停 / 结束
 *  - 分群触达：按规则圈选线索去重入队
 *  - 线索评分：来源 + 跟进 + 商机金额，0-100
 *  - ROI：赢单商机归因 − 预算
 */
class MarketingController extends Controller
{
    public function __construct(private MarketingService $marketing) {}

    /** 活动台账 + 汇总 */
    public function index(): View
    {
        $campaigns = MarketingCampaign::with('owner')->orderByDesc('id')->limit(50)->get();
        $summary = [
            'active' => MarketingCampaign::where('status', MarketingCampaign::STATUS_ACTIVE)->count(),
            'queued' => MarketingTouch::where('status', MarketingTouch::STATUS_QUEUED)->count(),
            'revenue' => (float) MarketingCampaign::all()->sum(fn (MarketingCampaign $c) => $c->attributedRevenue()),
        ];

        return view('crm.marketing', [
            'campaigns' => $campaigns,
            'summary' => $summary,
            'channels' => MarketingCampaign::CHANNELS,
        ]);
    }

    /** 新建活动（分群规则：source / status / min_score） */
    public function create(): View
    {
        return view('crm.marketing-form', ['channels' => MarketingCampaign::CHANNELS]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'channel' => ['required', 'in:email,sms,wechat,ad'],
            'budget' => ['nullable', 'numeric', 'min:0'],
            'start_at' => ['nullable', 'date'],
            'end_at' => ['nullable', 'date', 'after_or_equal:start_at'],
            'segment_source' => ['nullable', 'string'],
            'segment_status' => ['nullable', 'in:new,contacted,qualified'],
            'segment_min_score' => ['nullable', 'integer', 'min:0', 'max:100'],
            'remark' => ['nullable', 'string'],
        ]);

        $segmentRule = [];
        foreach (['source' => 'segment_source', 'status' => 'segment_status', 'min_score' => 'segment_min_score'] as $key => $input) {
            if (! empty($data[$input])) {
                $segmentRule[$key] = $data[$input];
            }
        }

        $this->marketing->createCampaign($data + [
            'segment_rule' => $segmentRule ?: null,
            'start_at' => $data['start_at'] ?? null,
            'end_at' => $data['end_at'] ?? null,
        ], auth()->id());

        return back()->with('success', '活动已创建（草稿）');
    }

    /** 活动详情：ROI + 触达队列 */
    public function show(MarketingCampaign $campaign): View
    {
        return view('crm.marketing-show', [
            'campaign' => $campaign->load(['owner', 'touchRecords.lead']),
            'roi' => $campaign->roiMetrics(),
        ]);
    }

    /** 启动活动并分群触达入队 */
    public function start(MarketingCampaign $campaign): RedirectResponse
    {
        $this->marketing->startCampaign($campaign);
        $result = $this->marketing->queueTouches($campaign);

        return back()->with('success', "活动已启动，新入队 {$result['queued']} 条（去重跳过 {$result['skipped']} 条）");
    }

    public function pause(MarketingCampaign $campaign): RedirectResponse
    {
        $this->marketing->pauseCampaign($campaign);

        return back()->with('success', '活动已暂停');
    }

    public function end(MarketingCampaign $campaign): RedirectResponse
    {
        $this->marketing->endCampaign($campaign);

        return back()->with('success', '活动已结束');
    }

    /** 批量重算线索评分 */
    public function rescore(): RedirectResponse
    {
        $n = $this->marketing->rescoreLeads();

        return back()->with('success', "已重算 {$n} 条线索评分");
    }
}
