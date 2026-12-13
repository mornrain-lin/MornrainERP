<?php $__env->startSection('title', '采购管理'); ?>
<?php $__env->startSection('desc', '采购单草稿 → 已下单 → 已入库（回写库存）'); ?>

<?php $__env->startSection('actions'); ?>
    <form method="post" action="<?php echo e(route('purchases.from-suggestions')); ?>">
        <?php echo csrf_field(); ?>
        <button class="btn" type="submit" title="根据库存采购建议生成草稿采购单">⇪ 按采购建议生成</button>
    </form>
    <a class="btn btn-primary" href="<?php echo e(route('purchases.create')); ?>">＋ 新建采购单</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="card">
        <div class="card-body">
            <form method="get" action="<?php echo e(route('purchases.index')); ?>" class="filter-bar">
                <div class="field" style="min-width:200px">
                    <label>搜索</label>
                    <input type="text" name="q" value="<?php echo e($q); ?>" placeholder="采购单号 / 备注">
                </div>
                <div class="field" style="min-width:130px">
                    <label>状态</label>
                    <select name="status">
                        <option value="all" <?php if($status === 'all'): echo 'selected'; endif; ?>>全部</option>
                        <?php $__currentLoopData = \App\Enums\POStatus::cases(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($s->value); ?>" <?php if($status === $s->value): echo 'selected'; endif; ?>><?php echo e($s->label()); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="field" style="min-width:170px">
                    <label>供应商</label>
                    <select name="supplier_id">
                        <option value="">全部</option>
                        <?php $__currentLoopData = $suppliers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($s->id); ?>" <?php if((string) $supplierId === (string) $s->id): echo 'selected'; endif; ?>><?php echo e($s->name); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="field" style="flex-direction:row;gap:8px">
                    <button class="btn btn-primary" type="submit">搜索</button>
                    <a class="btn" href="<?php echo e(route('purchases.index')); ?>">重置</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card" style="margin-top:18px">
        <div class="card-head">
            <h2 class="card-title">采购单列表</h2>
            <span class="muted" style="font-size:12px">共 <?php echo e(number_format($orders->total())); ?> 张</span>
        </div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr>
                        <th>采购单号</th><th>供应商</th><th>状态</th>
                        <th class="num">SKU 数</th><th class="num">金额(CNY)</th>
                        <th>下单日期</th><th>入库日期</th><th>创建人</th><th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $orders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $po): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="mono strong"><?php echo e($po->po_no); ?></td>
                            <td><?php echo e($po->supplier?->name ?? '—'); ?></td>
                            <td><span class="badge badge-<?php echo e($po->status->tone()); ?>"><?php echo e($po->status->label()); ?></span></td>
                            <td class="num"><?php echo e($po->items_count); ?></td>
                            <td class="num">¥<?php echo e(number_format($po->total_amount, 2)); ?></td>
                            <td class="muted"><?php echo e($po->order_date?->format('Y-m-d') ?? '—'); ?></td>
                            <td class="muted"><?php echo e($po->received_at?->format('Y-m-d') ?? '—'); ?></td>
                            <td class="muted"><?php echo e($po->creator?->name ?? '—'); ?></td>
                            <td class="nowrap">
                                <a class="btn btn-sm" href="<?php echo e(route('purchases.show', $po)); ?>">详情</a>
                                <?php if(in_array($po->status, [\App\Enums\POStatus::Draft, \App\Enums\POStatus::Ordered], true)): ?>
                                    <a class="btn btn-sm" href="<?php echo e(route('purchases.edit', $po)); ?>">编辑</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="9">
                                <div class="empty">
                                    <div class="big">📦</div>
                                    还没有采购单，点右上角「新建采购单」或「按采购建议生成」
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php if($orders->hasPages()): ?>
            <div class="pagination-wrap"><?php echo e($orders->links()); ?></div>
        <?php endif; ?>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/purchases/index.blade.php ENDPATH**/ ?>