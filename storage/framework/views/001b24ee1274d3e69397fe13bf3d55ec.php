<?php $__env->startSection('title', '问卷'); ?>
<?php $__env->startSection('desc', '创建 · 发布 · 填写 · 结果统计'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn btn-primary" href="<?php echo e(route('survey.create')); ?>">＋ 新建问卷</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <?php if(session('success')): ?>
        <div class="alert alert-ok"><?php echo e(session('success')); ?></div>
    <?php endif; ?>
    <?php if(session('error')): ?>
        <div class="alert alert-err"><?php echo e(session('error')); ?></div>
    <?php endif; ?>

    <div class="kpi-grid">
        <div class="kpi"><div class="kpi-label">问卷总数</div><div class="kpi-value"><?php echo e($total); ?></div><div class="kpi-foot">累计创建</div></div>
        <div class="kpi"><div class="kpi-label">进行中</div><div class="kpi-value"><?php echo e($published); ?></div><div class="kpi-foot">开放填写</div></div>
        <div class="kpi"><div class="kpi-label">答卷总数</div><div class="kpi-value"><?php echo e($totalSubmissions); ?></div><div class="kpi-foot">累计提交</div></div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">问卷列表</h2></div>
        <div class="card-body tight">
            <?php if($surveys->isEmpty()): ?>
                <div class="empty"><div class="big">📋</div>还没有问卷，点击右上角新建</div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>问卷</th><th>状态</th><th>答卷</th><th>创建人</th><th>创建时间</th><th></th></tr></thead>
                        <tbody>
                        <?php $__currentLoopData = $surveys; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr>
                                <td class="cell-main"><a href="<?php echo e(route('survey.show', $s)); ?>"><?php echo e($s->title); ?></a></td>
                                <td><span class="badge badge-<?php echo e($s->statusTone()); ?>"><?php echo e($s->statusLabel()); ?></span></td>
                                <td class="num strong"><?php echo e($s->submissions_count); ?></td>
                                <td><?php echo e(optional($s->creator)->name ?? '—'); ?></td>
                                <td class="nowrap"><?php echo e($s->created_at->format('Y-m-d H:i')); ?></td>
                                <td class="nowrap">
                                    <a class="btn btn-sm" href="<?php echo e(route('survey.show', $s)); ?>">详情</a>
                                    <?php if($s->isPublished()): ?>
                                        <a class="btn btn-sm" href="<?php echo e(route('survey.results', $s)); ?>">结果</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>
                <?php echo e($surveys->links()); ?>

            <?php endif; ?>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/survey/index.blade.php ENDPATH**/ ?>