<?php $__env->startSection('title', '论坛'); ?>
<?php $__env->startSection('desc', '版块 · 帖子 · 内部讨论交流'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn btn-primary" href="<?php echo e(route('forum.create')); ?>">＋ 发帖</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <?php if(session('success')): ?>
        <div class="alert alert-ok"><?php echo e(session('success')); ?></div>
    <?php endif; ?>

    <div class="kpi-grid">
        <div class="kpi"><div class="kpi-label">版块</div><div class="kpi-value"><?php echo e($boards->count()); ?></div><div class="kpi-foot">全部讨论区</div></div>
        <div class="kpi"><div class="kpi-label">帖子总数</div><div class="kpi-value"><?php echo e($totalThreads); ?></div><div class="kpi-foot">累计发帖</div></div>
        <div class="kpi"><div class="kpi-label">回帖总数</div><div class="kpi-value"><?php echo e($totalPosts); ?></div><div class="kpi-foot">累计回复</div></div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">版块</h2></div>
        <div class="card-body tight">
            <?php if($boards->isEmpty()): ?>
                <div class="empty"><div class="big">💬</div>暂无版块</div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>版块</th><th>介绍</th><th>帖子</th><th>最后回复</th><th></th></tr></thead>
                        <tbody>
                        <?php $__currentLoopData = $boards; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr>
                                <td class="cell-main"><?php echo e($b->icon); ?> <a href="<?php echo e(route('forum.board', $b)); ?>"><?php echo e($b->name); ?></a></td>
                                <td><?php echo e($b->description); ?></td>
                                <td class="num strong"><?php echo e($b->threads_count); ?></td>
                                <td class="nowrap"><?php echo e(optional($b->threads()->latest('last_posted_at')->first())->last_posted_at?->format('Y-m-d H:i') ?? '—'); ?></td>
                                <td><a class="btn btn-sm" href="<?php echo e(route('forum.board', $b)); ?>">进入</a></td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">最新帖子</h2></div>
        <div class="card-body tight">
            <?php if($latestThreads->isEmpty()): ?>
                <div class="empty"><div class="big">✍️</div>还没有帖子，来发第一帖吧</div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>标题</th><th>版块</th><th>作者</th><th>回复</th><th>发布时间</th></tr></thead>
                        <tbody>
                        <?php $__currentLoopData = $latestThreads; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr>
                                <td class="cell-main">
                                    <?php if($t->isPinned()): ?><span class="badge badge-warn">置顶</span><?php endif; ?>
                                    <?php if($t->isFeatured()): ?><span class="badge badge-success">精</span><?php endif; ?>
                                    <a href="<?php echo e(route('forum.show', $t)); ?>"><?php echo e($t->title); ?></a>
                                </td>
                                <td><?php echo e($t->board->name); ?></td>
                                <td><?php echo e($t->author->name); ?></td>
                                <td class="num"><?php echo e($t->reply_count); ?></td>
                                <td class="nowrap"><?php echo e($t->created_at->format('Y-m-d H:i')); ?></td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/forum/index.blade.php ENDPATH**/ ?>