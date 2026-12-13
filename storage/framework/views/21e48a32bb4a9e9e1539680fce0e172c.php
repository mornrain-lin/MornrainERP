<?php $__env->startSection('title', $thread->title); ?>
<?php $__env->startSection('desc', '论坛 · '.$thread->board->name); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn" href="<?php echo e(route('forum.board', $thread->board)); ?>">返回版块</a>
    <form method="POST" action="<?php echo e(route('forum.toggleLock', $thread)); ?>" class="inline-form">
        <?php echo csrf_field(); ?><button class="btn"><?php if($thread->isLocked()): ?>解锁<?php else: ?>锁定<?php endif; ?></button>
    </form>
    <form method="POST" action="<?php echo e(route('forum.togglePin', $thread)); ?>" class="inline-form">
        <?php echo csrf_field(); ?><button class="btn"><?php if($thread->isPinned()): ?>取消置顶<?php else: ?>置顶<?php endif; ?></button>
    </form>
    <form method="POST" action="<?php echo e(route('forum.toggleFeature', $thread)); ?>" class="inline-form">
        <?php echo csrf_field(); ?><button class="btn"><?php if($thread->isFeatured()): ?>取消加精<?php else: ?>加精<?php endif; ?></button>
    </form>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <?php if(session('success')): ?>
        <div class="alert alert-ok"><?php echo e(session('success')); ?></div>
    <?php endif; ?>
    <?php if(session('error')): ?>
        <div class="alert alert-err"><?php echo e(session('error')); ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-head">
            <h2 class="card-title">
                <?php if($thread->isPinned()): ?><span class="badge badge-warn">置顶</span><?php endif; ?>
                <?php if($thread->isFeatured()): ?><span class="badge badge-success">精</span><?php endif; ?>
                <?php if($thread->isLocked()): ?><span class="badge badge-muted">已锁定</span><?php endif; ?>
                <?php echo e($thread->title); ?>

            </h2>
            <span class="badge badge-muted"><?php echo e($thread->board->name); ?></span>
        </div>
        <div class="card-body">
            <p>作者 <strong><?php echo e($thread->author->name); ?></strong> · <?php echo e($thread->created_at->format('Y-m-d H:i')); ?> · 浏览 <?php echo e($thread->view_count); ?> · 回复 <?php echo e($thread->reply_count); ?></p>
            <p><?php echo e($thread->content); ?></p>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">回帖（<?php echo e($posts->total()); ?>）</h2></div>
        <div class="card-body tight">
            <?php if($posts->isEmpty()): ?>
                <div class="empty"><div class="big">💭</div>暂无回帖</div>
            <?php else: ?>
                <ul class="timeline">
                    <?php $__currentLoopData = $posts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li>
                            <span class="t-status"><?php echo e($p->author->name); ?></span>
                            <span class="t-time"><?php echo e($p->created_at->format('Y-m-d H:i')); ?></span>
                            <span class="t-desc"><?php echo e($p->content); ?></span>
                        </li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
                <div class="pagination-wrap"><?php echo e($posts->links()); ?></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">发表回复</h2></div>
        <div class="card-body">
            <?php if($thread->isLocked()): ?>
                <div class="empty"><div class="big">🔒</div>该帖子已锁定，无法回复</div>
            <?php else: ?>
                <form method="POST" action="<?php echo e(route('forum.reply', $thread)); ?>" class="form-grid">
                    <?php echo csrf_field(); ?>
                    <div class="field field-full">
                        <textarea name="content" rows="4" placeholder="写下你的回复…" required maxlength="5000"></textarea>
                    </div>
                    <div class="field field-full">
                        <button type="submit" class="btn btn-primary">回复</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH G:\ERP源码_M盘\MornrainERP\resources\views/forum/show.blade.php ENDPATH**/ ?>