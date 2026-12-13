<?php $__env->startSection('title', '人力资源'); ?>
<?php $__env->startSection('desc', '员工档案 · 考勤 · 请假 · 薪资'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn" href="<?php echo e(route('hr.attendances')); ?>">考勤</a>
    <a class="btn" href="<?php echo e(route('hr.leaves')); ?>">请假</a>
    <a class="btn" href="<?php echo e(route('hr.salary.index')); ?>">薪资</a>
    <a class="btn btn-primary" href="<?php echo e(route('hr.employees.create')); ?>">＋ 新建员工</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <form method="get" class="filter-bar" style="margin-bottom:14px">
        <div class="field">
            <label>状态</label>
            <select name="status" onchange="this.form.submit()">
                <option value="all" <?php if($status==='all'): echo 'selected'; endif; ?>>全部</option>
                <option value="active" <?php if($status==='active'): echo 'selected'; endif; ?>>在职</option>
                <option value="left" <?php if($status==='left'): echo 'selected'; endif; ?>>离职</option>
            </select>
        </div>
    </form>

    <div class="card">
        <div class="card-head"><h2 class="card-title">员工档案</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                        <tr><th>工号</th><th>姓名</th><th>部门</th><th>岗位</th><th>入职</th><th>在职时长</th><th>月薪</th><th>状态</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $list; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $emp): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="mono"><?php echo e($emp->employee_no); ?></td>
                            <td><?php echo e($emp->name); ?></td>
                            <td><?php echo e($emp->department ?? '—'); ?></td>
                            <td><?php echo e($emp->position ?? '—'); ?></td>
                            <td class="nowrap"><?php echo e($emp->hire_date?->format('Y-m-d') ?? '—'); ?></td>
                            <td><?php echo e($emp->tenureYears() !== null ? $emp->tenureYears().' 年' : '—'); ?></td>
                            <td>¥<?php echo e(number_format($emp->salary, 2)); ?></td>
                            <td><span class="badge badge-<?php echo e($emp->status==='left' ? 'muted' : 'success'); ?>"><?php echo e(\App\Models\HrEmployee::statusLabel($emp->status)); ?></span></td>
                            <td class="nowrap"><a class="btn btn-sm" href="<?php echo e(route('hr.employees.show', $emp)); ?>">详情</a></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="9"><div class="empty"><div class="big">👤</div>还没有员工档案</div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div style="margin-top:12px"><?php echo e($list->links()); ?></div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/hr/employees.blade.php ENDPATH**/ ?>