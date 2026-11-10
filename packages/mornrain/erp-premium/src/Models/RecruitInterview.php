<?php

namespace Mornrain\ErpPremium\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 招聘面试记录
 *
 * 同一候选人可多轮面试（round 递增），记录面试官 / 时间 / 形式与结果反馈。
 * pass 后将候选人生成下一轮或推进到 offered（见 RecruitService）。
 */
class RecruitInterview extends Model
{
    protected $table = 'hr_recruit_interviews';

    public const RESULT_PENDING = 'pending';
    public const RESULT_PASS = 'pass';
    public const RESULT_FAIL = 'fail';

    protected $fillable = [
        'candidate_id', 'round', 'interviewer', 'scheduled_at',
        'mode', 'result', 'feedback', 'created_by',
    ];

    protected $casts = [
        'round' => 'int',
        'scheduled_at' => 'datetime',
    ];

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(RecruitCandidate::class, 'candidate_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function resultLabel(string $result): string
    {
        return match ($result) {
            self::RESULT_PASS => '通过',
            self::RESULT_FAIL => '未通过',
            default => '待定',
        };
    }

    public static function modeLabel(string $mode): string
    {
        return match ($mode) {
            'video' => '视频面试',
            'phone' => '电话面试',
            default => '现场面试',
        };
    }
}
