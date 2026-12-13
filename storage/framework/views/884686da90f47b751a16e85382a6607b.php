<?php $__env->startSection('title', $editing ? '编辑班次' : '新建班次'); ?>
<?php $__env->startSection('desc', '多班次考勤 · 班次定义（支持跨天 / 迟到宽限 / 标准工时）'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn btn-ghost" href="<?php echo e(route('hr.shifts.index')); ?>">返回班次列表</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="card" style="max-width:640px">
        <div class="card-head"><h2 class="card-title"><?php echo e($editing ? '编辑班次' : '新建班次'); ?></h2></div>
        <div class="card-body">
            <form method="post" action="<?php echo e($editing ? route('hr.shifts.update', $shift) : route('hr.shifts.store')); ?>">
                <?php echo csrf_field(); ?>
                <?php if($editing): ?> <?php echo method_field('put'); ?> <?php endif; ?>

                <?php if($errors->any()): ?>
                    <div class="alert alert-danger">
                        <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div><?php echo e($e); ?></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                <?php endif; ?>

                <div class="form-row">
                    <div class="field"><label>班次名称 *</label><input type="text" name="name" value="<?php echo e(old('name', $shift->name)); ?>" placeholder="如：早班 / 中班 / 晚班 / 夜班" required maxlength="40"></div>
                </div>
                <div class="form-row">
                    <div class="field"><label>开始时间 *</label><input type="time" name="start_time" value="<?php echo e(old('start_time', $shift->start_time)); ?>" required></div>
                    <div class="field"><label>结束时间 *</label><input type="time" name="end_time" value="<?php echo e(old('end_time', $shift->end_time)); ?>" required></div>
                </div>
                <div class="form-row">
                    <div class="field"><label>迟到宽限（分钟）</label><input type="number" name="grace_minutes" value="<?php echo e(old('grace_minutes', $shift->grace_minutes ?? 5)); ?>" min="0" max="120"></div>
                    <div class="field"><label>标签色</label>
                        <select name="color">
                            <?php $__currentLoopData = ['primary','info','success','warn','danger','muted']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($c); ?>" <?php if(old('color', $shift->color ?? 'primary')==$c): echo 'selected'; endif; ?>><?php echo e($c); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="field checkbox">
                        <label><input type="checkbox" name="is_cross_day" value="1" <?php if(old('is_cross_day', $shift->is_cross_day)): echo 'checked'; endif; ?>> 结束时间跨次日（夜班）</label>
                    </div>
                </div>
                <div class="form-row">
                    <div class="field"><label>备注</label><input type="text" name="remark" value="<?php echo e(old('remark', $shift->remark)); ?>" maxlength="255"></div>
                </div>

                <div style="margin-top:14px">
                    <button class="btn btn-primary" type="submit"><?php echo e($editing ? '保存修改' : '创建班次'); ?></button>
                </div>
            </form>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH G:\ERP源码_M盘\MornrainERP\resources\views/hr/shifts/form.blade.php ENDPATH**/ ?>