<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FxRate extends Model
{
    protected $fillable = ['currency', 'rate_date', 'rate', 'source', 'note'];

    protected $casts = [
        'rate_date' => 'date',
        'rate' => 'decimal:6',
    ];
}
