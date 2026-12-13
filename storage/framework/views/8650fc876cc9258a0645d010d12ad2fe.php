<?php $__env->startSection('title', '招聘职位'); ?>
<?php $__env->startSection('desc', '发布与维护在招岗位'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn" href="<?php echo e(route('recruit.index')); ?>">看板</a>
    <a class="btn" href="<?php echo e(route('recruit.candidates')); ?>">候选人</a>
    <a class="btn btn-primary" href="<?php echo e(route('recruit.jobs.create')); ?>">＋ 发布职位</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <form method="get" class="filter-bar" style="margin-bottom:14px">
        <div class="field">
            <label>状态</label>
            <select name="status" onchange="this.form.submit()">
                <option value="all" <?php if($status==='all'): echo 'selected'; endif; ?>>全部</option>
                <option value="open" <?php if($status==='open'): echo 'selected'; endif; ?>>招聘中</option>
                <option value="closed" <?php if($status==='closed'): echo 'selected'; endif; ?>>已关闭</option>
            </select>
        </div>
    </form>

    <div class="card">
        <div class="card-head"><h2 class="card-title">在招职位</h2></div>
        <div class="card-body tight">
            <?php if($list->isEmpty()): ?>
                <div class="empty"><div class="big">📢</div>还没有招聘职位</div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>职位</th><th>部门 / 岗位</th><th>招聘人数</th><th>薪资区间</th><th>地点</th><th>候选人</th><th>状态</th><th></th></tr></thead>
                        <tbody>
                        <?php $__currentLoopData = $list; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $job): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr>
                                <td class="strong"><?php echo e($job->job_title); ?></td>
                                <td><?php echo e($job->department ?? '—'); ?> <?php if($job->position): ?> / <?php echo e($job->position); ?> <?php endif; ?></td>
                                <td><?php echo e($job->headcount); ?></td>
                                <td><?php echo e($job->salary_range ?? '—'); ?></td>
                                <td><?php echo e($job->location ?? '—'); ?></td>
                                <td><?php echo e($job->candidates_count); ?></td>
                                <td><span class="badge badge-<?php echo e($job->isOpen() ? 'success' : 'muted'); ?>"><?php echo e(\App\Models\RecruitJob::statusLabel($job->status)); ?></span></td>
                                <td class="nowrap">
                                    <a class="btn btn-sm" href="<?php echo e(route('recruit.jobs.edit', $job)); ?>">编辑</a>
                                    <form method="post" action="<?php echo e(route('recruit.jobs.toggle', $job)); ?>" style="display:inline">
                                        <?php echo csrf_field(); ?>
                                        <button class="btn btn-sm" type="submit"><?php echo e($job->isOpen() ? '关闭' : '开启'); ?></button>
                                    </form>
                                    <form method="post" action="<?php echo e(route('recruit.jobs.destroy', $job)); ?>" style="display:inline" onsubmit="return confirm('确认删除职位「<?php echo e($job->job_title); ?>」？已有候选人时将无法删除。')">
                                        <?php echo csrf_field(); ?> <?php echo method_field('delete'); ?>
                                        <button class="btn btn-sm btn-danger" type="submit">删除</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>
                <div style="margin-top:12px"><?php echo e($list->links()); ?></div>
            <?php endif; ?>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH G:\ERP源码_M盘\MornrainERP\resources\views/recruit/jobs.blade.php ENDPATH**/ ?>