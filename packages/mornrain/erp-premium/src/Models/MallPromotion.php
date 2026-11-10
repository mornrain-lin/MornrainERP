<?php

namespace Mornrain\ErpPremium\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * 商城促销活动（全场满减 / 折扣）
 *
 *  - type: full_cut=满减（threshold 满 X 减 value）/ percent_off=折扣（threshold 满 X，value=折数）
 *  - status active/disabled；时间窗内自动应用到下单结算
 */
class MallPromotion extends Model
{
    use HasFactory;

    public const TYPE_FULL_CUT = 'full_cut';
    public const TYPE_PERCENT_OFF = 'percent_off';

    public const STATUS_ACTIVE = 'active';
    public const STATUS_DISABLED = 'disabled';

    protected $table = 'mall_promotions';

    protected $fillable = [
        'name', 'type', 'threshold', 'value', 'starts_at', 'ends_at', 'status', 'description',
    ];

    protected $casts = [
        'threshold' => 'float',
        'value' => 'float',
        'starts_at' => 'date',
        'ends_at' => 'date',
    ];

    public function isExpired(): bool
    {
        if ($this->ends_at && $this->ends_at->lt(now()->toDateString())) {
            return true;
        }

        return false;
    }

    public function isActive(): bool
    {
        if ($this->status !== self::STATUS_ACTIVE || $this->isExpired()) {
            return false;
        }
        if ($this->starts_at && $this->starts_at->gt(now()->toDateString())) {
            return false;
        }

        return true;
    }

    /** 对指定金额的优惠额 */
    public function discountFor(float $amount): float
    {
        $amount = max(0, $amount);
        if ($amount < $this->threshold) {
            return 0;
        }
        if ($this->type === self::TYPE_PERCENT_OFF) {
            return round($amount * (100 - $this->value) / 100, 2);
        }

        return round(min($this->value, $amount), 2);
    }

    public function label(): string
    {
        if ($this->type === self::TYPE_PERCENT_OFF) {
            return "满 ¥{$this->threshold} 享 {$this->value} 折";
        }

        return "满 ¥{$this->threshold} 减 ¥{$this->value}";
    }
}
