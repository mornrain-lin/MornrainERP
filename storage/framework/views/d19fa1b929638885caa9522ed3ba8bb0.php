<?php $__env->startSection('title', '薪资规则'); ?>
<?php $__env->startSection('desc', '个税起征点 / 累进税率 / 社保公积金比例 / 考勤扣款'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn" href="<?php echo e(route('hr.salary.index')); ?>">← 返回</a>
<?php $__env->stopSection(); ?>

<?php ($b = $rule->tax_brackets); ?>
<?php $__env->startSection('content'); ?>
    <form method="post" action="<?php echo e(route('hr.salary.rules.update')); ?>">
        <?php echo csrf_field(); ?> <?php echo method_field('put'); ?>
        <div class="card">
            <div class="card-head"><h2 class="card-title">基础参数</h2></div>
            <div class="card-body">
                <div class="form-row">
                    <div class="field"><label>规则名称</label><input type="text" name="name" maxlength="60" value="<?php echo e(old('name', $rule->name)); ?>" required></div>
                    <div class="field"><label>个税起征点（月）</label><input type="number" step="0.01" name="tax_threshold" min="0" value="<?php echo e(old('tax_threshold', $rule->tax_threshold)); ?>" required></div>
                </div>
                <div class="form-row">
                    <div class="field"><label>养老个人比例</label><input type="number" step="0.001" name="pension_rate" min="0" max="1" value="<?php echo e(old('pension_rate', $rule->pension_rate)); ?>" required></div>
                    <div class="field"><label>医疗个人比例</label><input type="number" step="0.001" name="medical_rate" min="0" max="1" value="<?php echo e(old('medical_rate', $rule->medical_rate)); ?>" required></div>
                    <div class="field"><label>失业个人比例</label><input type="number" step="0.001" name="unemployment_rate" min="0" max="1" value="<?php echo e(old('unemployment_rate', $rule->unemployment_rate)); ?>" required></div>
                    <div class="field"><label>公积金个人比例</label><input type="number" step="0.001" name="housing_rate" min="0" max="1" value="<?php echo e(old('housing_rate', $rule->housing_rate)); ?>" required></div>
                </div>
                <div class="form-row">
                    <div class="field"><label>迟到单次扣款（¥）</label><input type="number" step="0.01" name="late_deduct" min="0" value="<?php echo e(old('late_deduct', $rule->late_deduct)); ?>" required></div>
                    <div class="field"><label>缺勤单日扣款倍数（×日薪）</label><input type="number" step="0.01" name="deduct_per_day" min="0" max="10" value="<?php echo e(old('deduct_per_day', $rule->deduct_per_day)); ?>" required></div>
                </div>
                <div class="muted" style="font-size:12px">日薪 = 基本工资 / 21.75；社保个人合计 = 养老 + 医疗 + 失业；个税 = 应纳税所得 × 税率 - 速算扣除。</div>
            </div>
        </div>
        <div class="card" style="margin-top:14px">
            <div class="card-head"><h2 class="card-title">月度累进税率表（工资薪金所得）</h2></div>
            <div class="card-body">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>级距上限（元）</th><th>税率</th><th>速算扣除</th></tr></thead>
                        <tbody>
                        <?php for($i = 0; $i < 6; $i++): ?>
                            <?php ($bkt = $b[$i] ?? null); ?>
                            <tr>
                                <td><input type="number" step="0.01" min="0" name="cap<?php echo e($i + 1); ?>" value="<?php echo e(old('cap' . ($i + 1), $bkt['cap'] ?? '')); ?>" placeholder="第<?php echo e($i + 1); ?>级上限（可空）"></td>
                                <td><input type="number" step="0.001" min="0" max="1" name="rate<?php echo e($i + 1); ?>" value="<?php echo e(old('rate' . ($i + 1), $bkt['rate'] ?? 0)); ?>" required></td>
                                <td><input type="number" step="0.01" min="0" name="quick<?php echo e($i + 1); ?>" value="<?php echo e(old('quick' . ($i + 1), $bkt['quick'] ?? 0)); ?>" required></td>
                            </tr>
                        <?php endfor; ?>
                        </tbody>
                    </table>
                </div>
                <div class="muted" style="font-size:12px;margin-top:8px">第 6 行为最高档（45% / 15160），级距上限固定为空（超出 80000 部分适用）。税率表用于月度预扣。</div>
            </div>
        </div>
        <div style="margin-top:14px"><button class="btn btn-primary" type="submit">保存规则</button></div>
    </form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH G:\ERP源码_M盘\MornrainERP\resources\views/hr/salary/rules.blade.php ENDPATH**/ ?>