<?php $__env->startSection('title', '商城 · 促销活动'); ?>
<?php $__env->startSection('desc', '全场满减 / 折扣活动：时间窗内下单自动应用最优惠方案（与优惠券取大不叠加）'); ?>

<?php $__env->startSection('content'); ?>
    <div class="kpi-grid">
        <div class="kpi"><div class="kpi-label">活动总数</div><div class="kpi-value"><?php echo e($list->total()); ?></div></div>
        <div class="kpi"><div class="kpi-label">生效中</div><div class="kpi-value"><?php echo e($list->where('status', 'active')->count()); ?></div></div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">创建促销活动</h2></div>
        <div class="card-body">
            <form method="post" action="<?php echo e(route('mall.promotions.store')); ?>" class="form-grid">
                <?php echo csrf_field(); ?>
                <div class="field"><label>活动名称</label><input name="name" required maxlength="80" placeholder="如 双十一全场满减"></div>
                <div class="field"><label>类型</label>
                    <select name="type">
                        <option value="full_cut">满减</option>
                        <option value="percent_off">折扣（如 85 = 85 折）</option>
                    </select>
                </div>
                <div class="field"><label>满 X（门槛）</label><input name="threshold" type="number" step="0.01" min="0" required></div>
                <div class="field"><label>减 Y / 折数</label><input name="value" type="number" step="0.01" min="0.01" required></div>
                <div class="field"><label>开始日期</label><input name="starts_at" type="date"></div>
                <div class="field"><label>结束日期</label><input name="ends_at" type="date"></div>
                <div class="field"><label>状态</label>
                    <select name="status">
                        <option value="active">启用</option>
                        <option value="disabled">停用</option>
                    </select>
                </div>
                <div class="field"><label>说明</label><input name="description" maxlength="255" placeholder="活动说明"></div>
                <div class="field" style="align-self:end">
                    <button class="btn btn-primary" type="submit">创建活动</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">活动列表</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                        <tr><th>活动</th><th>规则</th><th>有效期</th><th>状态</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $list; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td><?php echo e($p->name); ?>

                                <?php if($p->description): ?><div class="muted small"><?php echo e($p->description); ?></div><?php endif; ?>
                            </td>
                            <td class="up"><?php echo e($p->label()); ?></td>
                            <td class="muted"><?php echo e($p->starts_at?->format('Y-m-d')); ?> ~ <?php echo e($p->ends_at?->format('Y-m-d') ?: '长期'); ?></td>
                            <td>
                                <?php if($p->isActive()): ?>
                                    <span class="badge badge-success">生效中</span>
                                <?php elseif($p->status === 'active'): ?>
                                    <span class="badge badge-warn">未开始/已结束</span>
                                <?php else: ?>
                                    <span class="badge badge-muted">停用</span>
                                <?php endif; ?>
                            </td>
                            <td class="nowrap">
                                <form method="post" action="<?php echo e(route('mall.promotions.toggle', $p)); ?>" style="display:inline">
                                    <?php echo csrf_field(); ?>
                                    <button class="btn btn-sm" type="submit"><?php echo e($p->status === 'active' ? '停用' : '启用'); ?></button>
                                </form>
                                <form method="post" action="<?php echo e(route('mall.promotions.destroy', $p)); ?>" style="display:inline" onsubmit="return confirm('确认删除该促销活动？')">
                                    <?php echo csrf_field(); ?> <?php echo method_field('delete'); ?>
                                    <button class="btn btn-sm" type="submit">删除</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="5"><div class="empty"><div class="big">🎯</div>还没有促销活动</div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div style="margin-top:12px"><?php echo e($list->links()); ?></div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/mall/promotions.blade.php ENDPATH**/ ?>