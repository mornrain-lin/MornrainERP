<?php

namespace Tests\Feature;

use App\Models\CrmFollowUp;
use App\Models\CrmLead;
use App\Models\CrmOpportunity;
use App\Models\MarketingCampaign;
use App\Models\MarketingTouch;
use App\Models\User;
use App\Services\Crm\CrmService;
use App\Services\Crm\MarketingService;
use App\Services\LicenseService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * 营销自动化回归：活动状态机、分群触达去重、线索评分、ROI 归因
 */
class MarketingAutomationTest extends TestCase
{
    private MarketingService $marketing;
    private CrmService $crm;

    protected function setUp(): void
    {
        parent::setUp();
        LicenseService::activate(LicenseService::generateCode("enterprise"));
        MarketingTouch::query()->delete();
        MarketingCampaign::query()->delete();
        CrmOpportunity::query()->delete();
        CrmFollowUp::query()->delete();
        CrmLead::query()->delete();
        $this->marketing = app(MarketingService::class);
        $this->crm = app(CrmService::class);
    }

    private function lead(string $source = '展会', string $status = 'new'): CrmLead
    {
        return $this->crm->createLead([
            'name' => '线索-'.$source, 'source' => $source, 'status' => $status,
        ]);
    }

    public function test_campaign_lifecycle_state_machine(): void
    {
        $campaign = $this->marketing->createCampaign(['name' => '春促', 'channel' => 'email', 'budget' => 500]);

        $this->assertSame(MarketingCampaign::STATUS_DRAFT, $campaign->status);

        $this->marketing->startCampaign($campaign->fresh());
        $this->assertSame(MarketingCampaign::STATUS_ACTIVE, $campaign->fresh()->status);

        $this->marketing->pauseCampaign($campaign->fresh());
        $this->assertSame(MarketingCampaign::STATUS_PAUSED, $campaign->fresh()->status);

        $this->marketing->endCampaign($campaign->fresh());
        $this->assertSame(MarketingCampaign::STATUS_ENDED, $campaign->fresh()->status);

        // 已结束的活动不可再启动
        $this->marketing->startCampaign($campaign->fresh());
        $this->assertSame(MarketingCampaign::STATUS_ENDED, $campaign->fresh()->status);
    }

    public function test_queue_touches_segment_and_dedupes(): void
    {
        $this->lead('展会');
        $this->lead('官网', 'contacted');
        $this->lead('展会', 'lost'); // 流失线索不进触达

        $campaign = $this->marketing->createCampaign([
            'name' => '展会召回', 'channel' => 'sms',
            'segment_rule' => ['source' => '展会'],
        ]);

        $result = $this->marketing->queueTouches($campaign);
        $this->assertSame(1, $result['queued'], '只圈选展会来源的未流失线索');
        $this->assertSame(0, $result['skipped']);

        // 线索回写 campaign_id 供归因
        $this->assertNotNull(CrmLead::where('source', '展会')->first()->campaign_id);

        // 二次入队去重
        $result = $this->marketing->queueTouches($campaign->fresh());
        $this->assertSame(0, $result['queued']);
        $this->assertSame(1, $result['skipped']);
        $this->assertSame(1, MarketingTouch::count());
    }

    public function test_lead_scoring_formula(): void
    {
        $lead = $this->lead('展会');
        $this->assertSame(30, $lead->score, '展会来源基础分 30');

        $this->crm->updateLeadStatus($lead->fresh(), CrmLead::STATUS_QUALIFIED);
        $this->assertSame(40, $lead->fresh()->score, '已验证 +10');

        $this->lead('其他来源');
        $this->assertSame(10, CrmLead::where('source', '其他来源')->first()->score, '未识别来源兜底 10');
    }

    public function test_rescore_includes_followups_and_opportunities(): void
    {
        $lead = $this->lead('展会');
        CrmFollowUp::create([
            'followable_type' => CrmLead::class, 'followable_id' => $lead->id,
            'type' => CrmFollowUp::TYPE_CALL, 'content' => '电话回访',
        ]);
        $this->crm->createOpportunity([
            'name' => '商机A', 'lead_id' => $lead->id, 'amount' => 10000, 'stage' => 'prospect',
        ]);

        $this->marketing->rescoreLeads();
        // 30（展会）+ 5（1 次跟进）+ 30（商机 10000 元按 /100 计、封顶 30）= 65
        $this->assertSame(65, $lead->fresh()->score);
    }

    public function test_roi_attribution_from_won_opportunities(): void
    {
        $lead = $this->lead('展会');
        $campaign = $this->marketing->createCampaign(['name' => '归因活动', 'channel' => 'ad', 'budget' => 800]);
        $this->marketing->queueTouches($campaign);
        $lead->update(['campaign_id' => $campaign->id]);

        $opp = $this->crm->createOpportunity([
            'name' => '大单', 'lead_id' => $lead->id, 'amount' => 5000, 'stage' => 'prospect',
        ]);
        $this->crm->moveStage($opp->fresh(), CrmOpportunity::STAGE_WON);

        $touch = MarketingTouch::first();
        $this->marketing->advanceTouch($touch, MarketingTouch::STATUS_SENT);
        $this->marketing->advanceTouch($touch, MarketingTouch::STATUS_CONVERTED);

        $campaign->refresh();
        $this->assertSame(5000.0, $campaign->attributedRevenue(), '赢单金额归因到活动线索');
        $roi = $campaign->roiMetrics();
        $this->assertSame(4200.0, $roi['roi'], 'ROI = 5000 − 800');
        $this->assertSame(100.0, $roi['conversion_rate'], '1/1 已送达触达转化');
    }

    public function test_touch_advancement_sets_sent_at(): void
    {
        $lead = $this->lead('展会');
        $campaign = $this->marketing->createCampaign(['name' => '触达流', 'channel' => 'email']);
        $this->marketing->queueTouches($campaign);
        $touch = MarketingTouch::first();

        $this->marketing->advanceTouch($touch, MarketingTouch::STATUS_SENT);
        $touch->refresh();
        $this->assertSame(MarketingTouch::STATUS_SENT, $touch->status);
        $this->assertNotNull($touch->sent_at, '送达自动落时间戳');

        $this->marketing->advanceTouch($touch, MarketingTouch::STATUS_CONVERTED);
        $this->marketing->advanceTouch($touch, MarketingTouch::STATUS_SENT);
        $this->assertSame(MarketingTouch::STATUS_CONVERTED, $touch->fresh()->status, '已转化后不可回退');
    }
}
