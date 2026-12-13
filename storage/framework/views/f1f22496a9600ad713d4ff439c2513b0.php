<?php $__env->startSection('title', '商城 · 商品评价'); ?>
<?php $__env->startSection('desc', '商品评价审核：查看用户评价、隐藏 / 恢复显示'); ?>

<?php $__env->startSection('content'); ?>
    <form method="get" class="filter-bar" style="margin-bottom:14px">
        <div class="field">
            <label>状态</label>
            <select name="status" onchange="this.form.submit()">
                <option value="all" <?php if($status==='all'): echo 'selected'; endif; ?>>全部</option>
                <option value="visible" <?php if($status==='visible'): echo 'selected'; endif; ?>>显示中</option>
                <option value="hidden" <?php if($status==='hidden'): echo 'selected'; endif; ?>>已隐藏</option>
            </select>
        </div>
    </form>

    <div class="kpi-grid">
        <div class="kpi"><div class="kpi-label">评价总数</div><div class="kpi-value"><?php echo e($list->total()); ?></div></div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">商品评价</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                        <tr><th>商品</th><th>用户</th><th>评分</th><th>内容</th><th>订单</th><th>时间</th><th>状态</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $list; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td><?php echo e($r->product?->name ?: '商品已删除'); ?></td>
                            <td><?php echo e($r->user?->name ?: '—'); ?></td>
                            <td class="up"><?php echo e(str_repeat('★', $r->rating)); ?><span class="muted"><?php echo e(str_repeat('☆', 5 - $r->rating)); ?></span></td>
                            <td class="small"><?php echo e($r->content ?: '（无文字）'); ?></td>
                            <td class="mono"><?php echo e($r->order?->order_no ?: '—'); ?></td>
                            <td class="muted"><?php echo e($r->created_at?->format('Y-m-d H:i')); ?></td>
                            <td>
                                <?php if($r->status === 'visible'): ?>
                                    <span class="badge badge-success">显示中</span>
                                <?php else: ?>
                                    <span class="badge badge-muted">已隐藏</span>
                                <?php endif; ?>
                            </td>
                            <td class="nowrap">
                                <form method="post" action="<?php echo e(route('mall.reviews.toggle', $r)); ?>" style="display:inline">
                                    <?php echo csrf_field(); ?>
                                    <button class="btn btn-sm" type="submit"><?php echo e($r->status === 'visible' ? '隐藏' : '恢复'); ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="8"><div class="empty"><div class="big">⭐</div>暂无评价</div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div style="margin-top:12px"><?php echo e($list->links()); ?></div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH G:\ERP源码_M盘\MornrainERP\resources\views/mall/reviews.blade.php ENDPATH**/ ?>