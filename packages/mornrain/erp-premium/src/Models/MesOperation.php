<?php

namespace Mornrain\ErpPremium\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MesOperation extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_DOING = 'doing';
    public const STATUS_DONE = 'done';

    protected $fillable = [
        'work_order_id', 'step_no', 'name', 'planned_qty', 'done_qty', 'worker', 'status',
        'started_at', 'finished_at',
    ];

    protected $casts = [
        'step_no' => 'int',
        'planned_qty' => 'int',
        'done_qty' => 'int',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(MesWorkOrder::class, 'work_order_id');
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_PENDING => '未开始',
            self::STATUS_DOING => '进行中',
            self::STATUS_DONE => '已完成',
        ];
    }

    public static function statusTone(string $status): string
    {
        return match ($status) {
            self::STATUS_PENDING => 'muted',
            self::STATUS_DOING => 'info',
            self::STATUS_DONE => 'success',
            default => 'muted',
        };
    }

    /** 完成度百分比 */
    public function donePercent(): int
    {
        if ($this->planned_qty <= 0) {
            return $this->status === self::STATUS_DONE ? 100 : 0;
        }

        return (int) min(100, round($this->done_qty / $this->planned_qty * 100));
    }
}
