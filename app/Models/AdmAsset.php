<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * ADM 行政资产
 *
 * 状态：idle 闲置 → in_use 在用 →（退库）idle /（送修）repairing /（报废）retired
 *        repairing →（修复）idle
 * 流转全部经 AdmService 并写 adm_asset_logs 留痕。
 */
class AdmAsset extends Model
{
    use HasFactory;

    public const STATUS_IN_USE = 'in_use';
    public const STATUS_IDLE = 'idle';
    public const STATUS_REPAIRING = 'repairing';
    public const STATUS_RETIRED = 'retired';

    public const CATEGORIES = ['电子设备', '办公家具', '车辆', '其他'];

    protected $fillable = [
        'asset_no', 'name', 'category', 'model', 'purchase_date',
        'original_value', 'residual_rate', 'useful_life_months',
        'location', 'custodian_id', 'status', 'remark', 'created_by',
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'original_value' => 'decimal:2',
        'residual_rate' => 'decimal:3',
        'useful_life_months' => 'integer',
    ];

    public function logs(): HasMany
    {
        return $this->hasMany(AdmAssetLog::class, 'asset_id');
    }

    public function custodian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'custodian_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_IN_USE => '在用',
            self::STATUS_IDLE => '闲置',
            self::STATUS_REPAIRING => '维修中',
            self::STATUS_RETIRED => '已报废',
        ];
    }

    public static function statusLabel(string $status): string
    {
        return self::statusLabels()[$status] ?? $status;
    }

    public static function statusTone(string $status): string
    {
        return match ($status) {
            self::STATUS_IN_USE => 'info',
            self::STATUS_IDLE => 'muted',
            self::STATUS_REPAIRING => 'warn',
            self::STATUS_RETIRED => 'danger',
            default => 'muted',
        };
    }

    /** 生成资产编号 FA+Ymd-XXXX */
    public static function nextNo(): string
    {
        return 'FA' . now()->format('Ymd') . '-' . strtoupper(substr(md5(uniqid()), 0, 4));
    }
}
