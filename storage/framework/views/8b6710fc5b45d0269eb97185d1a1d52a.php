<?php $__env->startSection('title', '排班管理'); ?>
<?php $__env->startSection('desc', '多班次考勤 · 按员工批量排班（一天支持多班次轮班）'); ?>

<?php $__env->startSection('content'); ?>
    <form method="get" class="filter-bar" style="margin-bottom:14px">
        <div class="field"><label>月份</label><input type="month" name="month" value="<?php echo e($month); ?>" onchange="this.form.submit()"></div>
        <div class="field">
            <label>员工</label>
            <select name="employee_id" onchange="this.form.submit()">
                <option value="0">全部</option>
                <?php $__currentLoopData = $employees; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($e->id); ?>" <?php if($empId==$e->id): echo 'selected'; endif; ?>><?php echo e($e->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
    </form>

    <div class="card" style="margin-bottom:14px">
        <div class="card-head"><h2 class="card-title">批量排班</h2></div>
        <div class="card-body">
            <form method="post" action="<?php echo e(route('hr.shifts.schedules.batch')); ?>" class="form-inline" style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end">
                <?php echo csrf_field(); ?>
                <div class="field">
                    <label>员工（可多选）</label>
                    <select name="employee_ids[]" multiple required size="6" style="min-width:180px">
                        <?php $__currentLoopData = $employees; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($e->id); ?>"><?php echo e($e->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="field"><label>班次</label>
                    <select name="shift_id" required>
                        <?php $__currentLoopData = $shifts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($s->id); ?>"><?php echo e($s->name); ?>（<?php echo e($s->start_time); ?>-<?php echo e($s->end_time); ?><?php if($s->is_cross_day): ?> 跨天<?php endif; ?>）</option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="field"><label>开始日期</label><input type="date" name="start_date" required value="<?php echo e(now()->toDateString()); ?>"></div>
                <div class="field"><label>结束日期</label><input type="date" name="end_date" required value="<?php echo e(now()->toDateString()); ?>"></div>
                <div class="field"><label>备注</label><input type="text" name="note" maxlength="255"></div>
                <button class="btn btn-primary" type="submit">生成排班</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">排班明细（<?php echo e($month); ?>）</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>日期</th><th>员工</th><th>班次</th><th>时段</th><th>备注</th><th>操作</th></tr></thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $list; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="nowrap"><?php echo e($s->date?->format('Y-m-d')); ?></td>
                            <td><?php echo e($s->employee?->name ?? '—'); ?></td>
                            <td><span class="badge badge-<?php echo e($s->shift ? \App\Models\WorkShift::colorTone($s->shift->color) : 'muted'); ?>"><?php echo e($s->shift?->name ?? '—'); ?></span></td>
                            <td class="mono nowrap"><?php echo e($s->shift?->start_time); ?> - <?php echo e($s->shift?->end_time); ?><?php if($s->shift?->is_cross_day): ?>（跨天）<?php endif; ?></td>
                            <td class="muted"><?php echo e($s->note); ?></td>
                            <td class="nowrap">
                                <form method="post" action="<?php echo e(route('hr.shifts.schedules.destroy', $s)); ?>" style="display:inline" onsubmit="return confirm('确认删除该排班？')">
                                    <?php echo csrf_field(); ?> <?php echo method_field('delete'); ?>
                                    <button class="btn btn-ghost btn-sm" type="submit">删除</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="6"><div class="empty"><div class="big">📅</div>本月暂无排班</div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div style="margin-top:12px"><?php echo e($list->links()); ?></div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH G:\ERP源码_M盘\MornrainERP\resources\views/hr/schedules.blade.php ENDPATH**/ ?>