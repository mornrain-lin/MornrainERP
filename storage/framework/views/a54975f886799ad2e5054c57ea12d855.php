<?php $__env->startSection('title', '商城前台'); ?>
<?php $__env->startSection('desc', '晨雨官方直营 · 精选好物'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn" href="<?php echo e(route('mall.cart')); ?>">🛒 购物车（<?php echo e($cartCount); ?>）</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <form method="get" class="filter-bar" style="margin-bottom:14px">
        <div class="field" style="flex:1">
            <label>搜索</label>
            <input type="text" name="q" value="<?php echo e($keyword); ?>" placeholder="商品名 / SKU">
        </div>
        <button class="btn" type="submit">查询</button>
    </form>

    <?php if($list->isEmpty()): ?>
        <div class="card"><div class="card-body"><div class="empty"><div class="big">🛍</div>暂无在售商品</div></div></div>
    <?php else: ?>
        <div class="store-grid">
            <?php $__currentLoopData = $list; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $mp): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="store-card">
                    <a href="<?php echo e(route('mall.store.show', $mp)); ?>" class="store-cover"><?php echo e($mp->cover ?: '📦'); ?></a>
                    <div class="store-body">
                        <a href="<?php echo e(route('mall.store.show', $mp)); ?>" class="store-name"><?php echo e($mp->name); ?></a>
                        <div class="store-meta">
                            <?php if($mp->isPromo()): ?>
                                <span class="store-price up">¥<?php echo e(number_format($mp->price, 2)); ?></span>
                                <span class="store-origin">¥<?php echo e(number_format($mp->original_price, 2)); ?></span>
                                <span class="badge badge-warn">省 ¥<?php echo e(number_format($mp->savedAmount(), 2)); ?></span>
                            <?php else: ?>
                                <span class="store-price up">¥<?php echo e(number_format($mp->price, 2)); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="store-foot">
                            <span class="muted small">库存 <?php echo e($mp->availableStock()); ?></span>
                            <span class="muted small">已售 <?php echo e($mp->sales_count); ?></span>
                        </div>
                        <form method="post" action="<?php echo e(route('mall.cart.add')); ?>">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="mall_product_id" value="<?php echo e($mp->id); ?>">
                            <button class="btn btn-primary btn-sm" type="submit">加入购物车</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
        <div style="margin-top:14px"><?php echo e($list->links()); ?></div>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/mall/store.blade.php ENDPATH**/ ?>