<?php $__env->startSection('title', $survey->title); ?>
<?php $__env->startSection('desc', '参与问卷填写'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn" href="<?php echo e(route('survey.index')); ?>">返回列表</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="card">
        <div class="card-head"><h2 class="card-title"><?php echo e($survey->title); ?></h2></div>
        <div class="card-body">
            <?php if(session('error')): ?>
                <div class="alert alert-err"><?php echo e(session('error')); ?></div>
            <?php endif; ?>

            <?php if($survey->description): ?>
                <p class="muted" style="margin-top:0"><?php echo e($survey->description); ?></p>
            <?php endif; ?>
            <?php if($survey->ends_at): ?>
                <p class="muted" style="font-size:12px">截止时间：<?php echo e($survey->ends_at->format('Y-m-d H:i')); ?></p>
            <?php endif; ?>

            <form method="POST" action="<?php echo e(route('survey.submit', $survey)); ?>" class="form-grid">
                <?php echo csrf_field(); ?>
                <?php $__currentLoopData = $survey->questions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $q): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="field field-full" style="border-bottom:1px solid var(--line-2);padding-bottom:14px">
                        <label class="field-label">
                            <?php echo e($loop->iteration); ?>. <?php echo e($q->title); ?>

                            <?php if($q->required): ?> <span class="req">*</span> <?php endif; ?>
                        </label>

                        <?php if($q->type === 'single'): ?>
                            <?php $__currentLoopData = $q->options; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $o): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <label style="display:flex;align-items:center;gap:6px;font-size:14px">
                                    <input type="radio" name="answers[<?php echo e($q->id); ?>]" value="<?php echo e($o->id); ?>" <?php echo e($q->required ? 'required' : ''); ?>>
                                    <?php echo e($o->label); ?>

                                </label>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        <?php elseif($q->type === 'multi'): ?>
                            <?php $__currentLoopData = $q->options; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $o): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <label style="display:flex;align-items:center;gap:6px;font-size:14px">
                                    <input type="checkbox" name="answers[<?php echo e($q->id); ?>][]" value="<?php echo e($o->id); ?>">
                                    <?php echo e($o->label); ?>

                                </label>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        <?php elseif($q->type === 'score'): ?>
                            <select name="answers[<?php echo e($q->id); ?>]" <?php echo e($q->required ? 'required' : ''); ?>>
                                <option value="">请选择评分</option>
                                <?php for($i = 1; $i <= 5; $i++): ?>
                                    <option value="<?php echo e($i); ?>"><?php echo e($i); ?> 分</option>
                                <?php endfor; ?>
                            </select>
                        <?php else: ?>
                            <textarea name="answers[<?php echo e($q->id); ?>]" rows="3" placeholder="请输入您的回答" <?php echo e($q->required ? 'required' : ''); ?>></textarea>
                        <?php endif; ?>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                <div class="field field-full">
                    <button type="submit" class="btn btn-primary">提交问卷</button>
                </div>
            </form>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH G:\ERP源码_M盘\MornrainERP\resources\views/survey/respond.blade.php ENDPATH**/ ?>