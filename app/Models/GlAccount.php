<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GlAccount extends Model
{
    public const CATEGORY_ASSET = 'asset';
    public const CATEGORY_LIABILITY = 'liability';
    public const CATEGORY_EQUITY = 'equity';
    public const CATEGORY_COST = 'cost';
    public const CATEGORY_PROFIT_LOSS = 'profit_loss';

    protected $fillable = ['code', 'name', 'category', 'direction', 'beginning_balance', 'opened_on', 'is_active'];

    protected $casts = [
        'beginning_balance' => 'decimal:2',
        'opened_on' => 'date',
    ];

    public function lines(): HasMany
    {
        return $this->hasMany(VoucherLine::class);
    }

    /** 期末余额（正=余额方向一致，负=反方向） */
    public function balance(string $period): float
    {
        return (float) (GlBalance::where('account_id', $this->id)->where('period', $period)->value('end_balance') ?? 0);
    }
}
