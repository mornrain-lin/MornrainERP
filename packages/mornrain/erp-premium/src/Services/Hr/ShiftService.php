<?php

namespace Mornrain\ErpPremium\Services\Hr;

use Mornrain\ErpPremium\Models\HrAttendance;
use Mornrain\ErpPremium\Models\HrEmployee;
use App\Models\User;
use Mornrain\ErpPremium\Models\WorkSchedule;
use Mornrain\ErpPremium\Models\WorkShift;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * 多班次考勤服务
 *
 *  - 班次：定义 / 编辑 / 启停 / 删除
 *  - 排班：按员工 × 日期范围 × 班次批量生成（幂等 upsert，一天可多班次）
 *  - 打卡：按排班班次签到 / 签退，自动判定迟到（宽限）与早退
 *  - 统计：月度按员工聚合（应出勤 / 实到 / 迟到 / 早退 / 缺卡 / 请假 / 实际工时）
 */
class ShiftService
{
    // ---------------- 班次 ----------------

    public function createShift(User $user, array $data): WorkShift
    {
        return WorkShift::create($this->normalizeShiftData($user, $data));
    }

    public function updateShift(WorkShift $shift, array $data): WorkShift
    {
        // 重算标准工时，避免表单未提交 work_hours 导致工时失真
        $payload = $this->normalizeShiftData(null, $data);
        $payload['is_active'] = $shift->is_active;
        $shift->update($payload);

        return $shift;
    }

    public function toggleShift(WorkShift $shift): WorkShift
    {
        $shift->update(['is_active' => ! $shift->is_active]);

        return $shift;
    }

    /** 删除班次：存在排班或打卡记录时禁止删除，避免考勤失真 */
    public function destroyShift(WorkShift $shift): void
    {
        if ($shift->schedules()->exists()) {
            throw new RuntimeException('该班次已被排班引用，请先停用并清理排班');
        }
        if ($shift->attendances()->exists()) {
            throw new RuntimeException('该班次已有考勤记录，不能删除');
        }

        $shift->delete();
    }

