<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Voucher extends Model
{
    public const WORD_GENERAL = '记';
    public const WORD_RECEIPT = '收';
    public const WORD_PAYMENT = '付';
    public const WORD_TRANSFER = '转';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_POSTED = 'posted';
    public const STATUS_VOID = 'void';

    protected $fillable = [
        'voucher_no', 'word', 'voucher_date', 'attachment_count',
        'status', 'posted_by', 'posted_at', 'note',
    ];

    protected $casts = [
        'voucher_date' => 'date',
        'posted_at' => 'datetime',
    ];

    public function lines(): HasMany
    {
        return $this->hasMany(VoucherLine::class)->orderBy('line_no');
    }

    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    /** 借贷合计（试算平衡校验用） */
    public function totals(): array
    {
        $debit = (float) $this->lines()->sum('debit');
        $credit = (float) $this->lines()->sum('credit');

        return ['debit' => $debit, 'credit' => $credit];
    }
}
