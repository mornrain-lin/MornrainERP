<?php $__env->startSection('title', '收支流水'); ?>
<?php $__env->startSection('desc', '登记每一笔收入与支出，账户余额自动同步'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn" href="<?php echo e(route('finance.index')); ?>">财务总览</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="card">
        <div class="card-head"><h2 class="card-title">记一笔流水</h2></div>
        <div class="card-body">
            <form method="post" action="<?php echo e(route('finance.flows.store')); ?>" class="inline-form" style="flex-wrap:wrap;gap:10px">
                <?php echo csrf_field(); ?>
                <select name="direction" id="fl-direction" style="width:96px">
                    <option value="expense">支出</option>
                    <option value="income">收入</option>
                </select>
                <select name="category" id="fl-category" style="width:130px"></select>
                <select name="account_id" style="width:150px" required>
                    <option value="">选择账户</option>
                    <?php $__currentLoopData = $accounts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($a->id); ?>"><?php echo e($a->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
                <input type="number" name="amount" step="0.01" min="0.01" placeholder="金额" style="width:110px" required>
                <input type="date" name="occurred_on" value="<?php echo e(date('Y-m-d')); ?>" style="width:150px">
                <input type="text" name="remark" placeholder="备注" style="width:180px">
                <button class="btn btn-primary" type="submit">登记</button>
            </form>
            <div class="muted" style="font-size:12px;margin-top:8px">预付款产生的流水请在「预付款管理」登记，此处用于日常收入 / 支出台账。</div>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <h2 class="card-title">流水列表</h2>
            <form method="get" action="<?php echo e(route('finance.flows')); ?>" class="inline-form">
                <select name="direction" style="width:96px">
                    <option value="">全部</option>
                    <option value="income" <?php echo e($direction === 'income' ? 'selected' : ''); ?>>收入</option>
                    <option value="expense" <?php echo e($direction === 'expense' ? 'selected' : ''); ?>>支出</option>
                </select>
                <select name="account_id" style="width:150px">
                    <option value="">全部账户</option>
                    <?php $__currentLoopData = $accounts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($a->id); ?>" <?php echo e((string) $accountId === (string) $a->id ? 'selected' : ''); ?>><?php echo e($a->name); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
                <button class="btn btn-sm" type="submit">筛选</button>
            </form>
        </div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr><th class="nowrap">日期</th><th>单号</th><th>方向</th><th>分类</th><th>账户</th><th class="num">金额</th><th>操作人</th><th>备注</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $list; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="nowrap mono"><?php echo e($f->occurred_on?->format('Y-m-d')); ?></td>
                            <td class="mono"><?php echo e($f->flow_no); ?></td>
                            <td>
                                <span class="badge <?php echo e($f->direction === 'income' ? 'badge-success' : 'badge-info'); ?>">
                                    <?php echo e(\App\Models\FinanceFlow::directionLabel($f->direction)); ?>

                                </span>
                            </td>
                            <td><?php echo e(\App\Models\FinanceFlow::categoryLabel($f->category)); ?></td>
                            <td class="muted"><?php echo e($f->account?->name ?? '—'); ?></td>
                            <td class="num strong <?php echo e($f->direction === 'income' ? 'up' : 'down'); ?>">
                                <?php echo e($f->direction === 'income' ? '+' : '−'); ?>¥<?php echo e(number_format($f->amount, 2)); ?>

                            </td>
                            <td class="muted"><?php echo e($f->creator?->name ?? '—'); ?></td>
                            <td class="muted" style="font-size:12px"><?php echo e(\Illuminate\Support\Str::limit($f->remark, 24) ?: '—'); ?></td>
                            <td class="nowrap">
                                <?php if($f->category !== \App\Models\FinanceFlow::CAT_PREPAY): ?>
                                    <form method="post" action="<?php echo e(route('finance.flows.destroy', $f)); ?>" class="inline-form" onsubmit="return confirm('删除后账户余额会相应冲销，确认？')">
                                        <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
                                        <button class="btn btn-sm btn-danger" type="submit">删除</button>
                                    </form>
                                <?php else: ?>
                                    <span class="muted" style="font-size:11px">预付</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="9"><div class="empty"><div class="big">📊</div>暂无流水</div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php if($list->hasPages()): ?>
            <div class="pagination-wrap"><?php echo e($list->links()); ?></div>
        <?php endif; ?>
    </div>

    <script>
        (function () {
            var cats = {
                income: {sales: '销售收入', refund_in: '退款收回', other_in: '其他收入'},
                expense: {purchase: '采购支出', shipping: '物流费用', ad: '广告费用', commission: '平台佣金', fee: '支付手续费', refund_out: '退款支出', other_out: '其他支出'}
            };
            var dirSel = document.getElementById('fl-direction');
            var catSel = document.getElementById('fl-category');
            function render() {
                var map = cats[dirSel.value] || cats.expense;
                catSel.innerHTML = '';
                for (var k in map) {
                    var o = document.createElement('option');
                    o.value = k; o.textContent = map[k];
                    catSel.appendChild(o);
                }
            }
            dirSel.addEventListener('change', render);
            render();
        })();
    </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/finance/flows.blade.php ENDPATH**/ ?>