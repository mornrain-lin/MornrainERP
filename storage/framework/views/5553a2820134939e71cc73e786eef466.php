<?php $__env->startSection('title', 'MES 制造执行'); ?>
<?php $__env->startSection('desc', '生产工单 · 工序报工 · 生产领退料 · 质量检验'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn btn-primary" href="<?php echo e(route('mes.create')); ?>">＋ 新建工单</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="kpi-grid" style="margin-bottom:16px">
        <div class="kpi kpi-accent amber"><div class="kpi-label">⏳ 待开工</div><div class="kpi-value"><?php echo e($stats['pending']); ?></div></div>
        <div class="kpi kpi-accent"><div class="kpi-label">🔧 生产中</div><div class="kpi-value"><?php echo e($stats['in_progress']); ?></div></div>
        <div class="kpi kpi-accent green"><div class="kpi-label">✅ 已完成</div><div class="kpi-value"><?php echo e($stats['completed']); ?></div></div>
        <div class="kpi"><div class="kpi-label">📋 工单总数</div><div class="kpi-value small"><?php echo e($list->total()); ?></div></div>
    </div>

    <form method="get" class="filter-bar" style="margin-bottom:14px">
        <div class="field">
            <label>状态</label>
            <select name="status" onchange="this.form.submit()">
                <option value="all" <?php if($status==='all'): echo 'selected'; endif; ?>>全部</option>
                <?php $__currentLoopData = \App\Models\MesWorkOrder::statusLabels(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($k); ?>" <?php if($status===$k): echo 'selected'; endif; ?>><?php echo e($v); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
    </form>

    <div class="card">
        <div class="card-head"><h2 class="card-title">生产工单</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>工单号</th><th>成品</th><th>计划 / 已产</th><th>进度</th>
                            <th>优先级</th><th>车间</th><th>状态</th><th>交期</th><th></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $list; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $wo): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="nowrap mono"><?php echo e($wo->work_no); ?></td>
                            <td><?php echo e($wo->product?->name ?? '—'); ?><div class="muted" style="font-size:12px"><?php echo e($wo->product?->sku); ?></div></td>
                            <td class="nowrap"><?php echo e($wo->plan_qty); ?> / <b><?php echo e($wo->produced_qty); ?></b></td>
                            <td style="min-width:120px">
                                <div style="height:6px;background:var(--muted-soft);border-radius:4px;overflow:hidden">
                                    <div style="height:100%;width:<?php echo e($wo->progressPercent()); ?>%;background:var(--brand)"></div>
                                </div>
                                <div class="muted" style="font-size:11px;margin-top:3px"><?php echo e($wo->progressPercent()); ?>%</div>
                            </td>
                            <td>
                                <?php if($wo->priority==='urgent'): ?><span class="badge badge-danger">加急</span><?php else: ?><span class="muted">常规</span><?php endif; ?>
                            </td>
                            <td><?php echo e($wo->workshop ?? '—'); ?></td>
                            <td><span class="badge badge-<?php echo e($wo->statusTone($wo->status)); ?>"><?php echo e($wo->statusLabel($wo->status)); ?></span></td>
                            <td class="nowrap"><?php echo e($wo->due_at?->format('Y-m-d') ?? '—'); ?></td>
                            <td class="nowrap">
                                <a class="btn btn-sm" href="<?php echo e(route('mes.show', $wo)); ?>">详情</a>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="9"><div class="empty"><div class="big">🏭</div>还没有生产工单</div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div style="margin-top:12px"><?php echo e($list->links()); ?></div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/mes/index.blade.php ENDPATH**/ ?>