<?php $__env->startSection('title', '产品路线图'); ?>
<?php $__env->startSection('desc', '晨雨ERP 全模块地图 · 上线进度与规划'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn" href="<?php echo e(route('dashboard')); ?>">← 返回概览</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="kpi-grid">
        <div class="kpi kpi-accent">
            <div class="kpi-label">已上线模块</div>
            <div class="kpi-value up"><?php echo e($ready); ?></div>
            <div class="kpi-foot">侧边栏直连可用</div>
        </div>
        <div class="kpi kpi-accent amber">
            <div class="kpi-label">规划中模块</div>
            <div class="kpi-value"><?php echo e($planned); ?></div>
            <div class="kpi-foot">按阶段陆续上线</div>
        </div>
        <div class="kpi kpi-accent green">
            <div class="kpi-label">模块总数</div>
            <div class="kpi-value"><?php echo e($ready + $planned); ?></div>
            <div class="kpi-foot">一体化企业管理平台</div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
                <span class="strong">整体上线进度</span>
                <span class="muted" style="font-size:12px"><?php echo e($ready); ?> / <?php echo e($ready + $planned); ?></span>
            </div>
            <div style="height:12px;background:var(--muted-soft);border-radius:99px;overflow:hidden">
                <div style="height:100%;width:<?php echo e($ready + $planned > 0 ? round($ready / ($ready + $planned) * 100) : 0); ?>%;background:linear-gradient(90deg,var(--brand),var(--brand-dark));border-radius:99px"></div>
            </div>
        </div>
    </div>

    <?php $__currentLoopData = $groups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $group): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php
            $items = collect($group['items'] ?? [])->filter(
                fn ($it) => empty($it['admin']) || auth()->user()?->isAdmin()
            );
            $gReady = $items->filter(fn ($it) => ($it['status'] ?? 'planned') === 'ready')->count();
        ?>
        <?php if($items->isNotEmpty()): ?>
            <div class="card">
                <div class="card-head">
                    <h2 class="card-title"><?php echo e($group['title']); ?></h2>
                    <span class="muted" style="font-size:12px"><?php echo e($gReady); ?> / <?php echo e($items->count()); ?> 已上线</span>
                </div>
                <div class="card-body">
                    <div class="rm-grid">
                        <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $it): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php
                                $isReady = ($it['status'] ?? 'planned') === 'ready';
                                $href = (!empty($it['route']) && Route::has($it['route']))
                                    ? route($it['route'])
                                    : (!empty($it['hub']) ? route('module.hub', $it['hub']) : '#');
                            ?>
                            <a class="rm-card <?php echo e($isReady ? 'rm-ready' : 'rm-planned'); ?>" href="<?php echo e($href); ?>">
                                <div class="rm-card-head">
                                    <span class="rm-icon"><?php echo e($it['icon'] ?? '◻'); ?></span>
                                    <span class="rm-name"><?php echo e($it['name']); ?></span>
                                    <?php if($isReady): ?>
                                        <span class="badge badge-success">已上线</span>
                                    <?php else: ?>
                                        <span class="badge badge-warn">规划中</span>
                                    <?php endif; ?>
                                </div>
                                <?php if (! ($isReady)): ?>
                                    <p class="rm-desc"><?php echo e($it['meta']['desc'] ?? ''); ?></p>
                                    <?php if(!empty($it['meta']['features'])): ?>
                                        <div class="rm-feats">
                                            <?php $__currentLoopData = $it['meta']['features']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <span class="rm-feat"><?php echo e($f); ?></span>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        </div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <p class="rm-desc muted">点击进入模块</p>
                                <?php endif; ?>
                                <?php if(!empty($it['admin'])): ?>
                                    <span class="rm-admin">管理员</span>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

    <div class="alert alert-ok" style="margin-top:16px">
        <span>ℹ</span>
        <span>晨雨ERP 采用「先落地页、后上线」的节奏：规划中模块先展示功能规划，对应阶段实现后自动切换为可用页面。
        企业套件（CRM / PM / MES / OA / EHR / AI / 商城）将在此路线图上陆续点亮。</span>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/roadmap.blade.php ENDPATH**/ ?>