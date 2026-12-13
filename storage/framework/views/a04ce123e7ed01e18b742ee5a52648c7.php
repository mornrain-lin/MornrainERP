<?php $__env->startSection('title', '招聘管理'); ?>
<?php $__env->startSection('desc', '职位发布 · 候选人 · 面试安排 · 入职联动'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn" href="<?php echo e(route('recruit.jobs')); ?>">职位</a>
    <a class="btn" href="<?php echo e(route('recruit.candidates')); ?>">候选人</a>
    <a class="btn btn-primary" href="<?php echo e(route('recruit.jobs.create')); ?>">＋ 发布职位</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="kpi-grid">
        <div class="kpi"><div class="kpi-label">招聘中职位</div><div class="kpi-value"><?php echo e($openJobs); ?></div><div class="kpi-foot">当前开放岗位</div></div>
        <div class="kpi"><div class="kpi-label">候选人总数</div><div class="kpi-value"><?php echo e($candidates); ?></div><div class="kpi-foot">简历库累计</div></div>
        <div class="kpi"><div class="kpi-label">面试中</div><div class="kpi-value"><?php echo e($interviewing); ?></div><div class="kpi-foot">正在面试流程</div></div>
        <div class="kpi"><div class="kpi-label">已发 Offer</div><div class="kpi-value"><?php echo e($offered); ?></div><div class="kpi-foot">待入职确认</div></div>
        <div class="kpi"><div class="kpi-label">已入职</div><div class="kpi-value"><?php echo e($hired); ?></div><div class="kpi-foot">入职联动员工</div></div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">即将进行的面试</h2></div>
        <div class="card-body tight">
            <?php if($upcoming->isEmpty()): ?>
                <div class="empty"><div class="big">📅</div>暂无排期面试</div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>候选人</th><th>职位</th><th>面试官</th><th>时间</th><th>形式</th><th></th></tr></thead>
                        <tbody>
                        <?php $__currentLoopData = $upcoming; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $iv): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr>
                                <td><?php echo e($iv->candidate->name); ?></td>
                                <td><?php echo e($iv->candidate->job->job_title ?? '—'); ?></td>
                                <td><?php echo e($iv->interviewer ?? '—'); ?></td>
                                <td class="nowrap"><?php echo e($iv->scheduled_at?->format('Y-m-d H:i') ?? '—'); ?></td>
                                <td><?php echo e(\App\Models\RecruitInterview::modeLabel($iv->mode)); ?></td>
                                <td><a class="btn btn-sm" href="<?php echo e(route('recruit.candidates.show', $iv->candidate)); ?>">处理</a></td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">最近候选人</h2></div>
        <div class="card-body tight">
            <?php if($recent->isEmpty()): ?>
                <div class="empty"><div class="big">👤</div>暂无候选人，去 <a href="<?php echo e(route('recruit.candidates.create')); ?>">登记候选人</a></div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>姓名</th><th>应聘职位</th><th>电话</th><th>来源</th><th>状态</th><th></th></tr></thead>
                        <tbody>
                        <?php $__currentLoopData = $recent; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr>
                                <td><?php echo e($c->name); ?></td>
                                <td><?php echo e($c->job->job_title ?? '—'); ?></td>
                                <td class="mono"><?php echo e($c->phone); ?></td>
                                <td><?php echo e(\App\Models\RecruitCandidate::sourceLabel($c->source)); ?></td>
                                <td><span class="badge badge-<?php echo e($c->status === 'rejected' ? 'muted' : ($c->status === 'hired' ? 'success' : 'info')); ?>"><?php echo e(\App\Models\RecruitCandidate::statusLabel($c->status)); ?></span></td>
                                <td><a class="btn btn-sm" href="<?php echo e(route('recruit.candidates.show', $c)); ?>">详情</a></td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/recruit/index.blade.php ENDPATH**/ ?>