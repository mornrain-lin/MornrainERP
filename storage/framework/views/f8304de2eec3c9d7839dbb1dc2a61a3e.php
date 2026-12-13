<?php $__env->startSection('title', '零售单'); ?>
<?php $__env->startSection('desc', '门店零售流水 · 开单即扣库存'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn btn-primary" href="<?php echo e(route('retail.pos')); ?>">🛒 门店开单</a>
    <a class="btn" href="<?php echo e(route('retail.returns')); ?>">退货记录</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="card">
        <div class="card-head">
            <h2 class="card-title">零售单列表</h2>
            <form method="get" action="<?php echo e(route('retail.sales')); ?>" class="inline-form">
                <select name="status" style="width:120px">
                    <option value="">全部状态</option>
                    <?php $__currentLoopData = ['completed' => '已完成', 'refunded' => '已退货', 'canceled' => '已取消']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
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
                    <tr><th>单号</th><th>会员</th><th>状态</th><th class="num">数量</th><th class="num">小计</th><th class="num">优惠</th><th class="num">实收</th><th>支付</th><th class="nowrap">时间</th><th>操作</th></tr>
                    </thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $list; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="mono strong"><?php echo e($s->sale_no); ?></td>
                            <td><?php echo e($s->member?->name ?? '散客'); ?></td>
                            <td><span class="badge badge-<?php echo e($s->statusTone($s->status)); ?>"><?php echo e($s->statusLabel($s->status)); ?></span></td>
                            <td class="num"><?php echo e((int) $s->items_sum_quantity); ?></td>
                            <td class="num muted">¥<?php echo e(number_format($s->subtotal, 2)); ?></td>
                            <td class="num down">−¥<?php echo e(number_format($s->discount, 2)); ?></td>
                            <td class="num strong up">¥<?php echo e(number_format($s->total, 2)); ?></td>
                            <td class="muted"><?php echo e(\App\Models\RetailSale::paymentLabel($s->payment_method)); ?></td>
                            <td class="nowrap mono"><?php echo e($s->sold_at?->format('m-d H:i')); ?></td>
                            <td class="nowrap"><a class="btn btn-sm" href="<?php echo e(route('retail.sales.show', $s)); ?>">查看</a></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="10"><div class="empty"><div class="big">🧾</div>暂无零售单，去<a href="<?php echo e(route('retail.pos')); ?>">门店开单</a></div></td></tr>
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

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/retail/sales.blade.php ENDPATH**/ ?>