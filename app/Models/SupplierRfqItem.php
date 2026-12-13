<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierRfqItem extends Model
{
    protected $fillable = [
        'rfq_id', 'product_id', 'qty', 'quoted_price', 'delivery_days', 'remark',
    ];

    protected $casts = [
        'qty' => 'decimal:2',
        'quoted_price' => 'decimal:2',
    ];

    public function rfq(): BelongsTo
    {
        return $this->belongsTo(SupplierRfq::class, 'rfq_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
