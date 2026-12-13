<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BatchMovement extends Model
{
    public const TYPE_IN = 'in';
    public const TYPE_OUT = 'out';

    protected $fillable = [
        'batch_id', 'movement_type', 'quantity', 'order_id',
        'reference_id', 'reference_type', 'user_id', 'occurred_at', 'remark',
    ];

    protected $casts = [
        'occurred_at' => 'datetime',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(BatchLot::class, 'batch_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
