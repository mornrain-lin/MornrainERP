<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MarketingCampaign extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_PAUSED = 'paused';
    public const STATUS_ENDED = 'ended';

    public const CHANNELS = ['email', 'sms', 'wechat', 'ad'];

    protected $fillable = [
        'name', 'channel', 'budget', 'start_at', 'end_at',
        'status', 'owner_id', 'segment_rule', 'remark',
    ];

    protected $casts = [
        'budget' => 'decimal:2',
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'segment_rule' => 'array',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function touchRecords(): HasMany
    {
        return $this->hasMany(MarketingTouch::class, 'campaign_id');
    }

    public function leads(): HasMany
    {
        return $this->hasMany(CrmLead::class, 'campaign_id');
    }

    /** 归因收入：该活动线索转化的商机赢单金额合计 */
    public function attributedRevenue(): float
    {
        $leadIds = $this->leads->pluck('id')->filter()->all();
        if (! $leadIds) {
            return 0.0;
        }

        return (float) \App\Models\CrmOpportunity::whereIn('lead_id', $leadIds)
            ->where('stage', CrmOpportunity::STAGE_WON)
            ->sum('amount');
    }

    /** ROI 口径：归因收入 − 预算；转化率 = 已转化触达 / 已触达 */
    public function roiMetrics(): array
    {
        $total = $this->touchRecords->count();
        $sent = $this->touchRecords->where('status', '!=', MarketingTouch::STATUS_QUEUED)->count();
        $converted = $this->touchRecords->where('status', MarketingTouch::STATUS_CONVERTED)->count();

        return [
            'budget' => (float) $this->budget,
            'touches' => $total,
            'sent' => $sent,
            'converted' => $converted,
            'conversion_rate' => $sent > 0 ? round($converted / $sent * 100, 1) : 0.0,
            'revenue' => $this->attributedRevenue(),
            'roi' => round($this->attributedRevenue() - (float) $this->budget, 2),
        ];
    }
}
