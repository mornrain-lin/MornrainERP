<?php $__env->startSection('title', $editing ? '编辑招聘职位' : '发布招聘职位'); ?>
<?php $__env->startSection('desc', '维护在招岗位：部门 / 编制 / 薪资区间与职位描述'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn" href="<?php echo e(route('recruit.jobs')); ?>">← 返回</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <form method="post" action="<?php echo e($editing ? route('recruit.jobs.update', $job) : route('recruit.jobs.store')); ?>">
        <?php echo csrf_field(); ?>
        <?php if($editing): ?> <?php echo method_field('put'); ?> <?php endif; ?>
        <div class="card">
            <div class="card-head"><h2 class="card-title">职位信息</h2></div>
            <div class="card-body">
                <div class="form-row">
                    <div class="field"><label>职位名称 *</label><input type="text" name="job_title" value="<?php echo e(old('job_title', $job->job_title ?? '')); ?>" maxlength="120" required></div>
                    <div class="field"><label>所属部门</label><input type="text" name="department" value="<?php echo e(old('department', $job->department ?? '')); ?>" maxlength="60"></div>
                </div>
                <div class="form-row">
                    <div class="field"><label>岗位</label><input type="text" name="position" value="<?php echo e(old('position', $job->position ?? '')); ?>" maxlength="60"></div>
                    <div class="field"><label>招聘人数</label><input type="number" name="headcount" value="<?php echo e(old('headcount', $job->headcount ?? 1)); ?>" min="1" max="999"></div>
                </div>
                <div class="form-row">
                    <div class="field"><label>薪资区间</label><input type="text" name="salary_range" value="<?php echo e(old('salary_range', $job->salary_range ?? '')); ?>" maxlength="60" placeholder="如 8k-12k"></div>
                    <div class="field"><label>工作地点</label><input type="text" name="location" value="<?php echo e(old('location', $job->location ?? '')); ?>" maxlength="100"></div>
                </div>
                <div class="field" style="margin-top:10px">
                    <label class="chk"><input type="checkbox" name="status" value="closed" <?php if(old('status', $job->status ?? 'open') === 'closed'): echo 'checked'; endif; ?>> 直接关闭职位（不开放投递）</label>
                </div>
                <div class="field" style="margin-top:10px"><label>职位描述 / 任职要求</label><textarea name="description" rows="6" maxlength="4000"><?php echo e(old('description', $job->description ?? '')); ?></textarea></div>
            </div>
        </div>
        <div style="margin-top:14px"><button class="btn btn-primary" type="submit"><?php echo e($editing ? '保存修改' : '发布'); ?></button></div>
    </form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH G:\ERP源码_M盘\MornrainERP\resources\views/recruit/job-form.blade.php ENDPATH**/ ?>