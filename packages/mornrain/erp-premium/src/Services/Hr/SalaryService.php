<?php

namespace Mornrain\ErpPremium\Services\Hr;

use Mornrain\ErpPremium\Models\HrAttendance;
use Mornrain\ErpPremium\Models\HrEmployee;
use Mornrain\ErpPremium\Models\HrLeave;
use Mornrain\ErpPremium\Models\HrSalary;
use Mornrain\ErpPremium\Models\SalaryRule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * 薪资服务
 *
 *  - 规则：个税起征点 + 月度累进税率表、社保（养老/医疗/失业）与公积金个人比例、考勤扣款规则
 *  - 生成：实发 = 基本 + 奖金（应发）- 社保 - 公积金 - 个税 - 考勤扣款 - 手动扣款
 *  - 联动：当月考勤出勤/迟到/缺勤/请假汇总参与扣款计算，工资单明细快照留档
 *  - 发放：草稿 → 已发放（不可重复）
 */
class SalaryService
{
    private const STANDARD_DAYS = 21.75; // 月计薪天数

    /** 默认月度累进税率表（工资薪金所得） */
    public static function defaultTaxBrackets(): array
    {
        return [
            ['cap' => 3000, 'rate' => 0.03, 'quick' => 0],
            ['cap' => 12000, 'rate' => 0.10, 'quick' => 210],
            ['cap' => 25000, 'rate' => 0.20, 'quick' => 1410],
            ['cap' => 35000, 'rate' => 0.25, 'quick' => 2660],
            ['cap' => 55000, 'rate' => 0.30, 'quick' => 4410],
            ['cap' => 80000, 'rate' => 0.35, 'quick' => 7160],
            ['cap' => null, 'rate' => 0.45, 'quick' => 15160],
        ];
    }

    /** 当前生效薪资规则；无则创建默认 */
    public function activeRule(): SalaryRule
    {
        $rule = SalaryRule::where('is_active', true)->latest('id')->first();
        if ($rule) {
            return $rule;
        }

        $admin = User::orderBy('id')->first();
        return SalaryRule::create([
            'name' => '默认薪资规则',
            'tax_threshold' => 5000,
            'pension_rate' => 0.08,
            'medical_rate' => 0.02,
            'unemployment_rate' => 0.005,
            'housing_rate' => 0.07,
            'late_deduct' => 50,
            'deduct_per_day' => 1.00,
            'tax_brackets' => self::defaultTaxBrackets(),
            'is_active' => true,
            'created_by' => $admin?->id ?? 1,
        ]);
    }

    /** 保存规则（单行生效） */
    public function saveRule(User $user, array $data): SalaryRule
    {
        $rule = SalaryRule::where('is_active', true)->latest('id')->first()
            ?? new SalaryRule(['is_active' => true]);

        $brackets = [];
        foreach (['cap1', 'cap2', 'cap3', 'cap4', 'cap5', 'cap6'] as $i => $key) {
            $raw = $data[$key] ?? null;
            $cap = ($raw === null || $raw === '') ? null : (float) $raw;
            if ($i !== 5 && $cap === null) {
                continue; // 中间档为空则跳过；最高档（第 6 档）无上限必须保留
            }
            $brackets[] = [
                'cap' => $cap,
                'rate' => (float) ($data["rate" . ($i + 1)] ?? 0),
                'quick' => (float) ($data["quick" . ($i + 1)] ?? 0),
            ];
        }
        // 兜底：至少保留最大档（45%/15160）
        if (empty($brackets)) {
            $brackets = self::defaultTaxBrackets();
        }

        $rule->fill([
            'name' => $data['name'] ?? '默认薪资规则',
            'tax_threshold' => (float) ($data['tax_threshold'] ?? 5000),
            'pension_rate' => (float) ($data['pension_rate'] ?? 0.08),
            'medical_rate' => (float) ($data['medical_rate'] ?? 0.02),
            'unemployment_rate' => (float) ($data['unemployment_rate'] ?? 0.005),
            'housing_rate' => (float) ($data['housing_rate'] ?? 0.07),
            'late_deduct' => (float) ($data['late_deduct'] ?? 50),
            'deduct_per_day' => (float) ($data['deduct_per_day'] ?? 1.00),
            'tax_brackets' => $brackets,
            'created_by' => $user->id,
        ])->save();

        return $rule;
    }

