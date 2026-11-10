<?php

namespace Mornrain\ErpPremium\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 班次定义（多班次考勤）
 *
 * 支持早班 / 中班 / 晚班 / 夜班等，可跨天、可配置迟到宽限与标准工时。
 */
class WorkShift extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'start_time', 'end_time', 'is_cross_day', 'grace_minutes',
        'work_hours', 'color', 'is_active', 'remark', 'created_by',
    ];

    protected $casts = [
        'is_cross_day' => 'boolean',
        'grace_minutes' => 'integer',
        'work_hours' => 'float',
        'is_active' => 'boolean',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(WorkSchedule::class, 'shift_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(HrAttendance::class, 'shift_id');
    }

    /** 展示时段（跨天显示 +1） */
    public function rangeLabel(): string
    {
        return $this->start_time . ' - ' . $this->end_time . ($this->is_cross_day ? '（跨天）' : '');
    }

    public static function colorTone(string $color): string
    {
        return in_array($color, ['primary', 'info', 'success', 'warn', 'danger', 'muted'], true) ? $color : 'muted';
    }
}
