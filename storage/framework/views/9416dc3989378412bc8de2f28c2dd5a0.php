<?php $__env->startSection('title', '新建售后工单'); ?>
<?php $__env->startSection('desc', '登记客户售后问题'); ?>

<?php $__env->startSection('content'); ?>
    <div class="card">
        <div class="card-head"><h2 class="card-title">新建售后工单</h2></div>
        <div class="card-body">
            <?php if($errors->any()): ?>
                <div class="alert alert-err">
                    <ul><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($e); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?php echo e(route('aftersale.store')); ?>" class="form-grid">
                <?php echo csrf_field(); ?>
                <div class="field">
                    <label>工单类型 <span class="req">*</span></label>
                    <select name="type" required>
                        <?php $__currentLoopData = \App\Http\Controllers\AfterSaleController::types(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $val => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($val); ?>" <?php if(old('type', 'consult') === $val): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="field">
                    <label>优先级 <span class="req">*</span></label>
                    <select name="priority" required>
                        <?php $__currentLoopData = \App\Http\Controllers\AfterSaleController::priorities(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $val => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($val); ?>" <?php if(old('priority', 'medium') === $val): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="field">
                    <label>主题 <span class="req">*</span></label>
                    <input type="text" name="subject" value="<?php echo e(old('subject')); ?>" placeholder="一句话描述问题" required maxlength="120">
                </div>
                <div class="field">
                    <label>关联订单号</label>
                    <input type="text" name="order_no" value="<?php echo e(old('order_no')); ?>" placeholder="可留空" maxlength="64">
                </div>
                <div class="field">
                    <label>客户名称</label>
                    <input type="text" name="customer_name" value="<?php echo e(old('customer_name')); ?>" maxlength="80">
                </div>
                <div class="field">
                    <label>联系方式</label>
                    <input type="text" name="contact" value="<?php echo e(old('contact')); ?>" placeholder="电话 / 微信 / 邮箱" maxlength="64">
                </div>
                <div class="field field-full">
                    <label>问题描述 <span class="req">*</span></label>
                    <textarea name="description" rows="5" placeholder="详细描述问题现象、诉求等" required><?php echo e(old('description')); ?></textarea>
                </div>
                <div class="field field-full">
                    <label>处理人（可稍后指派）</label>
                    <select name="handler_id">
                        <option value="">— 暂不指派 —</option>
                        <?php $__currentLoopData = $handlers ?? \App\Models\User::orderBy('name')->get(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $u): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($u->id); ?>" <?php if(old('handler_id') == $u->id): echo 'selected'; endif; ?>><?php echo e($u->name); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="field field-full form-actions">
                    <button type="submit" class="btn btn-primary">创建工单</button>
                    <a class="btn" href="<?php echo e(route('aftersale.index')); ?>">取消</a>
                </div>
            </form>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH G:\ERP源码_M盘\MornrainERP\resources\views/after-sale/form.blade.php ENDPATH**/ ?>