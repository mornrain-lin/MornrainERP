<?php

namespace Mornrain\ErpPremium\Services\Hr;

use Mornrain\ErpPremium\Models\HrAttendance;
use Mornrain\ErpPremium\Models\HrEmployee;
use Mornrain\ErpPremium\Models\HrLeave;
use Mornrain\ErpPremium\Models\HrSalary;
use App\Models\User;
use App\Models\WorkflowInstance;
use App\Services\WorkflowService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * 人力资源服务
 *
 *  - 员工档案：入职建档 → 可编辑 → 离职归档
 *  - 考勤：按员工 + 日期 upsert（正常 / 迟到 / 缺勤 / 请假 / 半天）
 *  - 请假：发起即进入审批流（hr.leave），审批结论由 WorkflowService 回调写回
 *  - 薪资：月度结构（基本 + 奖金 - 扣款 = 实发），可发放
 */
class HrService
{
    public function __construct(private WorkflowService $workflows) {}

    public function createEmployee(User $user, array $data): HrEmployee
    {
        return HrEmployee::create($data + [
            'employee_no' => HrEmployee::nextNo(),
            'status' => HrEmployee::STATUS_ACTIVE,
            'created_by' => $user->id,
        ]);
    }

    public function updateEmployee(HrEmployee $emp, array $data): HrEmployee
    {
        $emp->update($data);

        return $emp;
    }

    /** 离职归档：状态置 left，记录离职日期 */
    public function leaveEmployee(HrEmployee $emp, ?string $leaveDate = null): HrEmployee
    {
        if ($emp->status === HrEmployee::STATUS_LEFT) {
            throw new RuntimeException('该员工已离职');
        }

        $emp->update([
            'status' => HrEmployee::STATUS_LEFT,
            'leave_date' => $leaveDate ?? now()->toDateString(),
        ]);

        return $emp;
    }

    /** 考勤打卡 / 批量登记（按员工 + 日期幂等 upsert） */
    public function recordAttendance(array $data): HrAttendance
    {
        $date = \Carbon\Carbon::parse($data['date'])->toDateString();

        $att = HrAttendance::where('employee_id', $data['employee_id'])
            ->whereDate('date', $date)
            ->first();

        $fields = [
            'type' => $data['type'] ?? HrAttendance::TYPE_PRESENT,
            'check_in' => $data['check_in'] ?? null,
            'check_out' => $data['check_out'] ?? null,
            'remark' => $data['remark'] ?? null,
        ];

        if ($att) {
            $att->update($fields);

            return $att;
        }

        return HrAttendance::create(array_merge(
            ['employee_id' => $data['employee_id'], 'date' => $date],
            $fields
        ));
    }

    /** 发起请假：落请假单（待审批）+ 进入审批流 hr.leave */
    public function createLeave(HrEmployee $emp, User $user, array $data): HrLeave
    {
        return DB::transaction(function () use ($emp, $user, $data) {
            $leave = HrLeave::create([
                'employee_id' => $emp->id,
                'type' => $data['type'] ?? HrLeave::TYPE_PERSONAL,
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'] ?? $data['start_date'],
                'days' => $data['days'] ?? 0,
                'reason' => $data['reason'] ?? null,
                'status' => HrLeave::STATUS_PENDING,
            ]);

            $inst = $this->workflows->submit($user, 'hr.leave', [
                '_title' => $emp->name,
                'business_type' => 'hr_leave',
                'business_id' => $leave->id,
                'type' => HrLeave::typeLabel($leave->type),
                'start' => $leave->start_date?->toDateString(),
                'days' => $leave->days,
            ]);

            $leave->update(['workflow_instance_id' => $inst->id]);

            return $leave;
        });
    }

    /** 审批流回调：审批结论写回请假单（引擎不感知业务，仅按 business_type 分发） */
    public function syncFromWorkflow(WorkflowInstance $inst, HrLeave $leave): HrLeave
    {
        if ($leave->status === HrLeave::STATUS_CANCELLED) {
            return $leave;
        }

        $data = match ($inst->status) {
            WorkflowInstance::STATUS_APPROVED => [
                'status' => HrLeave::STATUS_APPROVED,
                'approved_by' => $inst->logs()->where('action', 'approve')->latest()->value('actor_id'),
                'approved_at' => $inst->approved_at ?? now(),
            ],
            WorkflowInstance::STATUS_REJECTED => ['status' => HrLeave::STATUS_REJECTED],
            WorkflowInstance::STATUS_CANCELED => ['status' => HrLeave::STATUS_CANCELLED],
            default => [],
        };

        if ($data && $leave->status !== $data['status']) {
            $leave->update($data);
        }

        return $leave;
    }

    /** 撤回请假（仅待审批可撤回，同步取消流程实例） */
    public function cancelLeave(HrLeave $leave, User $user): HrLeave
    {
        if ($leave->status !== HrLeave::STATUS_PENDING) {
            throw new RuntimeException('仅待审批的请假可撤回');
        }

        return DB::transaction(function () use ($leave, $user) {
            if ($leave->workflowInstance) {
                $this->workflows->cancel($leave->workflowInstance, $user);
            }
            $leave->update(['status' => HrLeave::STATUS_CANCELLED]);

            return $leave;
        });
    }

    /** 生成月度薪资（实发 = 基本 + 奖金 - 扣款） */
    public function createSalary(HrEmployee $emp, array $data): HrSalary
    {
        $base = (float) ($data['base_salary'] ?? 0);
        $bonus = (float) ($data['bonus'] ?? 0);
        $ded = (float) ($data['deductions'] ?? 0);

        return HrSalary::create([
            'employee_id' => $emp->id,
            'period' => $data['period'],
            'base_salary' => $base,
            'bonus' => $bonus,
            'deductions' => $ded,
            'net_pay' => round($base + $bonus - $ded, 2),
            'status' => HrSalary::STATUS_DRAFT,
        ]);
    }

    /** 发放薪资：草稿 → 已发放 */
    public function paySalary(HrSalary $salary): HrSalary
    {
        if ($salary->status === HrSalary::STATUS_PAID) {
            throw new RuntimeException('该薪资已发放');
        }

        $salary->update([
            'status' => HrSalary::STATUS_PAID,
            'paid_at' => now(),
        ]);

        return $salary;
    }
}
