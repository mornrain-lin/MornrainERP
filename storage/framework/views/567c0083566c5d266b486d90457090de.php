<?php $__env->startSection('title', '组装拆卸'); ?>
<?php $__env->startSection('desc', '将多个子件组装成成品，或将成品拆卸回子件，自动过账库存'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn btn-primary" href="<?php echo e(route('warehouses.assemblies.create', ['type' => 'assemble'])); ?>">＋ 组装单</a>
    <a class="btn" href="<?php echo e(route('warehouses.assemblies.create', ['type' => 'disassemble'])); ?>">＋ 拆卸单</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="card">
        <div class="card-head">
            <h2 class="card-title">组装 / 拆卸单列表</h2>
            <span class="muted" style="font-size:12px">成品与子件均记于默认仓</span>
        </div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr>
                        <th>单号</th><th>类型</th><th>成品 / 主件</th><th class="num">数量</th>
                        <th>状态</th><th>发起人</th><th class="nowrap">创建时间</th><th>操作</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $list; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="mono strong"><?php echo e($a->doc_no); ?></td>
                            <td>
                                <span class="badge <?php echo e($a->type === \App\Models\Assembly::TYPE_DISASSEMBLE ? 'badge-info' : 'badge-success'); ?>">
                                    <?php echo e(\App\Models\Assembly::typeLabel($a->type)); ?>

                                </span>
                            </td>
                            <td><?php echo e($a->product?->sku); ?> · <?php echo e($a->product?->name ?? '—'); ?></td>
                            <td class="num"><?php echo e($a->qty); ?></td>
                            <td><span class="badge badge-<?php echo e($a->statusTone($a->status)); ?>"><?php echo e($a->statusLabel($a->status)); ?></span></td>
                            <td class="muted"><?php echo e($a->creator?->name ?? '—'); ?></td>
                            <td class="nowrap mono"><?php echo e($a->created_at->format('m-d H:i')); ?></td>
                            <td class="nowrap"><a class="btn btn-sm" href="<?php echo e(route('warehouses.assemblies.show', $a)); ?>">查看</a></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="8"><div class="empty"><div class="big">🧩</div>还没有组装 / 拆卸单</div></td></tr>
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

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/warehouses/assemblies.blade.php ENDPATH**/ ?>