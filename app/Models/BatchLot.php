<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BatchLot extends Model
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_DEPLETED = 'depleted';
    public const STATUS_EXPIRED = 'expired';

    protected $fillable = [
        'batch_no', 'product_id', 'supplier_id', 'purchase_order_id',
        'received_qty', 'remaining_qty', 'production_date', 'expiry_date',
        'status', 'remark',
    ];

    protected $casts = [
        'production_date' => 'date',
        'expiry_date' => 'date',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(BatchMovement::class, 'batch_id');
    }

    /** FEFO 选批：效期近的优先；无批次按生产日期；再按入库先后 */
    public static function fefoPick(int $productId, int $qty): array
    {
        return self::where('product_id', $productId)
            ->where('status', self::STATUS_ACTIVE)
            ->where('remaining_qty', '>=', $qty)
            ->orderByRaw('expiry_date IS NULL')
            ->orderBy('expiry_date')
            ->orderByRaw('production_date IS NULL')
            ->orderBy('production_date')
            ->orderBy('id')
            ->limit(20)->get()
            ->all();
    }
}
