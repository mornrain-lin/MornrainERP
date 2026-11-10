<?php

namespace Mornrain\ErpPremium\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 商城订单明细（落单时从商品快照，促销改价不影响历史订单）
 */
class MallOrderItem extends Model
{
    protected $fillable = [
        'mall_order_id', 'mall_product_id', 'product_id', 'name', 'price', 'qty', 'subtotal',
    ];

    protected $casts = [
        'price' => 'float',
        'qty' => 'int',
        'subtotal' => 'float',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(MallOrder::class);
    }

    public function mallProduct(): BelongsTo
    {
        return $this->belongsTo(MallProduct::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
