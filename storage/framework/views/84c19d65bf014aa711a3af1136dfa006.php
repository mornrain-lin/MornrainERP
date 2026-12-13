<?php $__env->startSection('title', '仓库与分仓'); ?>
<?php $__env->startSection('desc', '多仓库管理 · 分仓库存总览'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn btn-primary" href="<?php echo e(route('warehouses.transfers.index')); ?>">仓库调拨</a>
    <a class="btn" href="<?php echo e(route('warehouses.assemblies.index')); ?>">组装拆卸</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="card">
        <div class="card-head">
            <h2 class="card-title">仓库列表</h2>
            <div class="card-desc">新建 / 设置默认 / 删除</div>
        </div>
        <div class="card-body">
            <form method="post" action="<?php echo e(route('warehouses.store')); ?>" class="inline-form" style="margin-bottom:14px">
                <?php echo csrf_field(); ?>
                <input type="text" name="name" placeholder="仓库名称" required style="width:160px">
                <input type="text" name="location" placeholder="位置" style="width:160px">
                <button class="btn btn-sm btn-primary" type="submit">＋ 新建仓库</button>
            </form>
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>名称</th><th>位置</th><th>默认</th><th class="num">SKU 数</th><th>操作</th></tr></thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $warehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $wh): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td><?php echo e($wh->name); ?><?php echo e($wh->is_default ? ' ⭐' : ''); ?></td>
                            <td class="muted"><?php echo e($wh->location ?? '—'); ?></td>
                            <td><?php echo $wh->is_default ? '<span class="badge badge-success">默认</span>' : '—'; ?></td>
                            <td class="num"><?php echo e($wh->stocks->count()); ?></td>
                            <td class="nowrap">
                                <?php if(! $wh->is_default): ?>
                                    <form method="post" action="<?php echo e(route('warehouses.default', $wh)); ?>" class="inline-form">
                                        <?php echo csrf_field(); ?>
                                        <button class="btn btn-sm" type="submit">设默认</button>
                                    </form>
                                <?php endif; ?>
                                <form method="post" action="<?php echo e(route('warehouses.destroy', $wh)); ?>" class="inline-form" onsubmit="return confirm('确认删除该仓库？')">
                                    <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
                                    <button class="btn btn-sm btn-danger" type="submit">删除</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="5" class="empty">还没有仓库，先新建一个</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="grid grid-2" style="margin-top:18px">
        <?php $__currentLoopData = $warehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $wh): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="card">
                <div class="card-head"><h2 class="card-title"><?php echo e($wh->name); ?></h2><div class="card-desc"><?php echo e($wh->location ?? ''); ?></div></div>
                <div class="card-body tight">
                    <div class="table-wrap">
                        <table class="tbl">
                            <thead><tr><th>SKU</th><th>名称</th><th class="num">库存</th></tr></thead>
                            <tbody>
                            <?php $__empty_1 = true; $__currentLoopData = $wh->stocks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                <tr>
                                    <td class="mono"><?php echo e($s->product?->sku); ?></td>
                                    <td><?php echo e($s->product?->name ?? '—'); ?></td>
                                    <td class="num"><?php echo e($s->stock); ?></td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <tr><td colspan="3" class="empty">暂无分仓库存</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/warehouses/index.blade.php ENDPATH**/ ?>