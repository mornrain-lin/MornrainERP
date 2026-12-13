<?php $__env->startSection('title', '采购单 ' . $purchaseOrder->po_no); ?>
<?php $__env->startSection('desc', ($purchaseOrder->supplier?->name ?? '—') . ' · ' . $purchaseOrder->status->label()); ?>

<?php
    $st = $purchaseOrder->status;
    $editable = in_array($st, [\App\Enums\POStatus::Draft, \App\Enums\POStatus::Ordered], true);
?>

<?php $__env->startSection('actions'); ?>
    <?php if($editable): ?>
        <a class="btn" href="<?php echo e(route('purchases.edit', $purchaseOrder)); ?>">编辑</a>
    <?php endif; ?>
    <?php if($st === \App\Enums\POStatus::Draft): ?>
        <form method="post" action="<?php echo e(route('purchases.place', $purchaseOrder)); ?>" style="display:inline">
            <?php echo csrf_field(); ?>
            <button class="btn" type="submit">标记已下单</button>
        </form>
    <?php endif; ?>
    <?php if($editable): ?>
        <form method="post" action="<?php echo e(route('purchases.cancel', $purchaseOrder)); ?>" style="display:inline"
              onsubmit="return confirm('确认取消采购单 <?php echo e($purchaseOrder->po_no); ?>？')">
            <?php echo csrf_field(); ?>
            <button class="btn btn-danger" type="submit">取消</button>
        </form>
    <?php endif; ?>
    <?php if(in_array($st, [\App\Enums\POStatus::Draft, \App\Enums\POStatus::Cancelled], true)): ?>
        <form method="post" action="<?php echo e(route('purchases.destroy', $purchaseOrder)); ?>" style="display:inline"
              onsubmit="return confirm('确认删除采购单 <?php echo e($purchaseOrder->po_no); ?>？该操作不可恢复。')">
            <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
            <button class="btn btn-danger" type="submit">删除</button>
        </form>
    <?php endif; ?>
    <a class="btn" href="<?php echo e(route('purchases.index')); ?>">← 返回列表</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="grid grid-2">
        <div>
            <div class="card">
                <div class="card-head">
                    <h2 class="card-title">采购单信息</h2>
                    <span class="badge badge-<?php echo e($purchaseOrder->status->tone()); ?>"><?php echo e($purchaseOrder->status->label()); ?></span>
                </div>
                <div class="card-body">
                    <div class="detail-grid">
                        <div class="detail-item"><div class="k">采购单号</div><div class="v mono"><?php echo e($purchaseOrder->po_no); ?></div></div>
                        <div class="detail-item"><div class="k">供应商</div><div class="v"><?php echo e($purchaseOrder->supplier?->name); ?></div></div>
                        <div class="detail-item"><div class="k">下单日期</div><div class="v"><?php echo e($purchaseOrder->order_date?->format('Y-m-d') ?? '—'); ?></div></div>
                        <div class="detail-item"><div class="k">预计到货</div><div class="v"><?php echo e($purchaseOrder->expected_at?->format('Y-m-d') ?? '—'); ?></div></div>
                        <div class="detail-item"><div class="k">入库日期</div><div class="v"><?php echo e($purchaseOrder->received_at?->format('Y-m-d') ?? '—'); ?></div></div>
                        <div class="detail-item"><div class="k">创建人</div><div class="v"><?php echo e($purchaseOrder->creator?->name ?? '—'); ?></div></div>
                        <div class="detail-item"><div class="k">总金额</div><div class="v strong">¥<?php echo e(number_format($purchaseOrder->total_amount, 2)); ?></div></div>
                    </div>
                    <?php if($purchaseOrder->remark): ?>
                        <div style="margin-top:12px"><span class="muted">备注：</span><?php echo e($purchaseOrder->remark); ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if($purchaseOrder->status->canReceive()): ?>
                <div class="card">
                    <div class="card-head"><h2 class="card-title">收货入库</h2></div>
                    <div class="card-body">
                        <p class="muted" style="font-size:13px;margin-top:0">确认收货后，将按明细数量回写各 SKU 库存（生成「采购入库」流水），状态置为「已入库」。</p>
                        <form method="post" action="<?php echo e(route('purchases.receive', $purchaseOrder)); ?>" class="form-grid" onsubmit="return confirm('确认收货并回写库存？该操作不可自动撤销。')">
                            <?php echo csrf_field(); ?>
                            <div class="field">
                                <label>实际入库日期</label>
                                <input type="date" name="received_at" value="<?php echo e(now()->toDateString()); ?>">
                            </div>
                            <div class="field" style="justify-content:flex-end">
                                <button class="btn btn-primary" type="submit">确认收货入库</button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div>
            <div class="card">
                <div class="card-head"><h2 class="card-title">采购明细（<?php echo e($purchaseOrder->items->count()); ?> 项）</h2></div>
                <div class="card-body tight">
                    <div class="table-wrap">
                        <table class="tbl">
                            <thead>
                            <tr><th>SKU</th><th>商品</th><th class="num">数量</th><th class="num">单价</th><th class="num">行小计</th><th class="num">已入</th></tr>
                            </thead>
                            <tbody>
                            <?php $__empty_1 = true; $__currentLoopData = $purchaseOrder->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $it): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                <tr>
                                    <td class="mono"><?php echo e($it->sku); ?></td>
                                    <td><?php echo e($it->product_name); ?></td>
                                    <td class="num"><?php echo e($it->quantity); ?></td>
                                    <td class="num">¥<?php echo e(number_format($it->unit_cost, 2)); ?></td>
                                    <td class="num strong">¥<?php echo e(number_format($it->line_total, 2)); ?></td>
                                    <td class="num"><?php echo e($it->received_qty); ?></td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <tr><td colspan="6" class="empty">没有明细</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/purchases/show.blade.php ENDPATH**/ ?>