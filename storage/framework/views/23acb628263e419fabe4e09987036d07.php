<?php $__env->startSection('title', '零售退货'); ?>
<?php $__env->startSection('desc', '退货退款记录 · 库存回补 · 原路退款'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn" href="<?php echo e(route('retail.sales')); ?>">零售单</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="card">
        <div class="card-head"><h2 class="card-title">退货记录</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr><th>退货单号</th><th>原零售单</th><th>会员</th><th class="num">退款金额</th><th>状态</th><th>原因</th><th>操作人</th><th class="nowrap">时间</th></tr>
                    </thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $list; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="mono strong"><?php echo e($r->return_no); ?></td>
                            <td class="mono"><a href="<?php echo e(route('retail.sales.show', $r->retail_sale_id)); ?>"><?php echo e($r->sale?->sale_no ?? '—'); ?></a></td>
                            <td><?php echo e($r->sale?->member?->name ?? '散客'); ?></td>
                            <td class="num strong down">¥<?php echo e(number_format($r->total, 2)); ?></td>
                            <td><span class="badge badge-<?php echo e($r->status === 'canceled' ? 'badge-muted' : 'badge-success'); ?>"><?php echo e($r->statusLabel($r->status)); ?></span></td>
                            <td class="muted" style="font-size:12px"><?php echo e($r->reason ?: '—'); ?></td>
                            <td class="muted"><?php echo e($r->handler?->name ?? '—'); ?></td>
                            <td class="nowrap mono"><?php echo e($r->created_at->format('m-d H:i')); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="8"><div class="empty"><div class="big">↩</div>暂无退货记录</div></td></tr>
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

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/retail/returns.blade.php ENDPATH**/ ?>