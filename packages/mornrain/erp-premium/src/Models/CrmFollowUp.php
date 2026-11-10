<?php

namespace Mornrain\ErpPremium\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class CrmFollowUp extends Model
{
    use HasFactory;

    public const TYPE_CALL = 'call';
    public const TYPE_VISIT = 'visit';
    public const TYPE_WECHAT = 'wechat';
    public const TYPE_EMAIL = 'email';
    public const TYPE_OTHER = 'other';

    public const TYPES = [
        self::TYPE_CALL => '电话',
        self::TYPE_VISIT => '拜访',
        self::TYPE_WECHAT => '微信',
        self::TYPE_EMAIL => '邮件',
        self::TYPE_OTHER => '其他',
    ];

    protected $fillable = [
        'followable_type', 'followable_id', 'type', 'content', 'next_at', 'user_id',
    ];

    protected $casts = [
        'next_at' => 'datetime',
    ];

    public function followable(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function typeLabel(string $type): string
    {
        return self::TYPES[$type] ?? $type;
    }
}
