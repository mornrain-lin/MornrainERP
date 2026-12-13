<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GlBalance extends Model
{
    protected $fillable = [
        'account_id', 'period', 'debit_amount', 'credit_amount',
        'begin_balance', 'end_balance', 'closed',
    ];

    protected $casts = [
        'debit_amount' => 'decimal:2',
        'credit_amount' => 'decimal:2',
        'begin_balance' => 'decimal:2',
        'end_balance' => 'decimal:2',
        'closed' => 'boolean',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(GlAccount::class);
    }
}
