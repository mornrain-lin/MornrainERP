<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxInvoice extends Model
{
    public const TYPE_OUTPUT = 'output';
    public const TYPE_INPUT = 'input';

    public const STATUS_ISSUED = 'issued';
    public const STATUS_VOID = 'void';

    protected $fillable = [
        'invoice_no', 'invoice_type', 'invoice_category', 'buyer_id', 'buyer_name',
        'buyer_tax_no', 'issue_date', 'amount', 'tax_rate', 'tax_amount', 'total',
        'status', 'related_order_id', 'note', 'issued_by',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'amount' => 'decimal:2',
        'tax_rate' => 'decimal:3',
        'tax_amount' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'buyer_id');
    }
}
