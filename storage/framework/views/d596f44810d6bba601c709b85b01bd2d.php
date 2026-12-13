<?php $__env->startSection('title', '报表：'.$template->name); ?>
<?php $__env->startSection('desc', '运行结果（'.($source['label'] ?? $template->data_source).' 数据源）'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn" href="<?php echo e(route('report-design.index')); ?>">返回列表</a>
    <a class="btn" href="<?php echo e(route('report-design.edit', $template)); ?>">设计</a>
    <a class="btn btn-primary" href="<?php echo e(route('report-design.export', $template).(count($input) ? '?'.http_build_query($input) : '')); ?>">导出 CSV</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <?php if(session('success')): ?>
        <div class="alert alert-ok"><?php echo e(session('success')); ?></div>
    <?php endif; ?>

    <div class="kpi-grid">
        <div class="kpi"><div class="kpi-label">报表</div><div class="kpi-value"><?php echo e($template->name); ?></div><div class="kpi-foot"><?php echo e($template->description ?: '—'); ?></div></div>
        <div class="kpi"><div class="kpi-label">数据源</div><div class="kpi-value"><?php echo e($source['label']); ?></div><div class="kpi-foot"><?php echo e($template->code); ?></div></div>
        <div class="kpi"><div class="kpi-label">行数</div><div class="kpi-value"><?php echo e($rows->count()); ?></div><div class="kpi-foot"><?php echo e($rows->count() >= 200 ? '最多展示 200 行' : '当前结果'); ?></div></div>
    </div>

    <?php if(count($template->filters)): ?>
        <div class="card">
            <div class="card-head"><h2 class="card-title">筛选条件</h2></div>
            <div class="card-body">
                <form method="GET" action="<?php echo e(route('report-design.show', $template)); ?>" class="form-grid">
                    <?php
                        $dateFields = collect($source['fields'])->where('type', 'datetime')->pluck('field')->all();
                    ?>
                    <?php $__currentLoopData = $template->filters; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $filter): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php
                            $isDate = in_array($filter['field'], $dateFields);
                        ?>
                        <div class="field">
                            <label class="field-label"><?php echo e($filter['label']); ?></label>
                            <?php if($filter['operator'] === 'between' && $isDate): ?>
                                <div style="display:flex;gap:6px">
                                    <input type="date" name="<?php echo e($filter['field']); ?>_from" value="<?php echo e($input[$filter['field'].'_from'] ?? ''); ?>">
                                    <span class="muted" style="align-self:center">至</span>
                                    <input type="date" name="<?php echo e($filter['field']); ?>_to" value="<?php echo e($input[$filter['field'].'_to'] ?? ''); ?>">
                                </div>
                            <?php elseif($filter['operator'] === 'between'): ?>
                                <div style="display:flex;gap:6px">
                                    <input type="number" name="<?php echo e($filter['field']); ?>_min" value="<?php echo e($input[$filter['field'].'_min'] ?? ''); ?>" placeholder="最小值">
                                    <span class="muted" style="align-self:center">至</span>
                                    <input type="number" name="<?php echo e($filter['field']); ?>_max" value="<?php echo e($input[$filter['field'].'_max'] ?? ''); ?>" placeholder="最大值">
                                </div>
                            <?php else: ?>
                                <input type="text" name="<?php echo e($filter['field']); ?>" value="<?php echo e($input[$filter['field']] ?? ''); ?>">
                            <?php endif; ?>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    <div class="field field-full">
                        <button type="submit" class="btn btn-primary">查询</button>
                        <a class="btn" href="<?php echo e(route('report-design.show', $template)); ?>">重置</a>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-head"><h2 class="card-title">结果明细</h2></div>
        <div class="card-body tight">
            <?php if($rows->isEmpty()): ?>
                <div class="empty"><div class="big">📊</div>无匹配数据，请调整筛选条件</div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>#</th>
                            <?php $__currentLoopData = $columns; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $col): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <th><?php echo e($col['label']); ?></th>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tr>
                        </thead>
                        <tbody>
                        <?php $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr>
                                <td class="num"><?php echo e($i + 1); ?></td>
                                <?php $__currentLoopData = $columns; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $col): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <td <?php if(in_array($col['type'], ['money', 'number'])): ?> class="num" <?php endif; ?>><?php echo e(\App\Services\ReportDesign\ReportDesignService::formatValue($row->{$col['field']} ?? null, $col['type'])); ?></td>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH G:\ERP源码_M盘\MornrainERP\resources\views/report-design/show.blade.php ENDPATH**/ ?>