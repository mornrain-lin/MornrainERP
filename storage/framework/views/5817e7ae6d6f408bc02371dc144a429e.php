<?php $__env->startSection('title', '招聘候选人'); ?>
<?php $__env->startSection('desc', '简历登记 · 应聘状态流转 · 面试安排'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn" href="<?php echo e(route('recruit.index')); ?>">看板</a>
    <a class="btn" href="<?php echo e(route('recruit.jobs')); ?>">职位</a>
    <a class="btn btn-primary" href="<?php echo e(route('recruit.candidates.create')); ?>">＋ 登记候选人</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <form method="get" class="filter-bar" style="margin-bottom:14px">
        <div class="field">
            <label>状态</label>
            <select name="status" onchange="this.form.submit()">
                <option value="all" <?php if($status==='all'): echo 'selected'; endif; ?>>全部</option>
                <option value="new" <?php if($status==='new'): echo 'selected'; endif; ?>>新登记</option>
                <option value="interviewing" <?php if($status==='interviewing'): echo 'selected'; endif; ?>>面试中</option>
                <option value="offered" <?php if($status==='offered'): echo 'selected'; endif; ?>>已发 Offer</option>
                <option value="hired" <?php if($status==='hired'): echo 'selected'; endif; ?>>已入职</option>
                <option value="rejected" <?php if($status==='rejected'): echo 'selected'; endif; ?>>已淘汰</option>
            </select>
        </div>
        <div class="field">
            <label>职位</label>
            <select name="job" onchange="this.form.submit()">
                <option value="0">全部</option>
                <?php $__currentLoopData = $jobs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $j): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($j->id); ?>" <?php if($jobId===$j->id): echo 'selected'; endif; ?>><?php echo e($j->job_title); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
    </form>

    <div class="card">
        <div class="card-head"><h2 class="card-title">候选人</h2></div>
        <div class="card-body tight">
            <?php if($list->isEmpty()): ?>
                <div class="empty"><div class="big">👤</div>暂无候选人</div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>姓名</th><th>应聘职位</th><th>电话</th><th>期望薪资</th><th>来源</th><th>状态</th><th></th></tr></thead>
                        <tbody>
                        <?php $__currentLoopData = $list; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr>
                                <td class="strong"><?php echo e($c->name); ?></td>
                                <td><?php echo e($c->job->job_title ?? '—'); ?></td>
                                <td class="mono"><?php echo e($c->phone); ?></td>
                                <td><?php echo e($c->salary_expect > 0 ? '¥'.number_format($c->salary_expect, 0) : '—'); ?></td>
                                <td><?php echo e(\App\Models\RecruitCandidate::sourceLabel($c->source)); ?></td>
                                <td><span class="badge badge-<?php echo e($c->status === 'rejected' ? 'muted' : ($c->status === 'hired' ? 'success' : ($c->status === 'offered' ? 'warning' : 'info'))); ?>"><?php echo e(\App\Models\RecruitCandidate::statusLabel($c->status)); ?></span></td>
                                <td><a class="btn btn-sm" href="<?php echo e(route('recruit.candidates.show', $c)); ?>">详情</a></td>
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

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH G:\ERP源码_M盘\MornrainERP\resources\views/recruit/candidates.blade.php ENDPATH**/ ?>