<?php $__env->startSection('title', '客户管理'); ?>
<?php $__env->startSection('desc', 'B 端客户档案 · 联系人 · 等级 · 成交概览'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn" href="<?php echo e(route('sales.orders')); ?>">销售订单</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="card">
        <div class="card-head"><h2 class="card-title">客户列表</h2><div class="card-desc">CRM 雏形：档案 + 成交订单数</div></div>
        <div class="card-body">
            <form method="post" action="<?php echo e(route('sales.customers.store')); ?>" class="inline-form" style="flex-wrap:wrap;gap:10px;margin-bottom:14px">
                <?php echo csrf_field(); ?>
                <input type="text" name="name" placeholder="客户名称" required style="width:180px">
                <input type="text" name="contact" placeholder="联系人" style="width:110px">
                <input type="text" name="phone" placeholder="电话" style="width:130px">
                <input type="text" name="email" placeholder="邮箱" style="width:170px">
                <select name="level" style="width:96px">
                    <option value="normal">普通</option>
                    <option value="vip">VIP</option>
                    <option value="gold">金牌</option>
                </select>
                <button class="btn btn-sm btn-primary" type="submit">＋ 新建客户</button>
            </form>
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>名称</th><th>联系人</th><th>电话</th><th>邮箱</th><th>等级</th><th class="num">订单数</th><th>状态</th><th>操作</th></tr></thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $customers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="strong"><?php echo e($c->name); ?><div class="muted" style="font-size:11px"><?php echo e($c->address); ?></div></td>
                            <td class="muted"><?php echo e($c->contact ?? '—'); ?></td>
                            <td class="muted"><?php echo e($c->phone ?? '—'); ?></td>
                            <td class="muted"><?php echo e($c->email ?? '—'); ?></td>
                            <td><span class="badge <?php echo e($c->level === 'gold' ? 'badge-warn' : ($c->level === 'vip' ? 'badge-info' : 'badge-muted')); ?>"><?php echo e(\App\Models\Customer::levelLabel($c->level)); ?></span></td>
                            <td class="num"><?php echo e($c->sale_orders_count); ?></td>
                            <td>
                                <?php if($c->is_active): ?>
                                    <span class="badge badge-success">启用</span>
                                <?php else: ?>
                                    <span class="badge badge-muted">停用</span>
                                <?php endif; ?>
                            </td>
                            <td class="nowrap">
                                <form method="post" action="<?php echo e(route('sales.customers.toggle', $c)); ?>" class="inline-form">
                                    <?php echo csrf_field(); ?>
                                    <button class="btn btn-sm" type="submit"><?php echo e($c->is_active ? '停用' : '启用'); ?></button>
                                </form>
                                <form method="post" action="<?php echo e(route('sales.customers.destroy', $c)); ?>" class="inline-form" onsubmit="return confirm('确认删除该客户？')">
                                    <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
                                    <button class="btn btn-sm btn-danger" type="submit">删除</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="8" class="empty">还没有客户，先在上面新建一个</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/sales/customers.blade.php ENDPATH**/ ?>