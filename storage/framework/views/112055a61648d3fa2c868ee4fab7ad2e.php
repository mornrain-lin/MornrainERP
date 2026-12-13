<?php $__env->startSection('title', '组织架构'); ?>
<?php $__env->startSection('desc', '多组织核算 · 三级结构（集团 → 公司 → 部门）'); ?>

<?php $__env->startSection('content'); ?>
<div class="card">
    <div class="card-head">
        <h2 class="card-title">组织树</h2>
        <div class="card-actions">
            <a class="btn btn-primary btn-sm" href="<?php echo e(route('organizations.create')); ?>">+ 新建顶级组织</a>
            <form method="POST" action="<?php echo e(route('organizations.rebuild')); ?>" style="display:inline">
                <?php echo csrf_field(); ?>
                <button class="btn btn-sm" type="submit" onclick="return confirm('确认重建全部路径？')">重建路径</button>
            </form>
        </div>
    </div>
    <div class="card-body">
        <?php if($nodes->isEmpty()): ?>
            <p class="muted">暂无组织，请先创建。</p>
        <?php else: ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>名称</th>
                        <th>类型</th>
                        <th>编码</th>
                        <th>层级</th>
                        <th>状态</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__currentLoopData = $nodes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr>
                            <td style="padding-left:<?php echo e($n->level * 22); ?>px">
                                <?php if($n->level > 0): ?><span class="muted">└</span><?php endif; ?>
                                <strong><?php echo e($n->name); ?></strong>
                                <?php if($n->code === 'ROOT'): ?><span class="badge badge-muted">系统根</span><?php endif; ?>
                            </td>
                            <td><?php echo e(App\Models\Organization::TYPES[$n->type] ?? $n->type); ?></td>
                            <td class="muted"><?php echo e($n->code ?: '—'); ?></td>
                            <td><?php echo e($n->level); ?></td>
                            <td>
                                <?php if($n->status): ?>
                                    <span class="badge badge-ok">启用</span>
                                <?php else: ?>
                                    <span class="badge badge-muted">停用</span>
                                <?php endif; ?>
                            </td>
                            <td class="row-actions">
                                <a class="btn btn-sm" href="<?php echo e(route('organizations.create', ['parent_id' => $n->id])); ?>">加下级</a>
                                <a class="btn btn-sm" href="<?php echo e(route('organizations.edit', $n)); ?>">编辑</a>
                                <?php if($n->code !== 'ROOT'): ?>
                                    <form method="POST" action="<?php echo e(route('organizations.destroy', $n)); ?>" style="display:inline"
                                          onsubmit="return confirm('确认删除「<?php echo e($n->name); ?>」？')">
                                        <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
                                        <button class="btn btn-sm btn-danger" type="submit">删除</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/organization/index.blade.php ENDPATH**/ ?>