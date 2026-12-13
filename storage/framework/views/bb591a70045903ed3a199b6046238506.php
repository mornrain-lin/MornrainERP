<?php $__env->startSection('title', '活动详情'); ?>
<?php $__env->startSection('desc', 'ROI 归因与触达队列'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn" href="<?php echo e(route('crm.marketing')); ?>">返回列表</a>
    <?php if($campaign->status === 'draft'): ?>
        <form method="post" action="<?php echo e(route('crm.marketing.start', $campaign)); ?>" class="inline-form">
            <?php echo csrf_field(); ?>
            <button class="btn btn-primary" type="submit">启动并触达</button>
        </form>
    <?php elseif($campaign->status === 'active'): ?>
        <form method="post" action="<?php echo e(route('crm.marketing.pause', $campaign)); ?>" class="inline-form">
            <?php echo csrf_field(); ?>
            <button class="btn" type="submit">暂停</button>
        </form>
    <?php elseif($campaign->status === 'paused'): ?>
        <form method="post" action="<?php echo e(route('crm.marketing.end', $campaign)); ?>" class="inline-form">
            <?php echo csrf_field(); ?>
            <button class="btn" type="submit">结束</button>
        </form>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="card">
        <div class="card-head">
            <h2 class="card-title"><?php echo e($campaign->name); ?></h2>
            <span class="badge badge-<?php echo e($campaign->status === 'active' ? 'success' : 'muted'); ?>">
                <?php echo e(['draft' => '草稿', 'active' => '进行中', 'paused' => '已暂停', 'ended' => '已结束'][$campaign->status] ?? $campaign->status); ?>

            </span>
        </div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <tbody>
                        <tr><td class="muted">渠道</td><td><?php echo e($campaign->channel); ?></td></tr>
                        <tr><td class="muted">预算</td><td class="mono"><?php echo e(number_format((float) $campaign->budget, 2)); ?></td></tr>
                        <tr><td class="muted">期间</td><td class="mono"><?php echo e($campaign->start_at?->format('Y-m-d') ?? '—'); ?> ~ <?php echo e($campaign->end_at?->format('Y-m-d') ?? '—'); ?></td></tr>
                        <tr><td class="muted">分群规则</td><td><?php echo e($campaign->segment_rule ? json_encode($campaign->segment_rule, JSON_UNESCAPED_UNICODE) : '全部未流失/未转化线索'); ?></td></tr>
                        <tr><td class="muted">负责人</td><td><?php echo e($campaign->owner?->name ?? '—'); ?></td></tr>
                        <?php if($campaign->remark): ?>
                            <tr><td class="muted">备注</td><td><?php echo e($campaign->remark); ?></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">ROI 归因</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr><th>预算</th><th>触达</th><th>已送达</th><th>已转化</th><th>转化率</th><th>归因收入</th><th>ROI</th></tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="mono"><?php echo e(number_format($roi['budget'], 2)); ?></td>
                            <td class="strong"><?php echo e($roi['touches']); ?></td>
                            <td><?php echo e($roi['sent']); ?></td>
                            <td><?php echo e($roi['converted']); ?></td>
                            <td class="strong"><?php echo e($roi['conversion_rate']); ?>%</td>
                            <td class="mono"><?php echo e(number_format($roi['revenue'], 2)); ?></td>
                            <td class="mono <?php echo e($roi['roi'] >= 0 ? 'strong' : ''); ?>">
                                <?php echo e($roi['roi'] >= 0 ? '+' : ''); ?><?php echo e(number_format($roi['roi'], 2)); ?>

                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">触达队列</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr><th>编号</th><th>渠道</th><th>状态</th><th>线索</th><th class="nowrap">送达时间</th></tr>
                    </thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $campaign->touchRecords; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="mono"><?php echo e($t->touch_no); ?></td>
                            <td><?php echo e($t->channel); ?></td>
                            <td><?php echo e($t->status); ?></td>
                            <td><?php echo e($t->lead?->name ?? '—'); ?></td>
                            <td class="nowrap mono muted"><?php echo e($t->sent_at?->format('Y-m-d H:i') ?? '—'); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="5"><div class="empty"><div class="big">📭</div>暂无触达，启动活动后按分群规则入队</div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH G:\ERP源码_M盘\MornrainERP\resources\views/crm/marketing-show.blade.php ENDPATH**/ ?>