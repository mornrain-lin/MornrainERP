<?php

namespace Mornrain\ErpPremium\Http\Controllers;

use Mornrain\ErpPremium\Models\HrEmployee;
use Mornrain\ErpPremium\Models\HrSalary;
use App\Services\Audit\AuditService;
use Mornrain\ErpPremium\Services\Hr\SalaryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * 薪资管理（hr.salary）
 *
 * 工资单生成（与考勤联动、个税社保公积金计算）/ 批量生成 / 工资单详情 / 发放 / 规则配置。
 */
class SalaryController extends Controller
{
    public function __construct(private SalaryService $service) {}

    // ---------------- 工资单列表 ----------------
    public function index(Request $request)
    {
        $period = $request->query('period', '');

        $list = HrSalary::with('employee')
            ->when($period, fn ($b) => $b->where('period', $period))
            ->orderByDesc('period')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('hr.salary.index', compact('list', 'period'));
    }

    // ---------------- 生成工资单 ----------------
    public function create(Request $request)
    {
        $employees = HrEmployee::where('status', HrEmployee::STATUS_ACTIVE)->orderBy('name')->get(['id', 'name', 'salary']);
        $defaultPeriod = $request->query('period', now()->format('Y-m'));

        return view('hr.salary.form', compact('employees', 'defaultPeriod'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'exists:hr_employees,id'],
            'period' => ['required', 'string', 'regex:/^\d{4}-\d{2}$/'],
            'base_salary' => ['required', 'numeric', 'min:0'],
            'bonus' => ['nullable', 'numeric', 'min:0'],
            'deductions' => ['nullable', 'numeric', 'min:0'],
            'remark' => ['nullable', 'string', 'max:500'],
        ]);

        $emp = HrEmployee::findOrFail($data['employee_id']);

        try {
            $salary = $this->service->generateOne($request->user(), $emp, $data['period'], $data);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('hr.salary_created', "生成工资单 {$emp->name} {$salary->period}，实发 ¥{$salary->net_pay}", $salary);

        return redirect()->route('hr.salary.show', $salary)->with('ok', "工资单已生成，实发 ¥{$salary->net_pay}");
    }

    /** 批量生成（在职员工 × 期间） */
    public function generateMonth(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'period' => ['required', 'string', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        $result = $this->service->generateMonth($request->user(), $data['period']);

        app(AuditService::class)->log('hr.salary_batch_generated', "批量生成薪资 {$data['period']}：成功 {$result['created']} / 跳过 {$result['skipped']}", null);

        return redirect()->route('hr.salary.index', ['period' => $data['period']])
            ->with('ok', "{$data['period']} 批量生成完成：成功 {$result['created']} 单、跳过 {$result['skipped']} 单");
    }

    // ---------------- 工资单详情 ----------------
    public function show(HrSalary $salary)
    {
        $salary->load('employee');

        return view('hr.salary.show', compact('salary'));
    }

    // ---------------- 发放 ----------------
    public function pay(HrSalary $salary): RedirectResponse
    {
        try {
            $this->service->paySalary($salary);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('hr.salary_paid', "发放工资单 {$salary->employee->name} {$salary->period}，实发 ¥{$salary->net_pay}", $salary);

        return back()->with('ok', "工资单已发放，实发 ¥{$salary->net_pay}");
    }

    // ---------------- 规则配置 ----------------
    public function rules(Request $request)
    {
        $rule = $this->service->activeRule();

        return view('hr.salary.rules', compact('rule'));
    }

    public function rulesUpdate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'tax_threshold' => ['required', 'numeric', 'min:0'],
            'pension_rate' => ['required', 'numeric', 'min:0', 'max:1'],
            'medical_rate' => ['required', 'numeric', 'min:0', 'max:1'],
            'unemployment_rate' => ['required', 'numeric', 'min:0', 'max:1'],
            'housing_rate' => ['required', 'numeric', 'min:0', 'max:1'],
            'late_deduct' => ['required', 'numeric', 'min:0'],
            'deduct_per_day' => ['required', 'numeric', 'min:0', 'max:10'],
            'cap1' => ['nullable', 'numeric', 'min:0'],
            'rate1' => ['required', 'numeric', 'min:0', 'max:1'],
            'quick1' => ['required', 'numeric', 'min:0'],
            'cap2' => ['nullable', 'numeric', 'min:0'],
            'rate2' => ['required', 'numeric', 'min:0', 'max:1'],
            'quick2' => ['required', 'numeric', 'min:0'],
            'cap3' => ['nullable', 'numeric', 'min:0'],
            'rate3' => ['required', 'numeric', 'min:0', 'max:1'],
            'quick3' => ['required', 'numeric', 'min:0'],
            'cap4' => ['nullable', 'numeric', 'min:0'],
            'rate4' => ['required', 'numeric', 'min:0', 'max:1'],
            'quick4' => ['required', 'numeric', 'min:0'],
            'cap5' => ['nullable', 'numeric', 'min:0'],
            'rate5' => ['required', 'numeric', 'min:0', 'max:1'],
            'quick5' => ['required', 'numeric', 'min:0'],
            'cap6' => ['nullable', 'numeric', 'min:0'],
            'rate6' => ['required', 'numeric', 'min:0', 'max:1'],
            'quick6' => ['required', 'numeric', 'min:0'],
        ]);

        $rule = $this->service->saveRule($request->user(), $data);

        app(AuditService::class)->log('hr.salary_rule_updated', "更新薪资规则 {$rule->name}", $rule);

        return back()->with('ok', '薪资规则已保存');
    }
}
