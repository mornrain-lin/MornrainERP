<?php $__env->startSection('title', '薪资管理'); ?>
<?php $__env->startSection('desc', '工资单生成 · 个税社保计算 · 与考勤联动 · 发放'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn btn-primary" href="<?php echo e(route('hr.salary.create')); ?>">＋ 生成工资单</a>
    <a class="btn" href="<?php echo e(route('hr.salary.rules')); ?>">⚙ 薪资规则</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <form method="get" class="filter-bar" style="margin-bottom:14px">
        <div class="field">
            <label>期间</label>
            <input type="month" name="period" value="<?php echo e($period); ?>" onchange="this.form.submit()" style="width:170px">
        </div>
        <button class="btn btn-ghost" type="submit">筛选</button>
        <form method="post" action="<?php echo e(route('hr.salary.generate-month')); ?>" style="margin-left:8px" onsubmit="return confirm('将为全部在职员工生成 <?php echo e($period ?: now()->format('Y-m')); ?> 工资单，重复期间自动跳过，确认？')">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="period" value="<?php echo e($period ?: now()->format('Y-m')); ?>">
            <button class="btn" type="submit">批量生成（在职全部）</button>
        </form>
    </form>

    <div class="card">
        <div class="card-head"><h2 class="card-title">工资单</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>期间</th><th>员工</th><th>应发</th><th>社保</th><th>公积金</th><th>个税</th><th>考勤扣款</th><th>实发</th><th>状态</th><th></th></tr></thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $list; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="nowrap mono"><?php echo e($s->period); ?></td>
                            <td><?php echo e($s->employee?->name ?? '—'); ?></td>
                            <td>¥<?php echo e(number_format($s->gross_pay, 2)); ?></td>
                            <td>¥<?php echo e(number_format($s->social_insurance, 2)); ?></td>
                            <td>¥<?php echo e(number_format($s->housing_fund, 2)); ?></td>
                            <td>¥<?php echo e(number_format($s->income_tax, 2)); ?></td>
                            <td>¥<?php echo e(number_format($s->attendance_deduction, 2)); ?></td>
                            <td><b>¥<?php echo e(number_format($s->net_pay, 2)); ?></b></td>
                            <td><span class="badge badge-<?php echo e($s->statusTone($s->status)); ?>"><?php echo e($s->statusLabel($s->status)); ?></span></td>
                            <td class="nowrap">
                                <a class="btn btn-ghost btn-sm" href="<?php echo e(route('hr.salary.show', $s)); ?>">详情</a>
                                <?php if($s->status === \App\Models\HrSalary::STATUS_DRAFT): ?>
                                    <form method="post" action="<?php echo e(route('hr.salary.pay', $s)); ?>" style="display:inline" onsubmit="return confirm('确认发放该工资单？')">
                                        <?php echo csrf_field(); ?>
                                        <button class="btn btn-sm" type="submit">发放</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="10"><div class="empty"><div class="big">💰</div>暂无工资单</div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div style="margin-top:12px"><?php echo e($list->links()); ?></div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/hr/salary/index.blade.php ENDPATH**/ ?>