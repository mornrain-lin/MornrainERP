<?php $__env->startSection('title', '账务台账'); ?>
<?php $__env->startSection('desc', '账户明细账 · 科目总账 · 期间流水查询导出'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn" href="<?php echo e(route('finance.flows')); ?>">收支流水</a>
    <a class="btn btn-primary" href="<?php echo e(route('finance.ledger.export', ['date_from' => $from, 'date_to' => $to, 'account_id' => $accountId])); ?>">⇪ 导出 CSV</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="card">
        <div class="card-body">
            <form method="get" action="<?php echo e(route('finance.ledger')); ?>" class="inline-form" style="flex-wrap:wrap;gap:10px">
                <label>从 <input type="date" name="date_from" value="<?php echo e($from); ?>"></label>
                <label>到 <input type="date" name="date_to" value="<?php echo e($to); ?>"></label>
                <select name="account_id" style="width:160px">
                    <option value="">全部账户</option>
                    <?php $__currentLoopData = $accounts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($a->id); ?>" <?php echo e((string) $accountId === (string) $a->id ? 'selected' : ''); ?>><?php echo e($a->name); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
                <button class="btn btn-primary btn-sm" type="submit">查询</button>
                <span class="muted" style="font-size:12px">默认统计本月</span>
            </form>
        </div>
    </div>

    <div class="kpi-grid">
        <div class="kpi">
            <div class="kpi-label">期间收入合计</div>
            <div class="kpi-value up">¥<?php echo e(number_format($sumIn, 2)); ?></div>
        </div>
        <div class="kpi">
            <div class="kpi-label">期间支出合计</div>
            <div class="kpi-value down">¥<?php echo e(number_format($sumOut, 2)); ?></div>
        </div>
        <div class="kpi">
            <div class="kpi-label">期间净额</div>
            <div class="kpi-value <?php echo e($sumIn - $sumOut >= 0 ? 'up' : 'down'); ?>">¥<?php echo e(number_format($sumIn - $sumOut, 2)); ?></div>
        </div>
        <div class="kpi">
            <div class="kpi-label">期末总余额</div>
            <div class="kpi-value">¥<?php echo e(number_format($ledgerRows->sum('closing'), 2)); ?></div>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">账户明细账</h2><span class="muted"><?php echo e($from); ?> ~ <?php echo e($to); ?></span></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr><th>账户</th><th>类型</th><th class="num">期初余额</th><th class="num">期间收入</th><th class="num">期间支出</th><th class="num">期末余额</th><th class="num">流水数</th></tr>
                    </thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $ledgerRows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="strong"><?php echo e($row['account']->name); ?></td>
                            <td class="muted"><?php echo e($row['account']->typeLabel()); ?></td>
                            <td class="num">¥<?php echo e(number_format($row['opening'], 2)); ?></td>
                            <td class="num up">¥<?php echo e(number_format($row['income'], 2)); ?></td>
                            <td class="num down">¥<?php echo e(number_format($row['expense'], 2)); ?></td>
                            <td class="num strong">¥<?php echo e(number_format($row['closing'], 2)); ?></td>
                            <td class="num muted"><?php echo e($row['flows']); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="7"><div class="empty"><div class="big">🏦</div>暂无资金账户</div></td></tr>
                    <?php endif; ?>
                    </tbody>
                    <tfoot>
                    <tr>
                        <td colspan="2" class="strong">合计</td>
                        <td class="num strong">¥<?php echo e(number_format($ledgerRows->sum('opening'), 2)); ?></td>
                        <td class="num strong up">¥<?php echo e(number_format($ledgerRows->sum('income'), 2)); ?></td>
                        <td class="num strong down">¥<?php echo e(number_format($ledgerRows->sum('expense'), 2)); ?></td>
                        <td class="num strong">¥<?php echo e(number_format($ledgerRows->sum('closing'), 2)); ?></td>
                        <td class="num strong"><?php echo e($ledgerRows->sum('flows')); ?></td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">科目总账</h2><span class="muted">按收支分类汇总期间发生额</span></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>科目</th><th>方向</th><th class="num">发生额</th><th class="num">笔数</th><th style="width:220px">占比</th></tr></thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $byCategory; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="strong"><?php echo e(\App\Models\FinanceFlow::categoryLabel($c->category)); ?></td>
                            <td><span class="badge badge-<?php echo e($c->direction === 'income' ? 'success' : 'warn'); ?>"><?php echo e(\App\Models\FinanceFlow::directionLabel($c->direction)); ?></span></td>
                            <td class="num strong">¥<?php echo e(number_format($c->total, 2)); ?></td>
                            <td class="num muted"><?php echo e($c->cnt); ?></td>
                            <td>
                                <div class="bar-track"><div class="bar-fill" style="width: <?php echo e(round((float) $c->total / $maxCatTotal * 100, 1)); ?>%"></div></div>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="5"><div class="empty"><div class="big">📊</div>该期间暂无流水</div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">期间流水明细</h2><span class="muted">最近 30 笔 / 页</span></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr><th class="nowrap">日期</th><th>单号</th><th>账户</th><th>科目</th><th class="num">金额</th><th>备注</th></tr>
                    </thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $flows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="nowrap mono"><?php echo e($f->occurred_on?->format('Y-m-d')); ?></td>
                            <td class="mono"><?php echo e($f->flow_no); ?></td>
                            <td><?php echo e($f->account?->name ?? '—'); ?></td>
                            <td><span class="badge badge-<?php echo e($f->direction === 'income' ? 'success' : 'warn'); ?>"><?php echo e($f->categoryLabel($f->category)); ?></span></td>
                            <td class="num strong <?php echo e($f->direction === 'income' ? 'up' : 'down'); ?>"><?php echo e($f->direction === 'income' ? '+' : '−'); ?>¥<?php echo e(number_format($f->amount, 2)); ?></td>
                            <td class="muted"><?php echo e(\Illuminate\Support\Str::limit($f->remark, 40) ?: '—'); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="6"><div class="empty"><div class="big">📒</div>该期间暂无流水</div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php if($flows->hasPages()): ?>
            <div class="pagination-wrap"><?php echo e($flows->links()); ?></div>
        <?php endif; ?>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/finance/ledger.blade.php ENDPATH**/ ?>