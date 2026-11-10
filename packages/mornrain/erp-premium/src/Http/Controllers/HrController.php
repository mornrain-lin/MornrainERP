<?php

namespace Mornrain\ErpPremium\Http\Controllers;

use Mornrain\ErpPremium\Models\HrAttendance;
use Mornrain\ErpPremium\Models\HrEmployee;
use Mornrain\ErpPremium\Models\HrLeave;
use Mornrain\ErpPremium\Models\HrSalary;
use App\Services\Audit\AuditService;
use Mornrain\ErpPremium\Services\Hr\HrService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * 人力资源（hr.view）
 *
 * 员工档案 / 考勤 / 请假（走审批流）/ 薪资。
 */
class HrController extends Controller
{
    public function __construct(private HrService $service) {}

    // ---------------- 员工档案 ----------------
    public function index(Request $request)
    {
        $status = (string) $request->query('status', 'all');

        $list = HrEmployee::with('creator')
            ->when($status !== 'all', fn ($b) => $b->where('status', $status))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('hr.employees', compact('list', 'status'));
    }

    public function employeeCreate()
    {
        return view('hr.employee-form', ['emp' => new HrEmployee(), 'editing' => false]);
    }

    public function employeeStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'department' => ['nullable', 'string', 'max:60'],
            'position' => ['nullable', 'string', 'max:60'],
            'gender' => ['required', 'in:male,female'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'hire_date' => ['nullable', 'date'],
            'salary' => ['nullable', 'numeric', 'min:0'],
            'bank_account' => ['nullable', 'string', 'max:60'],
            'remark' => ['nullable', 'string', 'max:1000'],
        ]);

        $emp = $this->service->createEmployee($request->user(), $data);

        app(AuditService::class)->log('hr.employee_created', "建档 {$emp->name}（{$emp->employee_no}）", $emp);

        return redirect()->route('hr.employees.show', $emp)->with('ok', "员工 {$emp->name} 已建档");
    }

    public function employeeShow(HrEmployee $employee)
    {
        $employee->load(['creator', 'attendances', 'leaves', 'salaries']);

        return view('hr.employee-show', compact('employee'));
    }

    public function employeeEdit(HrEmployee $employee)
    {
        return view('hr.employee-form', ['emp' => $employee, 'editing' => true]);
    }

    public function employeeUpdate(Request $request, HrEmployee $employee): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'department' => ['nullable', 'string', 'max:60'],
            'position' => ['nullable', 'string', 'max:60'],
            'gender' => ['required', 'in:male,female'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'hire_date' => ['nullable', 'date'],
            'salary' => ['nullable', 'numeric', 'min:0'],
            'bank_account' => ['nullable', 'string', 'max:60'],
            'remark' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->service->updateEmployee($employee, $data);

        app(AuditService::class)->log('hr.employee_updated', "修改档案 {$employee->name}", $employee);

        return redirect()->route('hr.employees.show', $employee)->with('ok', "员工 {$employee->name} 档案已保存");
    }

    public function employeeDestroy(HrEmployee $employee): RedirectResponse
    {
        $name = $employee->name;
        $employee->delete();

        app(AuditService::class)->log('hr.employee_deleted', "删除员工 {$name}");

        return redirect()->route('hr.index')->with('ok', "员工 {$name} 已删除");
    }

    public function employeeLeave(Request $request, HrEmployee $employee): RedirectResponse
    {
        try {
            $this->service->leaveEmployee($employee, $request->input('leave_date'));
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('hr.employee_left', "员工离职 {$employee->name}", $employee);

        return back()->with('ok', "{$employee->name} 已标记为离职");
    }

    // ---------------- 考勤 ----------------
    public function attendances(Request $request)
    {
        $month = (string) $request->query('month', now()->format('Y-m'));
        $empId = (int) $request->query('employee_id', 0);

        $list = HrAttendance::with('employee')
            ->whereRaw("strftime('%Y-%m', date) = ?", [$month])
            ->when($empId > 0, fn ($q) => $q->where('employee_id', $empId))
            ->orderByDesc('date')
            ->paginate(20)
            ->withQueryString();

        $employees = HrEmployee::where('status', HrEmployee::STATUS_ACTIVE)->orderBy('name')->get(['id', 'name']);

        return view('hr.attendances', compact('list', 'month', 'empId', 'employees'));
    }

    public function attendanceStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'exists:hr_employees,id'],
            'date' => ['required', 'date'],
            'type' => ['required', 'in:present,late,absent,leave,half'],
            'check_in' => ['nullable', 'date_format:H:i'],
            'check_out' => ['nullable', 'date_format:H:i'],
            'remark' => ['nullable', 'string', 'max:255'],
        ]);

        $this->service->recordAttendance($data);

        app(AuditService::class)->log('hr.attendance_recorded', "登记考勤 {$data['date']}");

        return back()->with('ok', '考勤已登记');
    }

    // ---------------- 请假 ----------------
    public function leaves(Request $request)
    {
        $status = (string) $request->query('status', 'all');

        $list = HrLeave::with(['employee', 'workflowInstance'])
            ->when($status !== 'all', fn ($b) => $b->where('status', $status))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('hr.leaves', compact('list', 'status'));
    }

    public function leaveCreate()
    {
        $employees = HrEmployee::where('status', HrEmployee::STATUS_ACTIVE)->orderBy('name')->get(['id', 'name']);

        return view('hr.leave-form', ['employees' => $employees]);
    }

    public function leaveStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'exists:hr_employees,id'],
            'type' => ['required', 'in:annual,sick,personal,other'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'days' => ['required', 'numeric', 'min:0.5'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $emp = HrEmployee::findOrFail($data['employee_id']);

        try {
            $leave = $this->service->createLeave($emp, $request->user(), $data);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('hr.leave_created', "发起请假 {$emp->name}（{$leave->days} 天）", $leave);

        return redirect()->route('hr.leaves')->with('ok', "请假申请已提交，进入审批流");
    }

    public function leaveShow(HrLeave $leave)
    {
        $leave->load(['employee', 'approver', 'workflowInstance.logs.actor']);

        return view('hr.leave-show', compact('leave'));
    }

    public function leaveCancel(HrLeave $leave, Request $request): RedirectResponse
    {
        try {
            $this->service->cancelLeave($leave, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('hr.leave_cancelled', "撤回请假 {$leave->employee?->name}");

        return back()->with('ok', '请假已撤回');
    }
}
