<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentSchedule extends Model
{
    public const DIRECTION_PAY = 'pay';
    public const DIRECTION_COLLECT = 'collect';

    public const STATUS_PLANNED = 'planned';
    public const STATUS_PAID = 'paid';
    public const STATUS_OVERDUE = 'overdue';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'schedule_no', 'counterparty_type', 'counterparty_id', 'customer_id',
        'reference_no', 'direction', 'amount', 'due_date', 'status',
        'settled_at', 'user_id', 'remark',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'due_date' => 'date',
        'settled_at' => 'datetime',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'counterparty_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** 是否逾期（未结清且超过应清日） */
    public function isOverdue(): bool
    {
        return $this->status === self::STATUS_PLANNED && $this->due_date && $this->due_date->isPast();
    }
}
