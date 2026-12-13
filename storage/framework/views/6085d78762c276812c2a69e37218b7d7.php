<?php $__env->startSection('title', '销售订单'); ?>
<?php $__env->startSection('desc', 'B 端销售开单 · 发货扣库存 · 回款跟踪'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn btn-primary" href="<?php echo e(route('sales.orders.create')); ?>">＋ 新建销售订单</a>
    <a class="btn" href="<?php echo e(route('sales.quotes')); ?>">报价单</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="card">
        <div class="card-head">
            <h2 class="card-title">销售订单列表</h2>
            <form method="get" action="<?php echo e(route('sales.orders')); ?>" class="inline-form">
                <select name="status" style="width:120px">
                    <option value="">全部状态</option>
                    <?php $__currentLoopData = ['draft' => '草稿', 'confirmed' => '已确认', 'shipped' => '已发货', 'completed' => '已完成', 'canceled' => '已取消']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($k); ?>" <?php echo e($status === $k ? 'selected' : ''); ?>><?php echo e($v); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
                <button class="btn btn-sm" type="submit">筛选</button>
            </form>
        </div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr>
                        <th>单号</th><th>客户</th><th>状态</th><th class="num">数量</th><th class="num">总额</th>
                        <th class="num">已回款</th><th>回款</th><th class="nowrap">下单日</th><th>操作</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $list; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $o): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="mono strong"><?php echo e($o->so_no); ?></td>
                            <td><?php echo e($o->customer?->name ?? '散客'); ?></td>
                            <td><span class="badge badge-<?php echo e($o->statusTone($o->status)); ?>"><?php echo e($o->statusLabel($o->status)); ?></span></td>
                            <td class="num"><?php echo e((int) $o->items_sum_quantity); ?></td>
                            <td class="num strong">¥<?php echo e(number_format($o->total_amount, 2)); ?></td>
                            <td class="num muted">¥<?php echo e(number_format($o->paid_amount, 2)); ?></td>
                            <td>
                                <?php if($o->isSettled()): ?>
                                    <span class="badge badge-success">已结清</span>
                                <?php elseif($o->paid_amount > 0): ?>
                                    <span class="badge badge-warn">部分</span>
                                <?php else: ?>
                                    <span class="badge badge-muted">未回款</span>
                                <?php endif; ?>
                            </td>
                            <td class="nowrap mono"><?php echo e($o->order_date?->format('Y-m-d')); ?></td>
                            <td class="nowrap"><a class="btn btn-sm" href="<?php echo e(route('sales.orders.show', $o)); ?>">查看</a></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="9"><div class="empty"><div class="big">📝</div>暂无销售订单，点击右上角新建</div></td></tr>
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

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/sales/orders.blade.php ENDPATH**/ ?>