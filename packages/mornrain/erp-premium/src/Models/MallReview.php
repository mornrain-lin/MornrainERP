<?php

namespace Mornrain\ErpPremium\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 商城商品评价（已完成订单可评，一单一商品一次）
 */
class MallReview extends Model
{
    use HasFactory;

    public const STATUS_VISIBLE = 'visible';
    public const STATUS_HIDDEN = 'hidden';

    protected $table = 'mall_reviews';

    protected $fillable = [
        'mall_product_id', 'user_id', 'order_id', 'rating', 'content', 'images', 'status',
    ];

    protected $casts = [
        'rating' => 'int',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(MallProduct::class, 'mall_product_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(MallOrder::class, 'order_id');
    }

    /** 前台可见评价 */
    public function scopeVisible($query)
    {
        return $query->where('status', self::STATUS_VISIBLE);
    }
}
