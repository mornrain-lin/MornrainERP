<?php

namespace Mornrain\ErpPremium\Services\Recruit;

use Mornrain\ErpPremium\Models\HrEmployee;
use Mornrain\ErpPremium\Models\RecruitCandidate;
use Mornrain\ErpPremium\Models\RecruitInterview;
use Mornrain\ErpPremium\Models\RecruitJob;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * 招聘服务
 *
 *  - 职位：发布 / 关闭 / 编辑
 *  - 候选人：登记 / 状态流转 / 淘汰
 *  - 面试：安排 / 更新结果 / 删除
 *  - 入职联动：hired 时创建员工档案（hr_employees），保持招聘 → 人力闭环
 *
 * 候选人状态机：new → interviewing → offered → hired（或 rejected 随时淘汰）；
 * 面试结果 pass 自动推进 interviewing → offered，fail 自动置 rejected。
 */
class RecruitService
{
    // ---------------- 职位 ----------------
    public function createJob(User $user, array $data): RecruitJob
    {
        return RecruitJob::create([
            'job_title' => $data['job_title'],
            'department' => $data['department'] ?? null,
            'position' => $data['position'] ?? null,
            'headcount' => (int) ($data['headcount'] ?? 1),
            'salary_range' => $data['salary_range'] ?? null,
            'location' => $data['location'] ?? null,
            'description' => $data['description'] ?? null,
            'status' => ($data['status'] ?? RecruitJob::STATUS_OPEN) === RecruitJob::STATUS_CLOSED ? RecruitJob::STATUS_CLOSED : RecruitJob::STATUS_OPEN,
            'created_by' => $user->id,
        ]);
    }

    public function updateJob(RecruitJob $job, array $data): RecruitJob
    {
        $job->update($data);

        return $job;
    }

    public function toggleJob(RecruitJob $job): RecruitJob
    {
        $job->update([
            'status' => $job->isOpen() ? RecruitJob::STATUS_CLOSED : RecruitJob::STATUS_OPEN,
        ]);

        return $job;
    }

    public function deleteJob(RecruitJob $job): void
    {
        if ($job->candidates()->exists()) {
            throw new RuntimeException('该职位已有候选人，无法删除');
        }

        $job->delete();
    }

    // ---------------- 候选人 ----------------
    public function createCandidate(User $user, array $data): RecruitCandidate
    {
        $job = RecruitJob::findOrFail($data['job_id']);
        if (! $job->isOpen()) {
            throw new RuntimeException('该职位已关闭，无法登记候选人');
        }

        return RecruitCandidate::create([
            'job_id' => $job->id,
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'gender' => $data['gender'] ?? 'male',
            'source' => $data['source'] ?? 'internal',
            'resume_text' => $data['resume_text'] ?? null,
            'salary_expect' => (float) ($data['salary_expect'] ?? 0),
            'status' => RecruitCandidate::STATUS_NEW,
            'created_by' => $user->id,
        ]);
    }

    public function updateCandidate(RecruitCandidate $candidate, array $data): RecruitCandidate
    {
        $candidate->update($data);

        return $candidate;
    }

    public function deleteCandidate(RecruitCandidate $candidate): void
    {
        if ($candidate->employee_id) {
            throw new RuntimeException('该候选人已入职（存在员工档案），不能删除');
        }

        $candidate->delete();
    }

    public function rejectCandidate(RecruitCandidate $candidate): RecruitCandidate
    {
        if ($candidate->status === RecruitCandidate::STATUS_HIRED) {
            throw new RuntimeException('已入职的候选人不能标记为淘汰');
        }

        $candidate->update(['status' => RecruitCandidate::STATUS_REJECTED]);

        return $candidate;
    }

    /**
     * 面试结果处理：pass 推进到下一轮（offer 后发 offer），fail 淘汰
     */
    public function applyInterviewResult(RecruitInterview $interview): RecruitInterview
    {
        $candidate = $interview->candidate;

        if ($interview->result === RecruitInterview::RESULT_FAIL) {
            $candidate->update(['status' => RecruitCandidate::STATUS_REJECTED]);
        } elseif ($interview->result === RecruitInterview::RESULT_PASS) {
            // 面试通过：若已有任何面试通过记录则视为发 Offer，否则进入面试中
            $passedCount = $candidate->interviews()->where('result', RecruitInterview::RESULT_PASS)->count();
            $candidate->update([
                'status' => $passedCount > 0 ? RecruitCandidate::STATUS_OFFERED : RecruitCandidate::STATUS_INTERVIEWING,
            ]);
        }

        return $interview;
    }

    // ---------------- 面试 ----------------
    public function createInterview(User $user, RecruitCandidate $candidate, array $data): RecruitInterview
    {
        $nextRound = (int) $candidate->interviews()->max('round') + 1;

        return RecruitInterview::create([
            'candidate_id' => $candidate->id,
            'round' => $data['round'] ?? $nextRound,
            'interviewer' => $data['interviewer'] ?? null,
            'scheduled_at' => $data['scheduled_at'] ?? null,
            'mode' => $data['mode'] ?? 'onsite',
            'result' => RecruitInterview::RESULT_PENDING,
            'feedback' => $data['feedback'] ?? null,
            'created_by' => $user->id,
        ]);
    }

    public function updateInterview(RecruitInterview $interview, array $data): RecruitInterview
    {
        $interview->update($data);

        return $interview;
    }

    public function deleteInterview(RecruitInterview $interview): void
    {
        $interview->delete();
    }

    /**
     * 入职联动：候选人状态置 hired，创建员工档案（hr_employees）
     */
    public function hire(RecruitCandidate $candidate): HrEmployee
    {
        if ($candidate->employee_id) {
            throw new RuntimeException('该候选人已创建过员工档案');
        }
        if ($candidate->status === RecruitCandidate::STATUS_REJECTED) {
            throw new RuntimeException('已淘汰的候选人不能办理入职');
        }

        return DB::transaction(function () use ($candidate) {
            $job = $candidate->job;

            $employee = HrEmployee::create([
                'employee_no' => HrEmployee::nextNo(),
                'name' => $candidate->name,
                'gender' => $candidate->gender,
                'phone' => $candidate->phone,
                'email' => $candidate->email,
                'department' => $job?->department,
                'position' => $job?->position ?? $job?->job_title,
                'hire_date' => now()->toDateString(),
                'status' => HrEmployee::STATUS_ACTIVE,
                'salary' => $candidate->salary_expect,
                'remark' => '由招聘模块入职（' . $job?->job_title . '）',
                'created_by' => auth()->id() ?? 1,
            ]);

            $candidate->update([
                'status' => RecruitCandidate::STATUS_HIRED,
                'employee_id' => $employee->id,
            ]);

            return $employee;
        });
    }
}
