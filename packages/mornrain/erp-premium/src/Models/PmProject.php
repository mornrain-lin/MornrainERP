<?php

namespace Mornrain\ErpPremium\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * PM 项目
 *
 * 状态：active 进行中 → paused 已暂停 / completed 已完成 → archived 已归档
 * 进度由任务完成度自动推导（PmService::recalcProgress）。
 */
class PmProject extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_PAUSED = 'paused';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_ARCHIVED = 'archived';

    public const PRIORITY_LOW = 'low';
    public const PRIORITY_NORMAL = 'normal';
    public const PRIORITY_HIGH = 'high';

    protected $fillable = [
        'code', 'name', 'customer_id', 'owner_id', 'status', 'priority',
        'start_date', 'due_date', 'budget', 'progress', 'remark', 'created_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'due_date' => 'date',
        'budget' => 'decimal:2',
        'progress' => 'integer',
    ];

    public function tasks(): HasMany
    {
        return $this->hasMany(PmTask::class, 'project_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_ACTIVE => '进行中',
            self::STATUS_PAUSED => '已暂停',
            self::STATUS_COMPLETED => '已完成',
            self::STATUS_ARCHIVED => '已归档',
        ];
    }

    public static function statusLabel(string $status): string
    {
        return self::statusLabels()[$status] ?? $status;
    }

    public static function statusTone(string $status): string
    {
        return match ($status) {
            self::STATUS_ACTIVE => 'info',
            self::STATUS_PAUSED => 'warn',
            self::STATUS_COMPLETED => 'success',
            self::STATUS_ARCHIVED => 'muted',
            default => 'muted',
        };
    }

    public static function priorityLabels(): array
    {
        return [
            self::PRIORITY_LOW => '低',
            self::PRIORITY_NORMAL => '普通',
            self::PRIORITY_HIGH => '高',
        ];
    }

    /** 生成项目编号 PJ+Ymd-XXXX */
    public static function nextCode(): string
    {
        return 'PJ' . now()->format('Ymd') . '-' . strtoupper(substr(md5(uniqid()), 0, 4));
    }
}
