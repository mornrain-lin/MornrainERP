<?php $__env->startSection('title', '商城 · 商品上架'); ?>
<?php $__env->startSection('desc', 'B2C 商品管理：关联 ERP 库存、设置商城售价与促销、上下架'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn" href="<?php echo e(route('mall.store')); ?>" target="_blank">🌐 查看商城前台</a>
    <a class="btn btn-primary" href="<?php echo e(route('mall.products.create')); ?>">＋ 上架商品</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <form method="get" class="filter-bar" style="margin-bottom:14px">
        <div class="field">
            <label>状态</label>
            <select name="online" onchange="this.form.submit()">
                <option value="all" <?php if($online==='all'): echo 'selected'; endif; ?>>全部</option>
                <option value="online" <?php if($online==='online'): echo 'selected'; endif; ?>>已上架</option>
                <option value="offline" <?php if($online==='offline'): echo 'selected'; endif; ?>>未上架</option>
            </select>
        </div>
    </form>

    <div class="kpi-grid">
        <div class="kpi"><div class="kpi-label">在售商品</div><div class="kpi-value"><?php echo e($list->total()); ?></div></div>
        <div class="kpi"><div class="kpi-label">在售库存货值</div><div class="kpi-value">¥<?php echo e(number_format($totalStockValue, 2)); ?></div></div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">商城商品</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                        <tr><th>封面</th><th>SKU</th><th>商品</th><th>ERP 库存</th><th>商城价</th><th>促销</th><th>销量</th><th>状态</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $list; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $mp): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td style="font-size:22px"><?php echo e($mp->cover ?: '📦'); ?></td>
                            <td class="mono"><?php echo e($mp->sku); ?></td>
                            <td><?php echo e($mp->name); ?></td>
                            <td class="<?php echo e(($mp->product?->stock ?? 0) <= 0 ? 'down' : ''); ?>"><?php echo e($mp->availableStock()); ?></td>
                            <td class="up">¥<?php echo e(number_format($mp->price, 2)); ?></td>
                            <td>
                                <?php if($mp->isPromo()): ?>
                                    <span class="badge badge-warn">省 ¥<?php echo e(number_format($mp->savedAmount(), 2)); ?></span>
                                <?php else: ?>
                                    <span class="muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo e($mp->sales_count); ?></td>
                            <td>
                                <?php if($mp->is_online): ?>
                                    <span class="badge badge-success">在售</span>
                                <?php else: ?>
                                    <span class="badge badge-muted">下架</span>
                                <?php endif; ?>
                            </td>
                            <td class="nowrap">
                                <a class="btn btn-sm" href="<?php echo e(route('mall.products.show', $mp)); ?>">详情</a>
                                <a class="btn btn-sm" href="<?php echo e(route('mall.products.edit', $mp)); ?>">编辑</a>
                                <form method="post" action="<?php echo e(route('mall.products.toggle', $mp)); ?>" style="display:inline">
                                    <?php echo csrf_field(); ?>
                                    <button class="btn btn-sm" type="submit"><?php echo e($mp->is_online ? '下架' : '上架'); ?></button>
                                </form>
                                <form method="post" action="<?php echo e(route('mall.products.destroy', $mp)); ?>" style="display:inline" onsubmit="return confirm('确认删除该商城商品？')">
                                    <?php echo csrf_field(); ?> <?php echo method_field('delete'); ?>
                                    <button class="btn btn-sm" type="submit">删除</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="9"><div class="empty"><div class="big">🛍</div>还没有商城商品，点击「上架商品」开始</div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div style="margin-top:12px"><?php echo e($list->links()); ?></div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/mall/products.blade.php ENDPATH**/ ?>