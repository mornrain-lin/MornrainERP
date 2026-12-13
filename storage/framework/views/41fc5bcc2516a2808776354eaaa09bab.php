<?php $__env->startSection('title', 'OA 办公'); ?>
<?php $__env->startSection('desc', '公告广播 · 团队日程 · 协同办公'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn" href="<?php echo e(route('oa.schedules')); ?>">日程</a>
    <a class="btn" href="<?php echo e(route('oa.announcements')); ?>">公告管理</a>
    <a class="btn btn-primary" href="<?php echo e(route('oa.announcements.create')); ?>">＋ 发公告</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div style="display:flex;gap:18px;align-items:flex-start;flex-wrap:wrap">
        
        <div style="flex:2;min-width:420px">
            <?php $__empty_1 = true; $__currentLoopData = $announcements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ann): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <div class="card" style="margin-bottom:14px">
                    <div class="card-head">
                        <h2 class="card-title">
                            <?php if($ann->is_pinned): ?><span class="badge badge-danger" style="margin-right:6px">置顶</span><?php endif; ?>
                            <a href="<?php echo e(route('oa.announcements.show', $ann)); ?>"><?php echo e($ann->title); ?></a>
                        </h2>
                        <span class="muted" style="font-size:12px"><?php echo e($ann->published_at?->format('Y-m-d H:i')); ?></span>
                    </div>
                    <div class="card-body">
                        <div style="white-space:pre-wrap;line-height:1.7"><?php echo e(\Illuminate\Support\Str::limit($ann->content, 220)); ?></div>
                        <div class="muted" style="font-size:12px;margin-top:10px">
                            <?php echo e($ann->creator?->name ?? '—'); ?> 发布 ·
                            <a href="<?php echo e(route('oa.announcements.show', $ann)); ?>">查看全文</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <div class="card">
                    <div class="card-body"><div class="empty"><div class="big">📢</div>暂无公告</div></div>
                </div>
            <?php endif; ?>
        </div>

        
        <div style="flex:1;min-width:300px">
            <div class="card" style="margin-bottom:14px">
                <div class="card-head">
                    <h2 class="card-title">我的近期日程</h2>
                    <a class="btn btn-sm" href="<?php echo e(route('oa.schedules.create')); ?>">＋ 新建</a>
                </div>
                <div class="card-body tight">
                    <div class="table-wrap">
                        <table class="tbl">
                            <tbody>
                            <?php $__empty_1 = true; $__currentLoopData = $schedules; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                <tr>
                                    <td class="nowrap mono" style="width:96px"><?php echo e($s->start_at?->format('m-d H:i')); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo e(\App\Models\OaSchedule::typeTone($s->type)); ?>"><?php echo e(\App\Models\OaSchedule::typeLabel($s->type)); ?></span>
                                        <?php echo e($s->title); ?>

                                        <?php if($s->location): ?><div class="muted" style="font-size:12px">📍 <?php echo e($s->location); ?></div><?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <tr><td><div class="empty" style="padding:18px"><div class="big">📅</div>近 14 天没有日程</div></td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div style="margin-top:10px"><a class="btn btn-sm" href="<?php echo e(route('oa.schedules')); ?>">查看全部日程</a></div>
                </div>
            </div>

            <?php if($myDrafts->isNotEmpty()): ?>
                <div class="card">
                    <div class="card-head"><h2 class="card-title">我的草稿</h2></div>
                    <div class="card-body tight">
                        <div class="table-wrap">
                            <table class="tbl">
                                <tbody>
                                <?php $__currentLoopData = $myDrafts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <tr>
                                        <td><?php echo e($d->title); ?></td>
                                        <td class="nowrap">
                                            <a class="btn btn-sm" href="<?php echo e(route('oa.announcements.edit', $d)); ?>">编辑</a>
                                        </td>
                                    </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/oa/index.blade.php ENDPATH**/ ?>