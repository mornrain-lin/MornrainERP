<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupplierRfq extends Model
{
    public const STATUS_OPEN = 'open';
    public const STATUS_COMPARED = 'compared';
    public const STATUS_AWARDED = 'awarded';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'rfq_no', 'supplier_id', 'title', 'expected_total', 'status',
        'awarded_rfq_id', 'user_id', 'remark',
    ];

    protected $casts = [
        'expected_total' => 'decimal:2',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SupplierRfqItem::class, 'rfq_id');
    }

    /** 报价总价（明细汇总） */
    public function quotedTotal(): float
    {
        return (float) $this->items->sum(fn ($i) => (float) $i->qty * (float) $i->quoted_price);
    }
}
