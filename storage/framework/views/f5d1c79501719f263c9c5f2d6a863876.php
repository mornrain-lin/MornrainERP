<?php $__env->startSection('title', '资金账户'); ?>
<?php $__env->startSection('desc', '现金 / 银行 / 支付宝 / 微信等资金账户与余额'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn" href="<?php echo e(route('finance.index')); ?>">财务总览</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="card">
        <div class="card-head"><h2 class="card-title">账户列表</h2><div class="card-desc">余额随收支流水自动更新</div></div>
        <div class="card-body">
            <form method="post" action="<?php echo e(route('finance.accounts.store')); ?>" class="inline-form" style="flex-wrap:wrap;gap:10px;margin-bottom:14px">
                <?php echo csrf_field(); ?>
                <input type="text" name="name" placeholder="账户名称，如：工商银行基本户" required style="width:240px">
                <select name="type" style="width:120px">
                    <option value="cash">现金</option>
                    <option value="bank" selected>银行</option>
                    <option value="alipay">支付宝</option>
                    <option value="wechat">微信</option>
                    <option value="other">其他</option>
                </select>
                <?php if($orgs->isNotEmpty()): ?>
                    <select name="organization_id" style="width:170px" title="账户归属组织（内部往来要求账户归属与所选组织一致）">
                        <?php $__currentLoopData = $orgs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $org): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($org->id); ?>" <?php if((string) old('organization_id', \App\Support\OrgContext::id() ?? $orgs->first()->id) === (string) $org->id): echo 'selected'; endif; ?>>
                                <?php echo e(str_repeat('— ', $org->level)); ?><?php echo e($org->name); ?>

                            </option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                <?php endif; ?>
                <button class="btn btn-sm btn-primary" type="submit">＋ 新建账户</button>
            </form>
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>名称</th><th>类型</th><th>归属组织</th><th class="num">余额</th><th class="num">流水数</th><th>状态</th><th>操作</th></tr></thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $accounts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="strong"><?php echo e($a->name); ?><div class="muted" style="font-size:11px"><?php echo e($a->note); ?></div></td>
                            <td class="muted"><?php echo e(\App\Models\FinanceAccount::typeLabel($a->type)); ?></td>
                            <td class="muted"><?php echo e($a->organization?->name ?? '—'); ?></td>
                            <td class="num strong <?php echo e($a->balance < 0 ? 'down' : ''); ?>">¥<?php echo e(number_format($a->balance, 2)); ?></td>
                            <td class="num"><?php echo e($a->flows_count); ?></td>
                            <td>
                                <?php if($a->is_active): ?>
                                    <span class="badge badge-success">启用</span>
                                <?php else: ?>
                                    <span class="badge badge-muted">停用</span>
                                <?php endif; ?>
                            </td>
                            <td class="nowrap">
                                <form method="post" action="<?php echo e(route('finance.accounts.toggle', $a)); ?>" class="inline-form">
                                    <?php echo csrf_field(); ?>
                                    <button class="btn btn-sm" type="submit"><?php echo e($a->is_active ? '停用' : '启用'); ?></button>
                                </form>
                                <form method="post" action="<?php echo e(route('finance.accounts.destroy', $a)); ?>" class="inline-form" onsubmit="return confirm('确认删除该账户？')">
                                    <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
                                    <button class="btn btn-sm btn-danger" type="submit">删除</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="7" class="empty">还没有账户，先在上面新建一个</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/finance/accounts.blade.php ENDPATH**/ ?>