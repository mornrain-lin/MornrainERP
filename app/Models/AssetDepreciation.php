<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetDepreciation extends Model
{
    protected $fillable = ['asset_id', 'period', 'monthly_amount', 'accumulated', 'net_value'];

    protected $casts = [
        'monthly_amount' => 'decimal:2',
        'accumulated' => 'decimal:2',
        'net_value' => 'decimal:2',
    ];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(AdmAsset::class);
    }
}
