<?php

namespace App\Services\Crm;

use App\Models\CrmLead;
use App\Models\MarketingCampaign;
use App\Models\MarketingTouch;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * 营销自动化
 *
 *  - 活动：draft → active → paused/ended 状态机
 *  - 分群触达：按 segment_rule 圈选线索去重入队，线索回写 campaign_id 供归因
 *  - 线索评分：来源基础分 + 近期跟进 + 商机金额 + 状态，0-100
 *  - ROI：赢单商机金额归因到活动线索，减去预算（见 MarketingCampaign::roiMetrics）
 */
class MarketingService
{
    /** 来源基础分（其余 10） */
    private const SOURCE_SCORE = [
        '展会' => 30, '转介绍' => 25, '广告' => 20, '官网' => 15,
    ];

    public function createCampaign(array $data, ?int $userId = null): MarketingCampaign
    {
        return DB::transaction(function () use ($data, $userId) {
            $campaign = MarketingCampaign::create([
                'name' => $data['name'],
                'channel' => $data['channel'],
                'budget' => $data['budget'] ?? 0,
                'start_at' => $data['start_at'] ?? null,
                'end_at' => $data['end_at'] ?? null,
                'status' => MarketingCampaign::STATUS_DRAFT,
                'owner_id' => $userId,
                'segment_rule' => $data['segment_rule'] ?? null,
                'remark' => $data['remark'] ?? null,
            ]);

            return $campaign->fresh(['owner']);
        });
    }

    public function startCampaign(MarketingCampaign $campaign): MarketingCampaign
    {
        if ($campaign->status === MarketingCampaign::STATUS_ENDED) {
            return $campaign;
        }
        $campaign->update(['status' => MarketingCampaign::STATUS_ACTIVE]);

        return $campaign->fresh();
    }

    public function pauseCampaign(MarketingCampaign $campaign): MarketingCampaign
    {
        if ($campaign->status !== MarketingCampaign::STATUS_ACTIVE) {
            return $campaign;
        }
        $campaign->update(['status' => MarketingCampaign::STATUS_PAUSED]);

        return $campaign->fresh();
    }

    public function endCampaign(MarketingCampaign $campaign): MarketingCampaign
    {
        $campaign->update(['status' => MarketingCampaign::STATUS_ENDED]);

        return $campaign->fresh();
    }

    /**
     * 分群触达：按 segment_rule 圈选线索，已入队过的去重，生成 queued 触达并回写 campaign_id
     *
     * @return array{queued: int, skipped: int}
     */
    public function queueTouches(MarketingCampaign $campaign): array
    {
        $leads = $this->segment($campaign);
        $touchedLeadIds = MarketingTouch::where('campaign_id', $campaign->id)
            ->pluck('lead_id')->filter()->unique()->all();

        $queued = 0;
        $skipped = 0;
        DB::transaction(function () use ($leads, $touchedLeadIds, $campaign, &$queued, &$skipped) {
            foreach ($leads as $lead) {
                if (in_array($lead->id, $touchedLeadIds, true)) {
                    $skipped++;

                    continue;
                }
                MarketingTouch::create([
                    'touch_no' => $this->nextTouchNo(),
                    'campaign_id' => $campaign->id,
                    'lead_id' => $lead->id,
                    'channel' => $campaign->channel,
                    'status' => MarketingTouch::STATUS_QUEUED,
                ]);
                $lead->update(['campaign_id' => $campaign->id]);
                $queued++;
            }
        });

        return ['queued' => $queued, 'skipped' => $skipped];
    }

    /** 分群规则：source（来源等值）/ status（状态等值）/ min_score（评分下限） */
    public function segment(MarketingCampaign $campaign)
    {
        $rule = $campaign->segment_rule ?? [];
        $query = CrmLead::query()->whereNotIn('status', [CrmLead::STATUS_LOST, CrmLead::STATUS_CONVERTED]);
        if (! empty($rule['source'])) {
            $query->where('source', $rule['source']);
        }
        if (! empty($rule['status'])) {
            $query->where('status', $rule['status']);
        }
        if (! empty($rule['min_score'])) {
            $query->where('score', '>=', (int) $rule['min_score']);
        }

        return $query->orderByDesc('score')->get();
    }

    /** 推进触达状态（queued → sent 自动落 sent_at；replied/converted 需真实回执） */
    public function advanceTouch(MarketingTouch $touch, string $status): MarketingTouch
    {
        if ($touch->status === MarketingTouch::STATUS_CONVERTED) {
            return $touch;
        }
        $touch->update([
            'status' => $status,
            'sent_at' => $status === MarketingTouch::STATUS_SENT && ! $touch->sent_at ? now() : $touch->sent_at,
        ]);

        return $touch->fresh();
    }

    /** 批量重算线索评分（来源分 + 30 天内跟进 + 商机金额逼近 + 状态奖励） */
    public function rescoreLeads(): int
    {
        $leads = CrmLead::with(['followUps', 'opportunities'])->get();
        $since = Carbon::now()->subDays(30);

        foreach ($leads as $lead) {
            $score = self::SOURCE_SCORE[$lead->source] ?? 10;
            $recent = $lead->followUps->filter(fn ($f) => $f->created_at >= $since)->count();
            $score += min(20, $recent * 5);
            $oppAmount = (float) $lead->opportunities->sum('amount');
            $score += min(30, (int) ($oppAmount / 100));
            if ($lead->status === CrmLead::STATUS_QUALIFIED) {
                $score += 10;
            }
            $lead->update(['score' => max(0, min(100, (int) $score))]);
        }

        return $leads->count();
    }

    /** 单条线索评分（新建线索时即时打分） */
    public function scoreLead(CrmLead $lead): int
    {
        $score = self::SOURCE_SCORE[$lead->source] ?? 10;
        if ($lead->status === CrmLead::STATUS_QUALIFIED) {
            $score += 10;
        }

        return max(0, min(100, (int) $score));
    }

    protected function nextTouchNo(): string
    {
        $last = MarketingTouch::orderByDesc('touch_no')->value('touch_no');

        return 'MC'.date('Ymd').str_pad((int) substr($last ?? 'MC'.date('Ymd').'0000', -4) + 1, 4, '0', STR_PAD_LEFT);
    }
}
