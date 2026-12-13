<?php $__env->startSection('title', '生成工资单'); ?>
<?php $__env->startSection('desc', '实发 = 应发 - 社保 - 公积金 - 个税 - 考勤扣款 - 手动扣款'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn" href="<?php echo e(route('hr.salary.index')); ?>">← 返回</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <form method="post" action="<?php echo e(route('hr.salary.store')); ?>">
        <?php echo csrf_field(); ?>
        <div class="card">
            <div class="card-head"><h2 class="card-title">薪资结构</h2></div>
            <div class="card-body">
                <div class="form-row">
                    <div class="field">
                        <label>员工 *</label>
                        <select name="employee_id" required>
                            <option value="">请选择</option>
                            <?php $__currentLoopData = $employees; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($e->id); ?>" <?php if(old('employee_id')==$e->id): echo 'selected'; endif; ?>><?php echo e($e->name); ?>（现薪 ¥<?php echo e(number_format($e->salary,2)); ?>）</option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <div class="field"><label>期间（YYYY-MM）*</label><input type="month" name="period" value="<?php echo e(old('period', $defaultPeriod)); ?>" required></div>
                </div>
                <div class="form-row">
                    <div class="field"><label>基本工资 *</label><input type="number" step="0.01" name="base_salary" min="0" value="<?php echo e(old('base_salary')); ?>" required></div>
                    <div class="field"><label>奖金</label><input type="number" step="0.01" name="bonus" min="0" value="<?php echo e(old('bonus', 0)); ?>"></div>
                    <div class="field"><label>手动扣款</label><input type="number" step="0.01" name="deductions" min="0" value="<?php echo e(old('deductions', 0)); ?>"></div>
                </div>
                <div class="field" style="margin-top:10px"><label>备注</label><textarea name="remark" rows="2" maxlength="500"><?php echo e(old('remark')); ?></textarea></div>
                <div class="muted" style="font-size:12px;margin-top:8px">社保/公积金/个税/考勤扣款按「薪资规则」自动计算；同员工同期间仅可生成一次。</div>
            </div>
        </div>
        <div style="margin-top:14px"><button class="btn btn-primary" type="submit">生成工资单</button></div>
    </form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH G:\ERP源码_M盘\MornrainERP\resources\views/hr/salary/form.blade.php ENDPATH**/ ?>