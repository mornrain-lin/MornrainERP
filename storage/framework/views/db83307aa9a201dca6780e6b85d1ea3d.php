<?php $__env->startSection('title', '问卷结果：'.$survey->title); ?>
<?php $__env->startSection('desc', '答卷统计与题目分布'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn" href="<?php echo e(route('survey.show', $survey)); ?>">返回详情</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="kpi-grid">
        <div class="kpi"><div class="kpi-label">答卷总数</div><div class="kpi-value"><?php echo e($stats['total']); ?></div><div class="kpi-foot">有效提交</div></div>
        <div class="kpi"><div class="kpi-label">状态</div><div class="kpi-value"><span class="badge badge-<?php echo e($survey->statusTone()); ?>"><?php echo e($survey->statusLabel()); ?></span></div><div class="kpi-foot"><?php echo e($survey->isOpen() ? '开放填写中' : '已截止'); ?></div></div>
    </div>

    <?php $__currentLoopData = $stats['questions']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="card">
            <div class="card-head"><h2 class="card-title"><?php echo e($item['question']->title); ?> <span class="badge badge-info"><?php echo e($item['question']->typeLabel()); ?></span></h2></div>
            <div class="card-body">
                <?php if($item['type'] === 'choice'): ?>
                    <?php $__currentLoopData = $item['options']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div style="margin-bottom:10px">
                            <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:4px">
                                <span><?php echo e($row['option']->label); ?></span>
                                <span class="num strong"><?php echo e($row['count']); ?>（<?php echo e($row['percent']); ?>%）</span>
                            </div>
                            <div class="bar-track"><div class="bar-fill" style="width: <?php echo e($row['percent']); ?>%"></div></div>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    <p class="muted" style="margin:8px 0 0;font-size:12px">回答人数：<?php echo e($item['count']); ?></p>
                <?php elseif($item['type'] === 'score'): ?>
                    <?php if($item['count'] > 0): ?>
                        <p class="strong" style="font-size:18px;margin:0">平均分 <?php echo e($item['average']); ?> <span class="muted" style="font-size:12px">/ 5 分（<?php echo e($item['count']); ?> 人评分）</span></p>
                        <div class="bar-track" style="margin-top:8px"><div class="bar-fill" style="width: <?php echo e($item['average'] * 20); ?>%"></div></div>
                    <?php else: ?>
                        <p class="muted" style="margin:0">暂无评分数据</p>
                    <?php endif; ?>
                <?php else: ?>
                    <?php if($item['answers']->isEmpty()): ?>
                        <p class="muted" style="margin:0">暂无文本回答</p>
                    <?php else: ?>
                        <ul style="margin:0;padding-left:18px">
                            <?php $__currentLoopData = $item['answers']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ans): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <li style="margin-bottom:4px"><?php echo e($ans); ?></li>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </ul>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH G:\ERP源码_M盘\MornrainERP\resources\views/survey/results.blade.php ENDPATH**/ ?>