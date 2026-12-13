<?php $__env->startSection('title', '班次管理'); ?>
<?php $__env->startSection('desc', '多班次考勤 · 班次定义与启停'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn btn-primary" href="<?php echo e(route('hr.shifts.create')); ?>">＋ 新建班次</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <form method="get" class="filter-bar" style="margin-bottom:14px">
        <div class="field">
            <label>状态</label>
            <select name="status" onchange="this.form.submit()">
                <option value="all" <?php if($status=='all'): echo 'selected'; endif; ?>>全部</option>
                <option value="active" <?php if($status=='active'): echo 'selected'; endif; ?>>启用</option>
                <option value="inactive" <?php if($status=='inactive'): echo 'selected'; endif; ?>>停用</option>
            </select>
        </div>
    </form>

    <div class="card">
        <div class="card-head"><h2 class="card-title">班次列表（<?php echo e($list->count()); ?>）</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>班次</th><th>时段</th><th>迟到宽限</th><th>标准工时</th><th>排班数</th><th>状态</th><th>操作</th></tr></thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $list; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td>
                                <span class="badge badge-<?php echo e(\App\Models\WorkShift::colorTone($s->color)); ?>"><?php echo e($s->name); ?></span>
                                <?php if($s->remark): ?><div class="muted" style="font-size:12px"><?php echo e($s->remark); ?></div><?php endif; ?>
                            </td>
                            <td class="mono nowrap"><?php echo e($s->start_time); ?> - <?php echo e($s->end_time); ?><?php if($s->is_cross_day): ?><span class="badge badge-warn" style="margin-left:4px">跨天</span><?php endif; ?></td>
                            <td class="mono"><?php echo e($s->grace_minutes); ?> 分钟</td>
                            <td class="mono"><?php echo e(number_format($s->work_hours, 2)); ?> 小时</td>
                            <td class="mono"><?php echo e($s->schedules_count); ?></td>
                            <td><?php if($s->is_active): ?><span class="badge badge-success">启用</span><?php else: ?><span class="badge badge-muted">停用</span><?php endif; ?></td>
                            <td class="nowrap">
                                <a class="btn btn-ghost btn-sm" href="<?php echo e(route('hr.shifts.edit', $s)); ?>">编辑</a>
                                <form method="post" action="<?php echo e(route('hr.shifts.toggle', $s)); ?>" style="display:inline">
                                    <?php echo csrf_field(); ?>
                                    <button class="btn btn-ghost btn-sm" type="submit"><?php echo e($s->is_active ? '停用' : '启用'); ?></button>
                                </form>
                                <form method="post" action="<?php echo e(route('hr.shifts.destroy', $s)); ?>" style="display:inline" onsubmit="return confirm('确认删除班次「<?php echo e($s->name); ?>」？')">
                                    <?php echo csrf_field(); ?> <?php echo method_field('delete'); ?>
                                    <button class="btn btn-ghost btn-sm" type="submit">删除</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="7"><div class="empty"><div class="big">🕐</div>暂无班次，点击右上角新建</div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/hr/shifts/index.blade.php ENDPATH**/ ?>