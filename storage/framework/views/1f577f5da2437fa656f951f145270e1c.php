<?php $__env->startSection('title', '仓库调拨'); ?>
<?php $__env->startSection('desc', '在多个仓库之间转移库存，总量不变、分仓此消彼长'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn btn-primary" href="<?php echo e(route('warehouses.transfers.create')); ?>">＋ 新建调拨单</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="card">
        <div class="card-head">
            <h2 class="card-title">调拨单列表</h2>
            <span class="muted" style="font-size:12px">调出仓扣减、调入仓增加，执行后总量不变</span>
        </div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr>
                        <th>单号</th><th>调出仓</th><th>调入仓</th><th class="num">明细</th>
                        <th>状态</th><th>发起人</th><th class="nowrap">创建时间</th><th>操作</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $list; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="mono strong"><?php echo e($t->transfer_no); ?></td>
                            <td><?php echo e($t->fromWarehouse?->name ?? '—'); ?></td>
                            <td><?php echo e($t->toWarehouse?->name ?? '—'); ?></td>
                            <td class="num"><?php echo e(count($t->items ?? [])); ?></td>
                            <td>
                                <span class="badge badge-<?php echo e($t->statusTone($t->status)); ?>"><?php echo e($t->statusLabel($t->status)); ?></span>
                            </td>
                            <td class="muted"><?php echo e($t->creator?->name ?? '—'); ?></td>
                            <td class="nowrap mono"><?php echo e($t->created_at->format('m-d H:i')); ?></td>
                            <td class="nowrap">
                                <a class="btn btn-sm" href="<?php echo e(route('warehouses.transfers.show', $t)); ?>">查看</a>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="8"><div class="empty"><div class="big">⇄</div>还没有调拨单，点击右上角新建</div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php if($list->hasPages()): ?>
            <div class="pagination-wrap"><?php echo e($list->links()); ?></div>
        <?php endif; ?>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/warehouses/transfers.blade.php ENDPATH**/ ?>