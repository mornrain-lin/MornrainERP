<?php $__env->startSection('title', '行政资产'); ?>
<?php $__env->startSection('desc', '资产台账 · 领用 / 退库 / 送修 / 报废全流程留痕'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn btn-primary" href="<?php echo e(route('adm.create')); ?>">＋ 登记资产</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="card">
        <div class="card-head">
            <h2 class="card-title">资产列表</h2>
            <form method="get" action="<?php echo e(route('adm.index')); ?>" class="inline-form">
                <input type="text" name="q" value="<?php echo e($q); ?>" placeholder="编号 / 名称 / 型号" style="width:180px">
                <select name="status" style="width:100px">
                    <option value="all">全部状态</option>
                    <?php $__currentLoopData = \App\Models\AdmAsset::statusLabels(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($k); ?>" <?php if($status === $k): echo 'selected'; endif; ?>><?php echo e($v); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
                <select name="category" style="width:110px">
                    <option value="">全部分类</option>
                    <?php $__currentLoopData = \App\Models\AdmAsset::CATEGORIES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($c); ?>" <?php if($category === $c): echo 'selected'; endif; ?>><?php echo e($c); ?></option>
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
                        <th>资产编号</th><th>名称</th><th>分类</th><th>规格型号</th>
                        <th class="num">原值(CNY)</th><th>存放地点</th><th>保管人</th>
                        <th>状态</th><th class="nowrap">采购日期</th><th>操作</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $assets; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="mono strong"><?php echo e($a->asset_no); ?></td>
                            <td class="strong"><?php echo e($a->name); ?></td>
                            <td><?php echo e($a->category); ?></td>
                            <td class="muted"><?php echo e($a->model ?: '—'); ?></td>
                            <td class="num"><?php echo e(number_format($a->original_value, 2)); ?></td>
                            <td class="muted"><?php echo e($a->location ?: '—'); ?></td>
                            <td><?php echo e($a->custodian?->name ?? '—'); ?></td>
                            <td><span class="badge badge-<?php echo e(\App\Models\AdmAsset::statusTone($a->status)); ?>"><?php echo e(\App\Models\AdmAsset::statusLabel($a->status)); ?></span></td>
                            <td class="nowrap mono"><?php echo e($a->purchase_date?->format('Y-m-d') ?? '—'); ?></td>
                            <td class="nowrap"><a class="btn btn-sm" href="<?php echo e(route('adm.show', $a)); ?>">查看</a></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="10"><div class="empty"><div class="big">🗂</div>暂无资产，点击右上角登记</div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php if($assets->hasPages()): ?>
            <div class="pagination-wrap"><?php echo e($assets->links()); ?></div>
        <?php endif; ?>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/adm/index.blade.php ENDPATH**/ ?>