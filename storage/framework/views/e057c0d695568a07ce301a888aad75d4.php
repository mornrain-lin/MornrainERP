<?php $__env->startSection('title', '合并快照'); ?>
<?php $__env->startSection('desc', '已固化的合并结果 · 审计留档与跨期对比'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn btn-primary" href="<?php echo e(route('consolidation.index', ['root_org_id' => $rootId])); ?>">返回合并报表</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="card">
        <div class="card-head">
            <h2 class="card-title">合并快照列表</h2>
            <span class="muted small">合并主体：<?php echo e($candidates->firstWhere('id', $rootId)?->name ?? '—'); ?></span>
        </div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr>
                        <th>期间</th><th>合并主体</th><th class="num">合并净利润</th>
                        <th class="num">少数股东损益</th><th class="num">归母净利润</th>
                        <th class="num">期末未实现利润</th><th>生成时间</th><th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $snapshots; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php
                            $d = $s->report_data ?? [];
                            $t = $d['totals'] ?? [];
                        ?>
                        <tr>
                            <td class="mono"><?php echo e($s->period_from?->format('Y-m-d')); ?> ~ <?php echo e($s->period_to?->format('Y-m-d')); ?></td>
                            <td class="strong"><?php echo e($d['root_name'] ?? '—'); ?></td>
                            <td class="num">¥<?php echo e(number_format((float) ($t['net'] ?? 0), 2)); ?></td>
                            <td class="num down">− ¥<?php echo e(number_format((float) ($t['minority_interest'] ?? 0), 2)); ?></td>
                            <td class="num">¥<?php echo e(number_format((float) ($t['net_attributable'] ?? 0), 2)); ?></td>
                            <td class="num">¥<?php echo e(number_format((float) ($t['unrealized_closing'] ?? 0), 2)); ?></td>
                            <td class="muted"><?php echo e($s->created_at?->format('Y-m-d H:i')); ?></td>
                            <td><a class="btn btn-sm" href="<?php echo e(route('consolidation.snapshot.show', $s)); ?>">查看</a></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="8"><div class="empty">还没有保存过合并快照</div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/consolidation/snapshots.blade.php ENDPATH**/ ?>