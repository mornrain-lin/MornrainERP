<?php $__env->startSection('title', '预付款管理'); ?>
<?php $__env->startSection('desc', '预付供应商款 / 预收客户款，支持核销与取消退回'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn" href="<?php echo e(route('finance.index')); ?>">财务总览</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="card">
        <div class="card-head"><h2 class="card-title">登记预付 / 预收</h2></div>
        <div class="card-body">
            <form method="post" action="<?php echo e(route('finance.prepayments.store')); ?>" class="inline-form" style="flex-wrap:wrap;gap:10px">
                <?php echo csrf_field(); ?>
                <select name="direction" style="width:120px">
                    <option value="out">预付供应商</option>
                    <option value="in">预收客户</option>
                </select>
                <input type="text" name="party_name" placeholder="供应商 / 客户名称" required style="width:200px">
                <select name="account_id" style="width:150px" required>
                    <option value="">资金账户</option>
                    <?php $__currentLoopData = $accounts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($a->id); ?>"><?php echo e($a->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
                <input type="number" name="amount" step="0.01" min="0.01" placeholder="金额" style="width:110px" required>
                <input type="date" name="occurred_on" value="<?php echo e(date('Y-m-d')); ?>" style="width:150px">
                <input type="text" name="remark" placeholder="备注" style="width:160px">
                <button class="btn btn-primary" type="submit">登记</button>
            </form>
            <div class="muted" style="font-size:12px;margin-top:8px">
                登记即发生资金流转（预付=账户支出，预收=账户收入）；「核销」消耗额度但不再动余额，「取消」会把资金退回账户。
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">预付 / 预收列表</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr>
                        <th>单号</th><th>类型</th><th>对方</th><th class="num">金额</th><th class="num">已核销</th>
                        <th class="num">未核销</th><th>状态</th><th>账户</th><th class="nowrap">日期</th><th>操作</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $list; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="mono"><?php echo e($p->prepay_no); ?></td>
                            <td>
                                <span class="badge <?php echo e($p->direction === 'out' ? 'badge-info' : 'badge-success'); ?>">
                                    <?php echo e(\App\Models\FinancePrepayment::directionLabel($p->direction)); ?>

                                </span>
                            </td>
                            <td><?php echo e($p->party_name); ?></td>
                            <td class="num">¥<?php echo e(number_format($p->amount, 2)); ?></td>
                            <td class="num muted">¥<?php echo e(number_format($p->used_amount, 2)); ?></td>
                            <td class="num strong <?php echo e($p->remaining > 0 ? 'up' : 'muted'); ?>">¥<?php echo e(number_format($p->remaining, 2)); ?></td>
                            <td><span class="badge badge-<?php echo e($p->statusTone($p->status)); ?>"><?php echo e($p->statusLabel($p->status)); ?></span></td>
                            <td class="muted"><?php echo e($p->account?->name ?? '—'); ?></td>
                            <td class="nowrap mono"><?php echo e($p->occurred_on?->format('Y-m-d')); ?></td>
                            <td class="nowrap">
                                <?php if(in_array($p->status, [\App\Models\FinancePrepayment::STATUS_PENDING, \App\Models\FinancePrepayment::STATUS_PARTIAL])): ?>
                                    <form method="post" action="<?php echo e(route('finance.prepayments.apply', $p)); ?>" class="inline-form">
                                        <?php echo csrf_field(); ?>
                                        <input type="number" name="amount" step="0.01" min="0.01" max="<?php echo e($p->remaining); ?>" placeholder="核销额" style="width:88px" required>
                                        <button class="btn btn-sm" type="submit">核销</button>
                                    </form>
                                <?php endif; ?>
                                <?php if($p->status === \App\Models\FinancePrepayment::STATUS_PENDING): ?>
                                    <form method="post" action="<?php echo e(route('finance.prepayments.cancel', $p)); ?>" class="inline-form" onsubmit="return confirm('确认取消？资金将退回账户。')">
                                        <?php echo csrf_field(); ?>
                                        <button class="btn btn-sm btn-danger" type="submit">取消</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="10"><div class="empty"><div class="big">💰</div>暂无预付款 / 预收款</div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php if($list->hasPages()): ?>
            <div class="pagination-wrap"><?php echo e($list->links()); ?></div>
        <?php endif; ?>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/finance/prepayments.blade.php ENDPATH**/ ?>