    private function normalizeShiftData(?User $user, array $data): array
    {
        $start = Carbon::createFromFormat('H:i', $data['start_time']);
        $end = Carbon::createFromFormat('H:i', $data['end_time']);

        // 跨天：结束时间早于或等于开始时间视为跨天
        $cross = (bool) ($data['is_cross_day'] ?? $end->lessThanOrEqualTo($start));

        // 标准工时：end - start（跨天加 24 小时）
        $minutes = $start->diffInMinutes($end, false);
        if ($cross) {
            $minutes += 24 * 60;
        }
        $hours = round($minutes / 60, 2);

        $payload = [
            'name' => $data['name'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'is_cross_day' => $cross,
            'grace_minutes' => (int) ($data['grace_minutes'] ?? 5),
            'work_hours' => $hours,
            'color' => $data['color'] ?? 'primary',
            'is_active' => true,
            'remark' => $data['remark'] ?? null,
        ];
        if ($user) {
            $payload['created_by'] = $user->id;
        }

        return $payload;
    }

    // ---------------- 排班 ----------------

    /**
     * 批量排班：员工列表 × 日期范围 × 班次，幂等 upsert。
     *
     * @return array{created: int, skipped: int}
     */
    public function batchSchedule(User $user, array $data): array
    {
        $shift = WorkShift::findOrFail($data['shift_id']);
        $employees = HrEmployee::whereIn('id', $data['employee_ids'])
            ->where('status', HrEmployee::STATUS_ACTIVE)
            ->pluck('id');

        if ($employees->isEmpty()) {
            throw new RuntimeException('未选择有效在职员工');
        }

        $start = Carbon::parse($data['start_date']);
        $end = Carbon::parse($data['end_date']);
        if ($end->lt($start)) {
            throw new RuntimeException('结束日期不能早于开始日期');
        }

        $created = 0;
        $skipped = 0;

        DB::transaction(function () use ($user, $employees, $shift, $start, $end, $data, &$created, &$skipped) {
            foreach ($employees as $empId) {
                $date = $start->copy();
                while ($date->lte($end)) {
                    $exists = WorkSchedule::where('employee_id', $empId)
                        ->where('shift_id', $shift->id)
                        ->whereDate('date', $date)
                        ->exists();

                    if ($exists) {
                        $skipped++;
                    } else {
                        WorkSchedule::create([
                            'employee_id' => $empId,
                            'shift_id' => $shift->id,
                            'date' => $date->toDateString(),
                            'note' => $data['note'] ?? null,
                            'created_by' => $user->id,
                        ]);
                        $created++;
                    }

                    $date->addDay();
                }
            }
        });

        return ['created' => $created, 'skipped' => $skipped];
    }

    // ---------------- 打卡 ----------------

    /**
     * 班次打卡：签到 / 签退。
     *  - 签到：记录 check_in，超过班次开始时间 + 宽限分钟判定为迟到（type=late）
     *  - 签退：记录 check_out，早于班次结束时间判定早退（type 保持，remark 标注）
     */
    public function clock(User $user, array $data): HrAttendance
    {
        $employee = HrEmployee::findOrFail($data['employee_id']);
        $shift = WorkShift::findOrFail($data['shift_id']);
        $date = Carbon::parse($data['date'] ?? now()->toDateString())->toDateString();

        if (! $shift->is_active) {
            throw new RuntimeException('该班次已停用，不能打卡');
        }

        // 校验是否存在排班
        $schedule = WorkSchedule::where('employee_id', $employee->id)
            ->where('shift_id', $shift->id)
            ->whereDate('date', $date)
            ->first();
        if (! $schedule) {
            throw new RuntimeException('该员工当日无此班次排班，请先排班');
        }

        $att = HrAttendance::where('employee_id', $employee->id)
            ->whereDate('date', $date)
            ->where('shift_id', $shift->id)
            ->first();

        $clockTime = Carbon::createFromFormat('H:i', $data['time'] ?? now()->format('H:i'));
        $action = $data['action'] ?? 'in';

        if (! $att) {
            $att = HrAttendance::create([
                'employee_id' => $employee->id,
                'date' => $date,
                'shift_id' => $shift->id,
                'type' => HrAttendance::TYPE_PRESENT,
            ]);
        }

        if ($action === 'in') {
            if ($att->check_in) {
                throw new RuntimeException('已签到，请勿重复操作');
            }
            $start = Carbon::createFromFormat('H:i', $shift->start_time)->addMinutes($shift->grace_minutes);
            $type = $clockTime->greaterThan($start) ? HrAttendance::TYPE_LATE : HrAttendance::TYPE_PRESENT;
            $att->update(['check_in' => $clockTime->format('H:i'), 'type' => $type]);
        } else {
            if (! $att->check_in) {
                throw new RuntimeException('尚未签到，不能签退');
            }
            if ($att->check_out) {
                throw new RuntimeException('已签退，请勿重复操作');
            }
            $end = Carbon::createFromFormat('H:i', $shift->end_time);
            if ($shift->is_cross_day) {
                $end->addDay();
            }
            $actualOut = Carbon::createFromFormat('H:i', $clockTime->format('H:i'));
            $remark = $att->remark;
            if ($actualOut->lt($end)) {
                $remark = trim(($remark ? $remark . '；' : '') . '早退 ' . $clockTime->format('H:i') . '（班次至 ' . $shift->end_time . '）');
            }
            $att->update(['check_out' => $clockTime->format('H:i'), 'remark' => $remark ?: null]);
        }

        return $att;
    }

    // ---------------- 统计 ----------------

    /**
     * 月度统计：按员工聚合。
     *
     * @return array<int, array<string, mixed>>
     */
    public function monthlyStats(string $month, ?int $employeeId = null): array
    {
        $monthStart = Carbon::parse($month . '-01')->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        $schedules = WorkSchedule::with(['shift'])
            ->whereBetween('date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->when($employeeId, fn ($q) => $q->where('employee_id', $employeeId))
            ->get()
            ->groupBy('employee_id');

        $attendances = HrAttendance::with(['shift'])
            ->whereBetween('date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->whereNotNull('shift_id')
            ->when($employeeId, fn ($q) => $q->where('employee_id', $employeeId))
            ->get()
            ->groupBy('employee_id');

        $employees = HrEmployee::whereIn('id', $schedules->keys()->merge($attendances->keys())->unique())
            ->orderBy('department')
            ->orderBy('name')
            ->get()
            ->keyBy('id');

        $rows = [];
        foreach ($employees as $empId => $emp) {
            $sched = $schedules->get($empId, collect());
            $atts = $attendances->get($empId, collect());

            $expected = $sched->count();
            $checked = $atts->filter(fn ($a) => $a->check_in !== null)->count();
            $late = $atts->filter(fn ($a) => $a->type === HrAttendance::TYPE_LATE)->count();
            $earlyLeave = $atts->filter(fn ($a) => $a->remark !== null && str_contains($a->remark, '早退'))->count();
            $leave = $atts->filter(fn ($a) => $a->type === HrAttendance::TYPE_LEAVE)->count();
            $missed = max(0, $expected - $checked - $leave); // 有排班但未打卡且未请假

            $workedMinutes = 0;
            foreach ($atts as $a) {
                if (! $a->check_in || ! $a->check_out || ! $a->shift) {
                    continue;
                }
                $in = Carbon::createFromFormat('H:i', $a->check_in);
                $out = Carbon::createFromFormat('H:i', $a->check_out);
                if ($a->shift->is_cross_day && $out->lte($in)) {
                    $out->addDay();
                }
                $workedMinutes += $in->diffInMinutes($out, false);
            }

            $rows[$empId] = [
                'employee' => $emp,
                'expected' => $expected,
                'checked' => $checked,
                'late' => $late,
                'early_leave' => $earlyLeave,
                'leave' => $leave,
                'missed' => $missed,
                'hours' => round($workedMinutes / 60, 2),
            ];
        }

        return array_values($rows);
    }
}
