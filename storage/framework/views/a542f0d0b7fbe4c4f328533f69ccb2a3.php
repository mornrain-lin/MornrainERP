<?php $__env->startSection('title', '工资单详情'); ?>
<?php $__env->startSection('desc', "{$salary->period} · {$salary->employee?->name}"); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn" href="<?php echo e(route('hr.salary.index', ['period' => $salary->period])); ?>">← 返回</a>
<?php $__env->stopSection(); ?>

<?php ($att = $salary->payroll_detail['attendance'] ?? []); ?>
<?php $__env->startSection('content'); ?>
    <div class="row" style="gap:14px">
        <div class="card" style="flex:2">
            <div class="card-head"><h2 class="card-title">工资构成</h2></div>
            <div class="card-body">
                <table class="tbl" style="max-width:520px">
                    <tbody>
                        <tr><td>期间</td><td class="mono"><?php echo e($salary->period); ?></td></tr>
                        <tr><td>员工</td><td><?php echo e($salary->employee?->name); ?>（<?php echo e($salary->employee?->employee_no ?? ''); ?>）</td></tr>
                        <tr><td>基本工资</td><td>¥<?php echo e(number_format($salary->base_salary, 2)); ?></td></tr>
                        <tr><td>奖金</td><td>¥<?php echo e(number_format($salary->bonus, 2)); ?></td></tr>
                        <tr><td><b>应发（gross）</b></td><td><b>¥<?php echo e(number_format($salary->gross_pay, 2)); ?></b></td></tr>
                        <tr><td>社保（个人 养老/医疗/失业）</td><td>- ¥<?php echo e(number_format($salary->social_insurance, 2)); ?></td></tr>
                        <tr><td>公积金（个人）</td><td>- ¥<?php echo e(number_format($salary->housing_fund, 2)); ?></td></tr>
                        <tr><td>个人所得税</td><td>- ¥<?php echo e(number_format($salary->income_tax, 2)); ?></td></tr>
                        <tr><td>考勤扣款</td><td>- ¥<?php echo e(number_format($salary->attendance_deduction, 2)); ?></td></tr>
                        <tr><td>手动扣款</td><td>- ¥<?php echo e(number_format($salary->deductions, 2)); ?></td></tr>
                        <tr><td><b>实发（net）</b></td><td><b>¥<?php echo e(number_format($salary->net_pay, 2)); ?></b></td></tr>
                        <tr><td>状态</td><td><span class="badge badge-<?php echo e($salary->statusTone($salary->status)); ?>"><?php echo e($salary->statusLabel($salary->status)); ?></span><?php if($salary->paid_at): ?><span class="muted" style="margin-left:6px"><?php echo e($salary->paid_at->format('Y-m-d H:i')); ?></span><?php endif; ?></td></tr>
                        <?php if($salary->remark): ?><tr><td>备注</td><td><?php echo e($salary->remark); ?></td></tr><?php endif; ?>
                    </tbody>
                </table>
                <?php if($salary->status === \App\Models\HrSalary::STATUS_DRAFT): ?>
                    <form method="post" action="<?php echo e(route('hr.salary.pay', $salary)); ?>" style="margin-top:14px" onsubmit="return confirm('确认发放该工资单？')">
                        <?php echo csrf_field(); ?>
                        <button class="btn btn-primary" type="submit">确认发放</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
        <div class="card" style="flex:1">
            <div class="card-head"><h2 class="card-title">考勤联动</h2></div>
            <div class="card-body">
                <?php if(empty($att)): ?>
                    <div class="empty"><div class="big">📋</div>无当月考勤记录</div>
                <?php else: ?>
                    <table class="tbl">
                        <tbody>
                            <tr><td>出勤天数</td><td class="mono"><?php echo e($att['present_days'] ?? 0); ?></td></tr>
                            <tr><td>迟到次数</td><td class="mono"><?php echo e($att['late_count'] ?? 0); ?></td></tr>
                            <tr><td>缺勤（含半天折半）</td><td class="mono"><?php echo e($att['absent_days'] ?? 0); ?></td></tr>
                            <tr><td>请假天数</td><td class="mono"><?php echo e($att['leave_days'] ?? 0); ?></td></tr>
                            <tr><td>班次打卡记录</td><td class="mono"><?php echo e($att['shift_records'] ?? 0); ?></td></tr>
                        </tbody>
                    </table>
                <?php endif; ?>
                <div class="muted" style="font-size:12px;margin-top:10px">
                    规则：<?php echo e($salary->payroll_detail['rule'] ?? '默认薪资规则'); ?><br>
                    起征点 ¥<?php echo e(number_format($salary->payroll_detail['tax_threshold'] ?? 5000, 2)); ?> ／ 计薪天数 <?php echo e($salary->payroll_detail['standard_days'] ?? 21.75); ?> ／ 社保率 <?php echo e(number_format(($salary->payroll_detail['social_rate'] ?? 0) * 100, 2)); ?>% ／ 公积金率 <?php echo e(number_format(($salary->payroll_detail['housing_rate'] ?? 0) * 100, 2)); ?>%
                </div>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH G:\ERP源码_M盘\MornrainERP\resources\views/hr/salary/show.blade.php ENDPATH**/ ?>