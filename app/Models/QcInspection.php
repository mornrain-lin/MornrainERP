<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QcInspection extends Model
{
    public const TYPE_IQC = 'iqc';
    public const TYPE_OQC = 'oqc';

    public const RESULT_PENDING = 'pending';
    public const RESULT_PASS = 'pass';
    public const RESULT_FAIL = 'fail';
    public const RESULT_CONDITIONAL = 'conditional';

    public const DISPOSITION_HOLD = 'hold';
    public const DISPOSITION_RELEASE = 'release';
    public const DISPOSITION_RETURN = 'return';
    public const DISPOSITION_CONDITIONAL = 'conditional';

    public const TYPES = [
        self::TYPE_IQC => 'IQC 来料检',
        self::TYPE_OQC => 'OQC 出货检',
    ];

    protected $fillable = [
        'inspection_no', 'type', 'product_id', 'supplier_id', 'purchase_order_id', 'sale_order_id',
        'sample_qty', 'pass_qty', 'fail_qty', 'result', 'disposition',
        'inspector', 'inspected_at', 'user_id', 'remark',
    ];

    protected $casts = [
        'inspected_at' => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(QcInspectionItem::class, 'inspection_id');
    }

    /** 一次合格率（按已检判定单） */
    public static function passRate(): float
    {
        $done = self::whereIn('result', [self::RESULT_PASS, self::RESULT_FAIL])->count();
        if ($done === 0) {
            return 0.0;
        }

        return round(self::where('result', self::RESULT_PASS)->count() / $done * 100, 1);
    }
}
