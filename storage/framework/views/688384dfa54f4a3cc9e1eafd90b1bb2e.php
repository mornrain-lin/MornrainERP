<?php $__env->startSection('title', '营销自动化'); ?>
<?php $__env->startSection('desc', '营销活动：分群触达、线索评分、ROI 归因'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn btn-primary" href="<?php echo e(route('crm.marketing.create')); ?>">＋ 新建活动</a>
    <form method="post" action="<?php echo e(route('crm.marketing.rescore')); ?>" class="inline-form">
        <?php echo csrf_field(); ?>
        <button class="btn" type="submit">重算线索评分</button>
    </form>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="card">
        <div class="card-head">
            <h2 class="card-title">活动概览</h2>
        </div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr><th>进行中活动</th><th>待触达</th><th>归因收入</th></tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="strong"><?php echo e($summary['active']); ?></td>
                            <td class="strong"><?php echo e($summary['queued']); ?></td>
                            <td class="strong"><?php echo e(number_format($summary['revenue'], 2)); ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">活动台账</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr><th>活动名称</th><th>渠道</th><th>预算</th><th>状态</th><th>负责人</th><th>操作</th></tr>
                    </thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $campaigns; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php
                            $statusMap = [
                                'draft' => ['草稿', 'muted'], 'active' => ['进行中', 'success'],
                                'paused' => ['已暂停', 'warn'], 'ended' => ['已结束', 'muted'],
                            ];
                            [$label, $tone] = $statusMap[$c->status] ?? ['未知', 'gray'];
                        ?>
                        <tr>
                            <td class="strong"><?php echo e($c->name); ?></td>
                            <td><?php echo e($c->channel); ?></td>
                            <td class="mono"><?php echo e(number_format((float) $c->budget, 2)); ?></td>
                            <td><span class="badge badge-<?php echo e($tone); ?>"><?php echo e($label); ?></span></td>
                            <td class="muted"><?php echo e($c->owner?->name ?? '—'); ?></td>
                            <td class="nowrap">
                                <a class="btn btn-sm" href="<?php echo e(route('crm.marketing.show', $c)); ?>">详情</a>
                                <?php if($c->status === 'draft'): ?>
                                    <form method="post" action="<?php echo e(route('crm.marketing.start', $c)); ?>" class="inline-form">
                                        <?php echo csrf_field(); ?>
                                        <button class="btn btn-sm btn-primary" type="submit">启动</button>
                                    </form>
                                <?php elseif($c->status === 'active'): ?>
                                    <form method="post" action="<?php echo e(route('crm.marketing.pause', $c)); ?>" class="inline-form">
                                        <?php echo csrf_field(); ?>
                                        <button class="btn btn-sm" type="submit">暂停</button>
                                    </form>
                                <?php elseif($c->status === 'paused'): ?>
                                    <form method="post" action="<?php echo e(route('crm.marketing.end', $c)); ?>" class="inline-form">
                                        <?php echo csrf_field(); ?>
                                        <button class="btn btn-sm" type="submit">结束</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="6"><div class="empty"><div class="big">📣</div>暂无活动，点击右上角新建</div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH G:\ERP源码_M盘\MornrainERP\resources\views/crm/marketing.blade.php ENDPATH**/ ?>