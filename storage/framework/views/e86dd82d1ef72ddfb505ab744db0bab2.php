<?php $__env->startSection('title', '新建活动'); ?>
<?php $__env->startSection('desc', '定义营销活动：渠道 / 预算 / 分群规则'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn" href="<?php echo e(route('crm.marketing')); ?>">返回列表</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="card">
        <div class="card-head"><h2 class="card-title">活动信息</h2></div>
        <div class="card-body">
            <form method="post" action="<?php echo e(route('crm.marketing.store')); ?>">
                <?php echo csrf_field(); ?>
                <div class="form-grid">
                    <label class="field">
                        <span class="field-label req">活动名称</span>
                        <input type="text" name="name" maxlength="120" required>
                    </label>
                    <label class="field">
                        <span class="field-label req">渠道</span>
                        <select name="channel" required>
                            <?php $__currentLoopData = $channels; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($ch); ?>"><?php echo e($ch); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </label>
                    <label class="field">
                        <span class="field-label">预算（CNY）</span>
                        <input type="number" name="budget" min="0" step="0.01">
                    </label>
                    <label class="field">
                        <span class="field-label">开始日期</span>
                        <input type="date" name="start_at">
                    </label>
                    <label class="field">
                        <span class="field-label">结束日期</span>
                        <input type="date" name="end_at">
                    </label>
                </div>

                <h3 style="margin:16px 0 8px">分群规则（留空 = 全部未流失/未转化线索）</h3>
                <div class="form-grid">
                    <label class="field">
                        <span class="field-label">来源</span>
                        <input type="text" name="segment_source" maxlength="40" placeholder="展会 / 官网 / 转介绍 / 广告">
                    </label>
                    <label class="field">
                        <span class="field-label">状态</span>
                        <select name="segment_status">
                            <option value="">不限</option>
                            <option value="new">新线索</option>
                            <option value="contacted">已接触</option>
                            <option value="qualified">已验证</option>
                        </select>
                    </label>
                    <label class="field">
                        <span class="field-label">最低评分</span>
                        <input type="number" name="segment_min_score" min="0" max="100" placeholder="0-100">
                    </label>
                </div>

                <label class="field">
                    <span class="field-label">备注</span>
                    <textarea name="remark" rows="2"></textarea>
                </label>

                <div style="margin-top:16px">
                    <button class="btn btn-primary" type="submit">创建活动</button>
                    <a class="btn" href="<?php echo e(route('crm.marketing')); ?>">取消</a>
                </div>
            </form>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH G:\ERP源码_M盘\MornrainERP\resources\views/crm/marketing-form.blade.php ENDPATH**/ ?>