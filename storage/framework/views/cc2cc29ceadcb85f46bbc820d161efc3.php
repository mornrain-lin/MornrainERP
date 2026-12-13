<?php $__env->startSection('title', '报表设计'); ?>
<?php $__env->startSection('desc', '自定义数据源 / 展示列 / 筛选项，一键运行与导出 CSV'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn btn-primary" href="<?php echo e(route('report-design.create')); ?>">新建报表</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <?php if(session('success')): ?>
        <div class="alert alert-ok"><?php echo e(session('success')); ?></div>
    <?php endif; ?>

    <div class="kpi-grid">
        <div class="kpi"><div class="kpi-label">报表总数</div><div class="kpi-value"><?php echo e($stats['total']); ?></div><div class="kpi-foot">自定义模板</div></div>
        <div class="kpi"><div class="kpi-label">启用中</div><div class="kpi-value"><?php echo e($stats['active']); ?></div><div class="kpi-foot">可运行报表</div></div>
        <div class="kpi"><div class="kpi-label">数据源</div><div class="kpi-value"><?php echo e($stats['sources']); ?></div><div class="kpi-foot">订单/客户/商品/账号/流程</div></div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">报表模板</h2></div>
        <div class="card-body tight">
            <?php if($templates->isEmpty()): ?>
                <div class="empty"><div class="big">📐</div>暂无报表模板，点击右上角「新建报表」开始设计</div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr><th>报表名称</th><th>编码</th><th>数据源</th><th>状态</th><th>创建人</th><th>操作</th></tr>
                        </thead>
                        <tbody>
                        <?php $__currentLoopData = $templates; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr>
                                <td class="cell-main">
                                    <a class="link" href="<?php echo e(route('report-design.show', $t)); ?>"><?php echo e($t->name); ?></a>
                                    <div class="muted" style="font-size:12px"><?php echo e($t->description ?: '—'); ?></div>
                                </td>
                                <td><code><?php echo e($t->code); ?></code></td>
                                <td><span class="badge badge-info"><?php echo e(\App\Services\ReportDesign\ReportDesignService::source($t->data_source)['label']); ?></span></td>
                                <td><span class="badge badge-<?php echo e($t->statusTone()); ?>"><?php echo e($t->statusLabel()); ?></span></td>
                                <td class="muted"><?php echo e(optional($t->creator)->name ?? '—'); ?></td>
                                <td class="ops">
                                    <a class="btn btn-sm" href="<?php echo e(route('report-design.show', $t)); ?>">运行</a>
                                    <a class="btn btn-sm" href="<?php echo e(route('report-design.edit', $t)); ?>">设计</a>
                                    <form method="POST" action="<?php echo e(route('report-design.toggle', $t)); ?>" style="display:inline">
                                        <?php echo csrf_field(); ?>
                                        <button type="submit" class="btn btn-sm"><?php echo e($t->is_active ? '停用' : '启用'); ?></button>
                                    </form>
                                    <form method="POST" action="<?php echo e(route('report-design.destroy', $t)); ?>" style="display:inline"
                                          onsubmit="return confirm('确定删除报表「<?php echo e($t->name); ?>」吗？')">
                                        <?php echo csrf_field(); ?>
                                        <?php echo method_field('DELETE'); ?>
                                        <button type="submit" class="btn btn-sm btn-danger">删除</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/report-design/index.blade.php ENDPATH**/ ?>