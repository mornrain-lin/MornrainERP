<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CostVariance extends Model
{
    public const TYPE_PRICE = 'price';
    public const TYPE_USAGE = 'usage';
    public const TYPE_QTY = 'qty';

    protected $fillable = [
        'variance_no', 'source_type', 'source_id', 'product_id',
        'variance_type', 'standard_qty', 'actual_qty',
        'standard_price', 'actual_price', 'variance_amount', 'note',
    ];

    protected $casts = [
        'standard_qty' => 'decimal:2',
        'actual_qty' => 'decimal:2',
        'standard_price' => 'decimal:2',
        'actual_price' => 'decimal:2',
        'variance_amount' => 'decimal:2',
    ];

    public function product(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
