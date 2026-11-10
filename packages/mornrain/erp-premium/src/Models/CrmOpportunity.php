<?php

namespace Mornrain\ErpPremium\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class CrmOpportunity extends Model
{
    use HasFactory;

    public const STAGE_PROSPECT = 'prospect';
    public const STAGE_QUALIFIED = 'qualified';
    public const STAGE_PROPOSAL = 'proposal';
    public const STAGE_NEGOTIATION = 'negotiation';
    public const STAGE_WON = 'won';
    public const STAGE_LOST = 'lost';

    /** 商机管道顺序（漏斗用） */
    public const STAGES = [
        self::STAGE_PROSPECT => '初步接触',
        self::STAGE_QUALIFIED => '需求确认',
        self::STAGE_PROPOSAL => '方案报价',
        self::STAGE_NEGOTIATION => '商务谈判',
        self::STAGE_WON => '赢单',
        self::STAGE_LOST => '丢单',
    ];

    protected $fillable = [
        'name', 'customer_id', 'lead_id', 'stage', 'amount', 'probability',
        'expected_close_at', 'owner_id', 'remark',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'probability' => 'integer',
        'expected_close_at' => 'date',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(CrmLead::class, 'lead_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function followUps(): MorphMany
    {
        return $this->morphMany(CrmFollowUp::class, 'followable');
    }

    public static function stageLabel(string $stage): string
    {
        return self::STAGES[$stage] ?? $stage;
    }

    public static function stageTone(string $stage): string
    {
        return match ($stage) {
            self::STAGE_WON => 'success',
            self::STAGE_LOST => 'muted',
            self::STAGE_NEGOTIATION => 'warn',
            default => 'info',
        };
    }
}
