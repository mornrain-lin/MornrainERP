<?php $__env->startSection('title', '考勤统计'); ?>
<?php $__env->startSection('desc', '多班次考勤 · 月度班次统计（出勤 / 迟到 / 早退 / 缺卡 / 工时）'); ?>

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

    <div class="kpi-grid" style="margin-bottom:14px">
        <div class="kpi-card"><div class="kpi-label">应出勤班次</div><div class="kpi-value"><?php echo e($totals['expected']); ?></div></div>
        <div class="kpi-card"><div class="kpi-label">实到班次</div><div class="kpi-value"><?php echo e($totals['checked']); ?></div></div>
        <div class="kpi-card"><div class="kpi-label">迟到</div><div class="kpi-value" style="color:#d97706"><?php echo e($totals['late']); ?></div></div>
        <div class="kpi-card"><div class="kpi-label">早退</div><div class="kpi-value" style="color:#d97706"><?php echo e($totals['early_leave']); ?></div></div>
        <div class="kpi-card"><div class="kpi-label">请假班次</div><div class="kpi-value"><?php echo e($totals['leave']); ?></div></div>
        <div class="kpi-card"><div class="kpi-label">缺卡</div><div class="kpi-value" style="color:#dc2626"><?php echo e($totals['missed']); ?></div></div>
        <div class="kpi-card"><div class="kpi-label">实际工时</div><div class="kpi-value"><?php echo e($totals['hours']); ?>h</div></div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">员工班次统计（<?php echo e($month); ?>）</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>员工</th><th>部门</th><th>应出勤</th><th>实到</th><th>迟到</th><th>早退</th><th>请假</th><th>缺卡</th><th>实际工时</th></tr></thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td><?php echo e($r['employee']->name); ?></td>
                            <td class="muted"><?php echo e($r['employee']->department ?? '—'); ?></td>
                            <td class="mono"><?php echo e($r['expected']); ?></td>
                            <td class="mono"><?php echo e($r['checked']); ?></td>
                            <td class="mono" <?php if($r['late']>0): ?> style="color:#d97706"<?php endif; ?>><?php echo e($r['late']); ?></td>
                            <td class="mono" <?php if($r['early_leave']>0): ?> style="color:#d97706"<?php endif; ?>><?php echo e($r['early_leave']); ?></td>
                            <td class="mono"><?php echo e($r['leave']); ?></td>
                            <td class="mono" <?php if($r['missed']>0): ?> style="color:#dc2626"<?php endif; ?>><?php echo e($r['missed']); ?></td>
                            <td class="mono"><?php echo e(number_format($r['hours'], 2)); ?>h</td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="9"><div class="empty"><div class="big">📊</div>该月份暂无排班或打卡数据</div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH G:\ERP源码_M盘\MornrainERP\resources\views/hr/attendance-stats.blade.php ENDPATH**/ ?>