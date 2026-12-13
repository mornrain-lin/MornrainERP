<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class CrmLead extends Model
{
    use HasFactory;

    public const STATUS_NEW = 'new';
    public const STATUS_CONTACTED = 'contacted';
    public const STATUS_QUALIFIED = 'qualified';
    public const STATUS_LOST = 'lost';
    public const STATUS_CONVERTED = 'converted';

    protected $fillable = [
        'name', 'company', 'phone', 'email', 'source', 'campaign_id', 'status', 'industry',
        'score', 'next_follow_at', 'owner_id', 'remark', 'customer_id',
    ];

    protected $casts = [
        'next_follow_at' => 'datetime',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function followUps(): MorphMany
    {
        return $this->morphMany(CrmFollowUp::class, 'followable');
    }

    public function opportunities(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CrmOpportunity::class, 'lead_id');
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(MarketingCampaign::class, 'campaign_id');
    }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            self::STATUS_NEW => '新线索',
            self::STATUS_CONTACTED => '已接触',
            self::STATUS_QUALIFIED => '已验证',
            self::STATUS_LOST => '已流失',
            self::STATUS_CONVERTED => '已转化',
            default => $status,
        };
    }

    public static function statusTone(string $status): string
    {
        return match ($status) {
            self::STATUS_NEW => 'info',
            self::STATUS_CONTACTED => 'warn',
            self::STATUS_QUALIFIED => 'success',
            self::STATUS_LOST => 'muted',
            self::STATUS_CONVERTED => 'success',
            default => 'muted',
        };
    }
}