    /**
     * 生成单个员工薪资单（唯一 employee+period）
     *
     * @throws RuntimeException 已存在或员工非在职
     */
    public function generateOne(User $user, HrEmployee $emp, string $period, array $manual = []): HrSalary
    {
        if (HrSalary::where('employee_id', $emp->id)->where('period', $period)->exists()) {
            throw new RuntimeException("{$emp->name} {$period} 薪资单已存在");
        }

        $rule = $this->activeRule();
        $base = (float) ($manual['base_salary'] ?? $emp->salary ?? 0);
        $bonus = (float) ($manual['bonus'] ?? 0);
        $manualDed = (float) ($manual['deductions'] ?? 0);

        $gross = round($base + $bonus, 2);
        $social = round($base * $rule->socialRate(), 2);
        $fund = round($base * $rule->housing_rate, 2);

        // 考勤联动汇总
        $att = $this->attendanceSummary($emp, $period);
        $daySalary = $base / self::STANDARD_DAYS;
        $attendanceDed = round(
            $att['absent_days'] * $daySalary * $rule->deduct_per_day
            + $att['late_count'] * $rule->late_deduct,
            2
        );

        // 个税：应纳税所得 = 应发 - 社保 - 公积金 - 起征点（下限 0）
        $taxable = max(0, $gross - $social - $fund - $rule->tax_threshold);
        $tax = round($this->calcTax($taxable, $rule), 2);

        $net = round($gross - $social - $fund - $tax - $attendanceDed - $manualDed, 2);

        return HrSalary::create([
            'employee_id' => $emp->id,
            'period' => $period,
            'base_salary' => $base,
            'bonus' => $bonus,
            'gross_pay' => $gross,
            'social_insurance' => $social,
            'housing_fund' => $fund,
            'income_tax' => $tax,
            'attendance_deduction' => $attendanceDed,
            'deductions' => $manualDed,
            'net_pay' => $net,
            'status' => HrSalary::STATUS_DRAFT,
            'payroll_detail' => [
                'rule' => $rule->name,
                'tax_threshold' => $rule->tax_threshold,
                'social_rate' => $rule->socialRate(),
                'housing_rate' => $rule->housing_rate,
                'standard_days' => self::STANDARD_DAYS,
                'attendance' => $att,
                'taxable' => round($taxable, 2),
            ],
            'remark' => $manual['remark'] ?? null,
        ]);
    }

    /**
     * 批量生成本月所有在职员工薪资单
     *
     * @return array{created: int, skipped: int, details: array}
     */
    public function generateMonth(User $user, string $period): array
    {
        $employees = HrEmployee::where('status', HrEmployee::STATUS_ACTIVE)->orderBy('name')->get();

        $created = 0;
        $skipped = 0;
        $details = [];
        foreach ($employees as $emp) {
            try {
                $salary = $this->generateOne($user, $emp, $period);
                $created++;
                $details[] = "{$emp->name} ¥{$salary->net_pay}";
            } catch (RuntimeException $e) {
                $skipped++;
                $details[] = "{$emp->name}（{$e->getMessage()}）";
            }
        }

        return compact('created', 'skipped', 'details');
    }

    /** 发放薪资 */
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

    /** 月度累进个税：按档匹配（应纳税所得 ≤ 档上限即适用该档），超出全部档用最高档 */
    private function calcTax(float $taxable, SalaryRule $rule): float
    {
        $brackets = $rule->tax_brackets;
        foreach ($brackets as $b) {
            $cap = isset($b['cap']) ? (float) $b['cap'] : null;
            if ($cap === null || $taxable <= $cap) {
                return max(0, $taxable * (float) $b['rate'] - (float) $b['quick']);
            }
        }

        $last = end($brackets);
        return max(0, $taxable * (float) $last['rate'] - (float) $last['quick']);
    }

    /** 当月考勤汇总：出勤天数 / 迟到次数 / 缺勤（含半天折半）/ 请假天数 / 班次数 */
    private function attendanceSummary(HrEmployee $emp, string $period): array
    {
        $start = Carbon::createFromFormat('Y-m', $period)->startOfMonth();
        $end = (clone $start)->endOfMonth();

        $records = HrAttendance::where('employee_id', $emp->id)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->get();

        $present = 0;
        $late = 0;
        $absent = 0;
        foreach ($records as $r) {
            if (in_array($r->type, [HrAttendance::TYPE_PRESENT, HrAttendance::TYPE_LATE], true)) {
                $present++;
            }
            if ($r->type === HrAttendance::TYPE_LATE) {
                $late++;
            }
            if ($r->type === HrAttendance::TYPE_ABSENT) {
                $absent++;
            }
            if ($r->type === HrAttendance::TYPE_HALF) {
                $absent += 0.5;
            }
        }

        $leaveDays = (float) HrLeave::where('employee_id', $emp->id)
            ->where('status', HrLeave::STATUS_APPROVED)
            ->whereBetween('start_date', [$start->toDateString(), $end->toDateString()])
            ->sum('days');

        return [
            'present_days' => $present,
            'late_count' => $late,
            'absent_days' => round($absent, 1),
            'leave_days' => $leaveDays,
            'shift_records' => $records->count(),
        ];
    }
}
