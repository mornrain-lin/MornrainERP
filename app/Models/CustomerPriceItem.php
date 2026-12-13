<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerPriceItem extends Model
{
    protected $fillable = [
        'customer_id', 'product_id', 'min_qty', 'price', 'valid_from', 'valid_to', 'is_active',
    ];

    protected $casts = [
        'min_qty' => 'decimal:2',
        'price' => 'decimal:2',
        'valid_from' => 'datetime',
        'valid_to' => 'datetime',
        'is_active' => 'bool',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** 阶梯命中：min_qty ≤ qty 的阶梯中取最高一档 */
    public static function resolve(float $qty, int $customerId, int $productId): ?static
    {
        return static::where('customer_id', $customerId)
            ->where('product_id', $productId)
            ->where('is_active', true)
            ->where('min_qty', '<=', $qty)
            ->get()
            ->sortByDesc('min_qty')
            ->first();
    }
}
