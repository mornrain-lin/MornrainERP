<?php

namespace Mornrain\ErpPremium\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PmTimesheet extends Model
{
    use HasFactory;

    protected $fillable = [
        'task_id', 'user_id', 'work_date', 'hours', 'content',
    ];

    protected $casts = [
        'work_date' => 'date',
        'hours' => 'decimal:1',
    ];

    public function task(): BelongsTo
    {
        return $this->belongsTo(PmTask::class, 'task_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
