<?php $__env->startSection('title', $survey->title); ?>
<?php $__env->startSection('desc', '问卷详情与题目预览'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn" href="<?php echo e(route('survey.index')); ?>">返回列表</a>
    <?php if($survey->isOpen()): ?>
        <a class="btn" href="<?php echo e(route('survey.respond', $survey)); ?>" target="_blank">填写入口</a>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <?php if(session('success')): ?>
        <div class="alert alert-ok"><?php echo e(session('success')); ?></div>
    <?php endif; ?>
    <?php if(session('error')): ?>
        <div class="alert alert-err"><?php echo e(session('error')); ?></div>
    <?php endif; ?>

    <div class="kpi-grid">
        <div class="kpi"><div class="kpi-label">状态</div><div class="kpi-value"><span class="badge badge-<?php echo e($survey->statusTone()); ?>"><?php echo e($survey->statusLabel()); ?></span></div><div class="kpi-foot"><?php echo e($survey->isOpen() ? '开放填写中' : '当前不可填写'); ?></div></div>
        <div class="kpi"><div class="kpi-label">题目</div><div class="kpi-value"><?php echo e($survey->questions->count()); ?></div><div class="kpi-foot">问卷题目数</div></div>
        <div class="kpi"><div class="kpi-label">答卷</div><div class="kpi-value"><?php echo e($survey->submissions()->count()); ?></div><div class="kpi-foot">已收到提交</div></div>
        <?php if($survey->ends_at): ?>
            <div class="kpi"><div class="kpi-label">截止时间</div><div class="kpi-value"><?php echo e($survey->ends_at->format('m-d H:i')); ?></div><div class="kpi-foot"><?php echo e($survey->ends_at->isPast() ? '已截止' : '剩余进行'); ?></div></div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-head">
            <h2 class="card-title">问卷信息</h2>
            <div class="head-actions">
                <?php if($survey->status === 'draft'): ?>
                    <form method="POST" action="<?php echo e(route('survey.publish', $survey)); ?>" style="display:inline">
                        <?php echo csrf_field(); ?>
                        <button type="submit" class="btn btn-primary btn-sm">发布问卷</button>
                    </form>
                <?php elseif($survey->isPublished()): ?>
                    <form method="POST" action="<?php echo e(route('survey.close', $survey)); ?>" style="display:inline">
                        <?php echo csrf_field(); ?>
                        <button type="submit" class="btn btn-sm">结束问卷</button>
                    </form>
                <?php endif; ?>
                <a class="btn btn-sm" href="<?php echo e(route('survey.edit', $survey)); ?>">编辑</a>
                <a class="btn btn-sm" href="<?php echo e(route('survey.results', $survey)); ?>">结果统计</a>
                <?php if($survey->status !== 'published'): ?>
                    <form method="POST" action="<?php echo e(route('survey.destroy', $survey)); ?>" style="display:inline"
                          onsubmit="return confirm('确定删除该问卷及其全部数据吗？')">
                        <?php echo csrf_field(); ?>
                        <?php echo method_field('DELETE'); ?>
                        <button type="submit" class="btn btn-sm btn-danger">删除</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-body">
            <div class="field">
                <label class="field-label">问卷说明</label>
                <p class="muted" style="margin:0"><?php echo e($survey->description ?: '（无说明）'); ?></p>
            </div>
            <p class="muted" style="margin:8px 0 0;font-size:12px">创建人：<?php echo e(optional($survey->creator)->name ?? '—'); ?> · 创建于 <?php echo e($survey->created_at->format('Y-m-d H:i')); ?></p>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">题目预览</h2></div>
        <div class="card-body tight">
            <?php if($survey->questions->isEmpty()): ?>
                <div class="empty"><div class="big">📝</div>暂无题目</div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>#</th><th>题型</th><th>题目</th><th>必答</th></tr></thead>
                        <tbody>
                        <?php $__currentLoopData = $survey->questions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $q): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr>
                                <td class="num"><?php echo e($i + 1); ?></td>
                                <td><span class="badge badge-info"><?php echo e($q->typeLabel()); ?></span></td>
                                <td class="cell-main">
                                    <?php echo e($q->title); ?>

                                    <?php if($q->hasOptions()): ?>
                                        <div class="muted" style="font-size:12px;margin-top:4px"><?php echo e($q->options->pluck('label')->implode(' / ')); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo e($q->required ? '是' : '否'); ?></td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH G:\ERP源码_M盘\MornrainERP\resources\views/survey/show.blade.php ENDPATH**/ ?>