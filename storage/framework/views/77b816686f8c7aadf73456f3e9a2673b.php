<?php $__env->startSection('title', '班次打卡'); ?>
<?php $__env->startSection('desc', '多班次考勤 · 按排班签到 / 签退（自动判定迟到与早退）'); ?>

<?php $__env->startSection('actions'); ?>
    <form method="get" class="filter-bar" style="margin:0">
        <div class="field" style="margin:0"><input type="date" name="date" value="<?php echo e($date); ?>" onchange="this.form.submit()"></div>
    </form>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="card">
        <div class="card-head"><h2 class="card-title">当日打卡（<?php echo e($date); ?>）</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>员工</th><th>班次</th><th>时段</th><th>签到</th><th>签退</th><th>状态</th><th>操作</th></tr></thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $schedules; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php $key = $s->employee_id . ':' . $s->shift_id; $att = $attByKey->get($key); ?>
                        <tr>
                            <td><?php echo e($s->employee?->name ?? '—'); ?></td>
                            <td><span class="badge badge-<?php echo e($s->shift ? \App\Models\WorkShift::colorTone($s->shift->color) : 'muted'); ?>"><?php echo e($s->shift?->name ?? '—'); ?></span></td>
                            <td class="mono nowrap"><?php echo e($s->shift?->start_time); ?> - <?php echo e($s->shift?->end_time); ?><?php if($s->shift?->is_cross_day): ?>（跨天）<?php endif; ?></td>
                            <td class="mono"><?php echo e($att?->check_in ?? '—'); ?></td>
                            <td class="mono"><?php echo e($att?->check_out ?? '—'); ?></td>
                            <td>
                                <?php if(! $att || ! $att->check_in): ?>
                                    <span class="badge badge-warn">未签到</span>
                                <?php elseif(! $att->check_out): ?>
                                    <span class="badge badge-info">已签到</span>
                                <?php else: ?>
                                    <span class="badge badge-<?php echo e(\App\Models\HrAttendance::typeTone($att->type)); ?>"><?php echo e(\App\Models\HrAttendance::typeLabels()[$att->type] ?? $att->type); ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="nowrap">
                                <?php if(! $att || ! $att->check_in): ?>
                                    <form method="post" action="<?php echo e(route('hr.shifts.clock.store')); ?>" style="display:inline">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="employee_id" value="<?php echo e($s->employee_id); ?>">
                                        <input type="hidden" name="shift_id" value="<?php echo e($s->shift_id); ?>">
                                        <input type="hidden" name="date" value="<?php echo e($date); ?>">
                                        <input type="hidden" name="action" value="in">
                                        <button class="btn btn-primary btn-sm" type="submit">签到</button>
                                    </form>
                                <?php elseif(! $att->check_out): ?>
                                    <form method="post" action="<?php echo e(route('hr.shifts.clock.store')); ?>" style="display:inline">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="employee_id" value="<?php echo e($s->employee_id); ?>">
                                        <input type="hidden" name="shift_id" value="<?php echo e($s->shift_id); ?>">
                                        <input type="hidden" name="date" value="<?php echo e($date); ?>">
                                        <input type="hidden" name="action" value="out">
                                        <button class="btn btn-success btn-sm" type="submit">签退</button>
                                    </form>
                                <?php else: ?>
                                    <span class="muted">已完成</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="7"><div class="empty"><div class="big">🕐</div>当日无排班，请先在「排班管理」批量排班</div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH G:\ERP源码_M盘\MornrainERP\resources\views/hr/clock.blade.php ENDPATH**/ ?>