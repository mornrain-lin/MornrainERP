<?php $__env->startSection('title', '财务总览'); ?>
<?php $__env->startSection('desc', '资金账户 · 本月收支 · 净额 · 资金占用'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn btn-primary" href="<?php echo e(route('finance.flows')); ?>">＋ 记一笔流水</a>
    <a class="btn" href="<?php echo e(route('finance.reconciliations')); ?>">对账</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="kpi-grid">
        <div class="kpi kpi-accent">
            <div class="kpi-label">账户总余额</div>
            <div class="kpi-value">¥<?php echo e(number_format($totalBalance, 2)); ?></div>
            <div class="kpi-foot"><?php echo e($accounts->count()); ?> 个启用账户</div>
        </div>
        <div class="kpi kpi-accent red">
            <div class="kpi-label">本月收入</div>
            <div class="kpi-value up">¥<?php echo e(number_format($income, 2)); ?></div>
            <div class="kpi-foot"><?php echo e(now()->format('Y 年 m 月')); ?></div>
        </div>
        <div class="kpi kpi-accent green">
            <div class="kpi-label">本月支出</div>
            <div class="kpi-value down">¥<?php echo e(number_format($expense, 2)); ?></div>
            <div class="kpi-foot"><?php echo e(now()->format('Y 年 m 月')); ?></div>
        </div>
        <div class="kpi kpi-accent amber">
            <div class="kpi-label">本月净额</div>
            <div class="kpi-value <?php echo e(($income - $expense) >= 0 ? 'up' : 'down'); ?>">
                <?php echo e(($income - $expense) >= 0 ? '+' : ''); ?>¥<?php echo e(number_format($income - $expense, 2)); ?>

            </div>
            <div class="kpi-foot">收入 − 支出</div>
        </div>
    </div>

    <?php if($openPrepay > 0): ?>
        <div class="alert alert-ok">
            <span>💰</span>
            <span>供应商预付款未核销占用资金 <span class="strong up">¥<?php echo e(number_format($openPrepay, 2)); ?></span>（付出去尚未冲抵的成本）</span>
        </div>
    <?php endif; ?>

    <div class="grid grid-2" style="margin-top:18px">
        <div class="card">
            <div class="card-head"><h2 class="card-title">资金账户</h2><a class="muted" href="<?php echo e(route('finance.accounts')); ?>" style="font-size:12px">管理 →</a></div>
            <div class="card-body tight">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>账户</th><th>类型</th><th class="num">余额</th></tr></thead>
                        <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = $accounts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr>
                                <td class="strong"><?php echo e($a->name); ?></td>
                                <td class="muted"><?php echo e(\App\Models\FinanceAccount::typeLabel($a->type)); ?></td>
                                <td class="num strong"><?php echo e($a->balance < 0 ? '' : ''); ?>¥<?php echo e(number_format($a->balance, 2)); ?></td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr><td colspan="3" class="empty">还没有资金账户，先去<a href="<?php echo e(route('finance.accounts')); ?>">新建</a></td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><h2 class="card-title">最近对账</h2><a class="muted" href="<?php echo e(route('finance.reconciliations')); ?>" style="font-size:12px">全部 →</a></div>
            <div class="card-body tight">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>账户</th><th class="num">账面</th><th class="num">实盘</th><th>结果</th></tr></thead>
                        <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = $recons; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr>
                                <td><?php echo e($r->account?->name ?? '—'); ?></td>
                                <td class="num">¥<?php echo e(number_format($r->system_balance, 2)); ?></td>
                                <td class="num">¥<?php echo e(number_format($r->actual_balance, 2)); ?></td>
                                <td><span class="badge badge-<?php echo e($r->statusTone($r->status)); ?>"><?php echo e($r->statusLabel($r->status)); ?></span></td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr><td colspan="4" class="empty">暂无对账记录</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">近期流水</h2><a class="muted" href="<?php echo e(route('finance.flows')); ?>" style="font-size:12px">全部 →</a></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr><th class="nowrap">日期</th><th>单号</th><th>账户</th><th>分类</th><th class="num">金额</th><th>操作人</th><th>备注</th></tr>
                    </thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $recent; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="nowrap mono"><?php echo e($f->occurred_on?->format('m-d')); ?></td>
                            <td class="mono"><?php echo e($f->flow_no); ?></td>
                            <td class="muted"><?php echo e($f->account?->name ?? '—'); ?></td>
                            <td><?php echo e(\App\Models\FinanceFlow::categoryLabel($f->category)); ?></td>
                            <td class="num strong <?php echo e($f->direction === 'income' ? 'up' : 'down'); ?>">
                                <?php echo e($f->direction === 'income' ? '+' : '−'); ?>¥<?php echo e(number_format($f->amount, 2)); ?>

                            </td>
                            <td class="muted"><?php echo e($f->creator?->name ?? '—'); ?></td>
                            <td class="muted" style="font-size:12px"><?php echo e(\Illuminate\Support\Str::limit($f->remark, 20) ?: '—'); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="7"><div class="empty"><div class="big">¥</div>还没有流水，记第一笔开始记账</div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/finance/index.blade.php ENDPATH**/ ?>