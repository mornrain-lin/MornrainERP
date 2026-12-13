<?php $__env->startSection('title', $editing ? '编辑候选人' : '登记候选人'); ?>
<?php $__env->startSection('desc', '登记简历信息并选择应聘职位'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn" href="<?php echo e(route('recruit.candidates')); ?>">← 返回</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <form method="post" action="<?php echo e($editing ? route('recruit.candidates.update', $candidate) : route('recruit.candidates.store')); ?>">
        <?php echo csrf_field(); ?>
        <?php if($editing): ?> <?php echo method_field('put'); ?> <?php endif; ?>
        <div class="card">
            <div class="card-head"><h2 class="card-title">候选人信息</h2></div>
            <div class="card-body">
                <div class="form-row">
                    <div class="field">
                        <label>应聘职位 *</label>
                        <select name="job_id" required>
                            <option value="">— 选择职位 —</option>
                            <?php $__currentLoopData = $jobs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $j): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($j->id); ?>" <?php if(old('job_id', $candidate->job_id ?? '') == $j->id): echo 'selected'; endif; ?>><?php echo e($j->job_title); ?> <?php if(!$j->isOpen()): ?>（已关闭）<?php endif; ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <div class="field"><label>姓名 *</label><input type="text" name="name" value="<?php echo e(old('name', $candidate->name ?? '')); ?>" maxlength="60" required></div>
                </div>
                <div class="form-row">
                    <div class="field"><label>手机号 *</label><input type="text" name="phone" value="<?php echo e(old('phone', $candidate->phone ?? '')); ?>" maxlength="30" required></div>
                    <div class="field"><label>邮箱</label><input type="email" name="email" value="<?php echo e(old('email', $candidate->email ?? '')); ?>" maxlength="120"></div>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label>性别</label>
                        <select name="gender">
                            <option value="male" <?php if(old('gender', $candidate->gender ?? 'male')==='male'): echo 'selected'; endif; ?>>男</option>
                            <option value="female" <?php if(old('gender', $candidate->gender ?? 'male')==='female'): echo 'selected'; endif; ?>>女</option>
                        </select>
                    </div>
                    <div class="field">
                        <label>来源</label>
                        <select name="source">
                            <option value="internal" <?php if(old('source', $candidate->source ?? 'internal')==='internal'): echo 'selected'; endif; ?>>内推</option>
                            <option value="referral" <?php if(old('source', $candidate->source ?? '')==='referral'): echo 'selected'; endif; ?>>内部推荐</option>
                            <option value="website" <?php if(old('source', $candidate->source ?? '')==='website'): echo 'selected'; endif; ?>>招聘网站</option>
                            <option value="other" <?php if(old('source', $candidate->source ?? '')==='other'): echo 'selected'; endif; ?>>其他</option>
                        </select>
                    </div>
                </div>
                <div class="field" style="margin-top:10px"><label>期望薪资（CNY / 月）</label><input type="number" step="0.01" name="salary_expect" value="<?php echo e(old('salary_expect', $candidate->salary_expect ?? '')); ?>" min="0"></div>
                <div class="field" style="margin-top:10px"><label>简历摘要</label><textarea name="resume_text" rows="6" maxlength="4000"><?php echo e(old('resume_text', $candidate->resume_text ?? '')); ?></textarea></div>
            </div>
        </div>
        <div style="margin-top:14px"><button class="btn btn-primary" type="submit"><?php echo e($editing ? '保存修改' : '登记'); ?></button></div>
    </form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH G:\ERP源码_M盘\MornrainERP\resources\views/recruit/candidate-form.blade.php ENDPATH**/ ?>