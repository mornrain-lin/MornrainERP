<?php $__env->startSection('title', '内部往来'); ?>
<?php $__env->startSection('desc', '组织间资金划拨登记 · 合并报表抵消依据'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn" href="<?php echo e(route('consolidation.index')); ?>">查看合并报表</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="card">
        <div class="card-head">
            <h2 class="card-title">登记内部往来</h2>
            <span class="muted small">自动生成付款方支出 / 收款方收入两条镜像流水</span>
        </div>
        <div class="card-body">
            <form method="post" action="<?php echo e(route('intercompany.store')); ?>">
                <?php echo csrf_field(); ?>
                <div class="form-grid">
                    <div class="field">
                        <label>付款方组织</label>
                        <select name="from_organization_id" required>
                            <option value="">请选择</option>
                            <?php $__currentLoopData = $orgs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $org): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($org->id); ?>" <?php if(old('from_organization_id') == $org->id): echo 'selected'; endif; ?>><?php echo e(str_repeat('— ', $org->level)); ?><?php echo e($org->name); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <div class="field">
                        <label>收款方组织</label>
                        <select name="to_organization_id" required>
                            <option value="">请选择</option>
                            <?php $__currentLoopData = $orgs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $org): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($org->id); ?>" <?php if(old('to_organization_id') == $org->id): echo 'selected'; endif; ?>><?php echo e(str_repeat('— ', $org->level)); ?><?php echo e($org->name); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <div class="field">
                        <label>付款账户（须属付款方组织）</label>
                        <select name="from_account_id" required>
                            <option value="">请选择</option>
                            <?php $__currentLoopData = $orgs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $org): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php if(($accounts[$org->id] ?? null)?->isNotEmpty()): ?>
                                    <optgroup label="<?php echo e($org->name); ?>">
                                        <?php $__currentLoopData = $accounts[$org->id]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <option value="<?php echo e($a->id); ?>" <?php if(old('from_account_id') == $a->id): echo 'selected'; endif; ?>><?php echo e($a->name); ?> · ¥<?php echo e(number_format((float) $a->balance, 2)); ?></option>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </optgroup>
                                <?php endif; ?>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <div class="field">
                        <label>收款账户（须属收款方组织）</label>
                        <select name="to_account_id" required>
                            <option value="">请选择</option>
                            <?php $__currentLoopData = $orgs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $org): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php if(($accounts[$org->id] ?? null)?->isNotEmpty()): ?>
                                    <optgroup label="<?php echo e($org->name); ?>">
                                        <?php $__currentLoopData = $accounts[$org->id]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <option value="<?php echo e($a->id); ?>" <?php if(old('to_account_id') == $a->id): echo 'selected'; endif; ?>><?php echo e($a->name); ?> · ¥<?php echo e(number_format((float) $a->balance, 2)); ?></option>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </optgroup>
                                <?php endif; ?>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <div class="field">
                        <label>金额（CNY）</label>
                        <input type="number" name="amount" step="0.01" min="0.01" value="<?php echo e(old('amount')); ?>" required>
                    </div>
                    <div class="field">
                        <label>发生日期</label>
                        <input type="date" name="occurred_on" value="<?php echo e(old('occurred_on', now()->toDateString())); ?>">
                    </div>
                    <div class="field">
                        <label>往来类型</label>
                        <select name="category" required>
                            <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($key); ?>" <?php if(old('category', 'transfer') === $key): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <div class="field">
                        <label>备注</label>
                        <input type="text" name="remark" maxlength="255" value="<?php echo e(old('remark')); ?>" placeholder="如：总部代垫货款 / 月度管理费分摊">
                    </div>
                </div>
                <div class="btn-row">
                    <button class="btn btn-primary" type="submit">登记并生成镜像流水</button>
                    <span class="muted small">付款方余额减少、收款方余额增加；两侧独立账簿各自平衡</span>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <h2 class="card-title">内部往来台账</h2>
            <span class="muted small">已作废的记录保留作审计，但不再参与合并抵消</span>
        </div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr><th>单号</th><th>发生日</th><th>付款方 → 收款方</th><th>类型</th><th class="num">金额</th><th>状态</th><th>操作</th></tr>
                    </thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $list; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $txn): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="mono"><?php echo e($txn->txn_no); ?></td>
                            <td class="muted"><?php echo e($txn->occurred_on?->format('Y-m-d')); ?></td>
                            <td class="strong"><?php echo e($txn->fromOrganization?->name ?? '—'); ?> → <?php echo e($txn->toOrganization?->name ?? '—'); ?></td>
                            <td class="muted"><?php echo e(\App\Models\OrgIntercompanyTransaction::categoryLabel($txn->category)); ?></td>
                            <td class="num strong">¥<?php echo e(number_format((float) $txn->amount, 2)); ?></td>
                            <td>
                                <?php if($txn->isConfirmed()): ?>
                                    <span class="badge badge-success">已确认</span>
                                <?php else: ?>
                                    <span class="badge badge-muted">已作废</span>
                                <?php endif; ?>
                            </td>
                            <td class="nowrap">
                                <?php if($txn->isConfirmed()): ?>
                                    <form method="post" action="<?php echo e(route('intercompany.cancel', $txn)); ?>" onsubmit="return confirm('作废将红冲两条镜像流水并回滚账户余额，确认继续？')">
                                        <?php echo csrf_field(); ?>
                                        <button class="btn btn-sm btn-danger" type="submit">作废红冲</button>
                                    </form>
                                <?php else: ?>
                                    <span class="muted small">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="7"><div class="empty"><div class="big">⇄</div>暂无内部往来登记</div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="pagination-wrap"><?php echo e($list->links()); ?></div>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">抵消口径</h2></div>
        <div class="card-body small muted" style="line-height:1.9">
            <div>· 每笔登记生成两条等额反向流水，分别带上各自组织标记与同一个内部往来编号。</div>
            <div>· 合并报表仅在<strong>两端都在合并范围内</strong>时成对剔除这两条流水；只覆盖一端时保留，视同对外往来。</div>
            <div>· 手工录入的收支流水不会被自动抵消——抵消<strong>只以本页登记为准</strong>，避免误把真实外部交易抵掉。</div>
            <div>· 内部往来镜像流水不能在「收支流水」页单独删除，须在本页作废，以保证配对完整。</div>
            <div>· 作废为红冲操作：反向冲销两条流水对应的账户余额后删除流水，登记置为已作废并保留审计记录。</div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/intercompany/index.blade.php ENDPATH**/ ?>