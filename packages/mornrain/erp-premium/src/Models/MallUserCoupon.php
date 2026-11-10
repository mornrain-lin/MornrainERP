<?php

namespace Mornrain\ErpPremium\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 用户领取的优惠券
 *
 *  status: available（可用） / used（已核销） / expired（过期）
 */
class MallUserCoupon extends Model
{
    use HasFactory;

    public const STATUS_AVAILABLE = 'available';
    public const STATUS_USED = 'used';
    public const STATUS_EXPIRED = 'expired';

    protected $table = 'mall_user_coupons';

    protected $fillable = [
        'user_id', 'coupon_id', 'order_id', 'claimed_at', 'used_at', 'status',
    ];

    protected $casts = [
        'claimed_at' => 'datetime',
        'used_at' => 'datetime',
    ];

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(MallCoupon::class, 'coupon_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(MallOrder::class, 'order_id');
    }

    /** 是否可用（含模板有效期检查） */
    public function isUsable(): bool
    {
        if ($this->status !== self::STATUS_AVAILABLE) {
            return false;
        }
        if (! $this->coupon || $this->coupon->isExpired() || $this->coupon->status !== MallCoupon::STATUS_ACTIVE) {
            return false;
        }

        return true;
    }
}
