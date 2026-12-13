<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BomItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['bom_id', 'material_product_id', 'qty_per', 'scrap_rate'];

    protected $casts = [
        'qty_per' => 'decimal:4',
        'scrap_rate' => 'decimal:3',
    ];

    public function material(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'material_product_id');
    }

    public function bom(): BelongsTo
    {
        return $this->belongsTo(Bom::class);
    }
}
