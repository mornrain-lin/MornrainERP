<?php

namespace Mornrain\ErpPremium\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 商城订单（B2C，人民币口径）
 *
 * 生命周期：pending（待支付）→ paid（已支付）→ shipped（已发货）→ completed（已完成）
 * 取消 / 退款：pending 可直接取消；已支付后可取消（退款回补库存）或退款（refunded）。
 * 营销：discount_amount 记录优惠额（券 / 全场活动取最优，不叠加），coupon_id 记录核销券。
 */
class MallOrder extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID = 'paid';
    public const STATUS_SHIPPED = 'shipped';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_REFUNDED = 'refunded';

    protected $fillable = [
        'order_no', 'user_id', 'contact_name', 'contact_phone', 'address', 'note',
        'total_amount', 'discount_amount', 'coupon_id', 'coupon_name',
        'status', 'payment_method', 'paid_at', 'shipped_at', 'completed_at',
    ];

    protected $casts = [
        'total_amount' => 'float',
        'discount_amount' => 'float',
        'paid_at' => 'datetime',
        'shipped_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public static function nextNo(): string
    {
        return 'MO-' . now()->format('Ymd') . '-' . strtoupper(substr(md5(uniqid()), 0, 4));
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_PENDING => '待支付',
            self::STATUS_PAID => '已支付',
            self::STATUS_SHIPPED => '已发货',
            self::STATUS_COMPLETED => '已完成',
            self::STATUS_CANCELLED => '已取消',
            self::STATUS_REFUNDED => '已退款',
        ];
    }

    public function statusLabel(): string
    {
        return self::statusLabels()[$this->status] ?? $this->status;
    }

    /** 状态配色（对接后台 badge 体系：up=红/positive，down=绿/negative 仅用于金额，这里用中性色） */
    public function statusTone(): string
    {
        return match ($this->status) {
            self::STATUS_PAID => 'success',
            self::STATUS_SHIPPED => 'info',
            self::STATUS_COMPLETED => 'primary',
            self::STATUS_CANCELLED, self::STATUS_REFUNDED => 'muted',
            default => 'warn',
        };
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(MallOrderItem::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(MallReview::class);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }
}
