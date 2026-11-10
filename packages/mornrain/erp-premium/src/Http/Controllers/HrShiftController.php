<?php

namespace Mornrain\ErpPremium\Http\Controllers;

use Mornrain\ErpPremium\Models\HrEmployee;
use Mornrain\ErpPremium\Models\WorkSchedule;
use Mornrain\ErpPremium\Models\WorkShift;
use App\Services\Audit\AuditService;
use Mornrain\ErpPremium\Services\Hr\ShiftService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * 多班次考勤（hr.shift）
 *
 * 班次定义 / 排班管理 / 班次打卡 / 月度统计。
 */
class HrShiftController extends Controller
{
    public function __construct(private ShiftService $service) {}

    // ---------------- 班次定义 ----------------
    public function shifts(Request $request)
    {
        $status = (string) $request->query('status', 'all');

        $list = WorkShift::withCount('schedules')
            ->when($status !== 'all', fn ($b) => $b->where('is_active', $status === 'active'))
            ->orderBy('start_time')
            ->orderBy('id')
            ->get();

        return view('hr.shifts.index', compact('list', 'status'));
    }

    public function shiftCreate()
    {
        return view('hr.shifts.form', ['shift' => new WorkShift(), 'editing' => false]);
    }

    public function shiftStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:40'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'is_cross_day' => ['nullable', 'boolean'],
            'grace_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],
            'color' => ['required', 'in:primary,info,success,warn,danger,muted'],
            'remark' => ['nullable', 'string', 'max:255'],
        ]);

        $shift = $this->service->createShift($request->user(), $data);

        app(AuditService::class)->log('hr.shift_created', "新增班次 {$shift->name}（{$shift->start_time}-{$shift->end_time}）", $shift);

        return redirect()->route('hr.shifts.index')->with('ok', "班次 {$shift->name} 已创建");
    }

    public function shiftEdit(WorkShift $shift)
    {
        return view('hr.shifts.form', ['shift' => $shift, 'editing' => true]);
    }

    public function shiftUpdate(Request $request, WorkShift $shift): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:40'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'is_cross_day' => ['nullable', 'boolean'],
            'grace_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],
            'color' => ['required', 'in:primary,info,success,warn,danger,muted'],
            'remark' => ['nullable', 'string', 'max:255'],
        ]);

        // 编辑时保留 is_active，不因表单未提交而误停用
        $shift->update($data);

        app(AuditService::class)->log('hr.shift_updated', "修改班次 {$shift->name}", $shift);

        return redirect()->route('hr.shifts.index')->with('ok', "班次 {$shift->name} 已保存");
    }

    public function shiftToggle(WorkShift $shift): RedirectResponse
    {
        $this->service->toggleShift($shift);

        app(AuditService::class)->log('hr.shift_toggled', ($shift->is_active ? '启用' : '停用') . "班次 {$shift->name}", $shift);

        return back()->with('ok', "班次 {$shift->name} 已" . ($shift->is_active ? '启用' : '停用'));
    }

    public function shiftDestroy(WorkShift $shift): RedirectResponse
    {
        $name = $shift->name;

        try {
            $this->service->destroyShift($shift);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('hr.shift_deleted', "删除班次 {$name}");

        return back()->with('ok', "班次 {$name} 已删除");
    }

    // ---------------- 排班管理 ----------------
    public function schedules(Request $request)
    {
        $month = (string) $request->query('month', now()->format('Y-m'));
        $empId = (int) $request->query('employee_id', 0);

        $list = WorkSchedule::with(['employee', 'shift', 'creator'])
            ->whereRaw("strftime('%Y-%m', date) = ?", [$month])
            ->when($empId > 0, fn ($q) => $q->where('employee_id', $empId))
            ->orderBy('date')
            ->orderBy('employee_id')
            ->paginate(30)
            ->withQueryString();

        $employees = HrEmployee::where('status', HrEmployee::STATUS_ACTIVE)->orderBy('name')->get(['id', 'name']);
        $shifts = WorkShift::where('is_active', true)->orderBy('start_time')->get(['id', 'name', 'start_time', 'end_time', 'is_cross_day']);

        return view('hr.schedules', compact('list', 'month', 'empId', 'employees', 'shifts'));
    }

    public function schedulesBatch(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee_ids' => ['required', 'array', 'min:1'],
            'employee_ids.*' => ['integer', 'exists:hr_employees,id'],
            'shift_id' => ['required', 'exists:work_shifts,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $result = $this->service->batchSchedule($request->user(), $data);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('hr.schedule_batch', "批量排班：新增 {$result['created']} 条，跳过 {$result['skipped']} 条");

        return back()->with('ok', "排班完成：新增 {$result['created']} 条，跳过重复 {$result['skipped']} 条");
    }

    public function scheduleDestroy(WorkSchedule $schedule): RedirectResponse
    {
        $name = $schedule->employee?->name ?? '员工';
        $date = $schedule->date?->toDateString();
        $shift = $schedule->shift?->name ?? '班次';

        $schedule->delete();

        app(AuditService::class)->log('hr.schedule_deleted', "删除排班 {$name} {$date} {$shift}");

        return back()->with('ok', "已删除 {$name} {$date} 的 {$shift} 排班");
    }

    // ---------------- 班次打卡 ----------------
    public function clock(Request $request)
    {
        $date = (string) $request->query('date', now()->toDateString());

        $schedules = WorkSchedule::with(['employee', 'shift'])
            ->whereDate('date', $date)
            ->orderBy('employee_id')
            ->get();

        // 合并当日打卡记录（含无排班但有记录的兜底展示）
        $attByKey = \Mornrain\ErpPremium\Models\HrAttendance::with('shift')
            ->whereDate('date', $date)
            ->get()
            ->mapWithKeys(fn ($a) => [$a->employee_id . ':' . $a->shift_id => $a]);

        $employees = HrEmployee::where('status', HrEmployee::STATUS_ACTIVE)->orderBy('name')->get(['id', 'name']);
        $shifts = WorkShift::where('is_active', true)->orderBy('start_time')->get(['id', 'name', 'start_time', 'end_time']);

        return view('hr.clock', compact('schedules', 'attByKey', 'date', 'employees', 'shifts'));
    }

    public function clockStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'exists:hr_employees,id'],
            'shift_id' => ['required', 'exists:work_shifts,id'],
            'date' => ['nullable', 'date'],
            'action' => ['required', 'in:in,out'],
            'time' => ['nullable', 'date_format:H:i'],
        ]);

        try {
            $att = $this->service->clock($request->user(), $data);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        $emp = HrEmployee::find($data['employee_id']);
        $shift = WorkShift::find($data['shift_id']);
        $act = $data['action'] === 'in' ? '签到' : '签退';

        app(AuditService::class)->log('hr.attendance_clock', "班次打卡 {$emp?->name} {$shift?->name} {$act}", $att);

        return back()->with('ok', "{$emp?->name} {$act}成功（{$shift?->name}）");
    }

    // ---------------- 月度统计 ----------------
    public function stats(Request $request)
    {
        $month = (string) $request->query('month', now()->format('Y-m'));
        $empId = (int) $request->query('employee_id', 0);

        $rows = $this->service->monthlyStats($month, $empId > 0 ? $empId : null);

        $totals = [
            'expected' => collect($rows)->sum('expected'),
            'checked' => collect($rows)->sum('checked'),
            'late' => collect($rows)->sum('late'),
            'early_leave' => collect($rows)->sum('early_leave'),
            'leave' => collect($rows)->sum('leave'),
            'missed' => collect($rows)->sum('missed'),
            'hours' => round(collect($rows)->sum('hours'), 2),
        ];

        $employees = HrEmployee::where('status', HrEmployee::STATUS_ACTIVE)->orderBy('name')->get(['id', 'name']);

        return view('hr.attendance-stats', compact('rows', 'totals', 'month', 'empId', 'employees'));
    }
}
