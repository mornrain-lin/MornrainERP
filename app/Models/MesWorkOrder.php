<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MesWorkOrder extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PENDING = 'pending';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    public const PRIORITY_NORMAL = 'normal';
    public const PRIORITY_URGENT = 'urgent';

    protected $fillable = [
        'work_no', 'product_id', 'plan_qty', 'produced_qty', 'status', 'priority',
        'workshop', 'start_at', 'due_at', 'planned_start', 'remark', 'created_by', 'started_at', 'finished_at',
    ];

    protected $casts = [
        'plan_qty' => 'int',
        'produced_qty' => 'int',
        'start_at' => 'date',
        'due_at' => 'date',
        'planned_start' => 'date',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function operations(): HasMany
    {
        return $this->hasMany(MesOperation::class, 'work_order_id')->orderBy('step_no');
    }

    public function materialIssues(): HasMany
    {
        return $this->hasMany(MesMaterialIssue::class, 'work_order_id');
    }

    public function qcRecords(): HasMany
    {
        return $this->hasMany(MesQcRecord::class, 'work_order_id');
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_DRAFT => '草稿',
            self::STATUS_PENDING => '待开工',
            self::STATUS_IN_PROGRESS => '生产中',
            self::STATUS_COMPLETED => '已完成',
            self::STATUS_CANCELLED => '已取消',
        ];
    }

    public static function statusLabel(string $status): string
    {
        return self::statusLabels()[$status] ?? $status;
    }

    public static function statusTone(string $status): string
    {
        return match ($status) {
            self::STATUS_DRAFT => 'muted',
            self::STATUS_PENDING => 'warn',
            self::STATUS_IN_PROGRESS => 'info',
            self::STATUS_COMPLETED => 'success',
            self::STATUS_CANCELLED => 'danger',
            default => 'muted',
        };
    }

    public static function priorityLabel(string $priority): string
    {
        return $priority === self::PRIORITY_URGENT ? '加急' : '常规';
    }

    /** 进度百分比（0-100，无计划量返 0） */
    public function progressPercent(): int
    {
        if ($this->plan_qty <= 0) {
            return 0;
        }

        return (int) min(100, round($this->produced_qty / $this->plan_qty * 100));
    }

    /** 基础信息是否可编辑（仅草稿 / 待开工可改） */
    public function isEditable(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_PENDING], true);
    }

    /** 生成唯一工单号：WO-YYYYMMDD-XXXX */
    public static function nextNo(): string
    {
        return 'WO-' . now()->format('Ymd') . '-' . strtoupper(substr(md5(uniqid()), 0, 4));
    }
}
