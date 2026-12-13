<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title><?php echo $__env->yieldContent('title', '概览'); ?> · 晨雨ERP</title>
    <link rel="stylesheet" href="<?php echo e(asset('css/app.css')); ?>">
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <div class="brand">
            <div class="brand-logo">GW</div>
            <div class="brand-text">
                <span class="brand-name">晨雨ERP</span>
                <?php $company = \App\Models\Setting::get('company_name', ''); ?>
                <span class="brand-sub"><?php echo e($company && $company !== '晨雨ERP' ? $company : '一体化企业管理平台'); ?></span>
            </div>
        </div>

        <nav class="nav">
            <?php $__currentLoopData = \App\Support\MenuConfig::groups(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $group): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php
                    $visible = collect($group['items'] ?? [])
                        ->filter(function ($it) {
                            if (empty($it['admin'])) {
                                return true;
                            }
                            // 带 permission 键的模块：按细粒度权限可见（管理员与超级角色自动放行）
                            if (!empty($it['permission'])) {
                                return auth()->user()?->hasPermission($it['permission']) ?? false;
                            }

                            return auth()->user()?->isAdmin() ?? false;
                        })
                        ->filter(function ($it) {
                            // 锁定项（收费模块未安装私有包）始终展示为升级入口
                            if (! empty($it['locked'])) {
                                return true;
                            }

                            // 套餐门禁：要求高于当前套餐的模块在菜单中隐藏（fail-open 由 LicenseService 保证）
                            if (empty($it['plan'])) {
                                return true;
                            }

                            return \App\Services\LicenseService::rank(\App\Services\LicenseService::plan())
                                >= \App\Services\LicenseService::rank($it['plan']);
                        });
                ?>
                <?php if($visible->isNotEmpty()): ?>
                    <div class="nav-group">
                        <div class="nav-title"><?php echo e($group['title']); ?></div>
                        <?php $__currentLoopData = $visible; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $it): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php
                                $external = !empty($it['external']);
                                $href = !empty($it['url'])
                                    ? $it['url']
                                    : ((!empty($it['route']) && Route::has($it['route']))
                                        ? route($it['route'])
                                        : (!empty($it['hub']) ? route('module.hub', $it['hub']) : '#'));
                                $active = !$external && ((!empty($it['route']) && Route::has($it['route']) && request()->routeIs($it['route']))
                                    || (!empty($it['hub']) && request()->routeIs('module.hub') && request()->route('key') === $it['hub']));
                            ?>
                            <a class="nav-item <?php echo e($active ? 'active' : ''); ?>" href="<?php echo e($href); ?>" <?php if($external): ?> target="_blank" rel="noopener" <?php endif; ?>>
                                <span class="ico"><?php echo e($it['icon']); ?></span>
                                <span class="nav-label"><?php echo e($it['name']); ?></span>
                                <?php if(!empty($it['locked'])): ?>
                                    <span class="nav-soon">升级</span>
                                <?php elseif(!empty($it['status']) && $it['status'] !== 'ready'): ?>
                                    <span class="nav-soon">规划中</span>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                <?php endif; ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </nav>

        <div class="sidebar-foot">
            v0.9 · 全模块一体化<br>
            登录：<?php echo e(auth()->user()?->email); ?><br>
            © <?php echo e(date('Y')); ?> 晨雨ERP
        </div>
    </aside>

    <main class="main">
        <header class="topbar">
            <div>
                <h1 class="page-title"><?php echo $__env->yieldContent('title', '概览'); ?></h1>
                <?php if (! empty(trim($__env->yieldContent('desc')))): ?>
                    <div class="page-desc"><?php echo $__env->yieldContent('desc'); ?></div>
                <?php endif; ?>
            </div>
            <div class="topbar-right">
                <?php if(auth()->check() && \Illuminate\Support\Facades\Schema::hasTable('organizations')): ?>
                    <?php
                        $canAll = \App\Support\OrgContext::canViewAll(auth()->user());
                        $accessibleIds = \App\Support\OrgContext::accessibleOrgIds(auth()->user());
                        $orgs = \App\Models\Organization::whereIn('id', $accessibleIds)->orderBy('level')->orderBy('sort')->orderBy('id')->get();
                        $current = \App\Support\OrgContext::isAll() ? 'all' : \App\Support\OrgContext::id();
                    ?>
                    <form method="post" action="<?php echo e(route('org.switch')); ?>" class="org-switch" title="切换当前组织作用域">
                        <?php echo csrf_field(); ?>
                        <span class="org-switch-label">组织</span>
                        <select name="org_id" onchange="this.form.submit()">
                            <?php if($canAll): ?>
                                <option value="all" <?php if($current === 'all'): echo 'selected'; endif; ?>>全部组织</option>
                            <?php endif; ?>
                            <?php $__currentLoopData = $orgs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $o): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($o->id); ?>" <?php if($current === $o->id): echo 'selected'; endif; ?>><?php echo e(str_repeat('　', $o->level)); ?><?php echo e($o->name); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </form>
                <?php endif; ?>
                <?php echo $__env->yieldContent('actions'); ?>
                <div class="user-chip">
                    <span class="avatar"><?php echo e(mb_substr(auth()->user()?->name ?? 'U', 0, 1)); ?></span>
                    <div class="user-meta">
                        <span class="strong"><?php echo e(auth()->user()?->name); ?></span>
                        <span class="muted"><?php echo e(auth()->user()?->roleLabel()); ?></span>
                    </div>
                    <a class="btn btn-sm" href="<?php echo e(route('password.form')); ?>">改密码</a>
                    <form method="post" action="<?php echo e(route('logout')); ?>">
                        <?php echo csrf_field(); ?>
                        <button class="btn btn-sm" type="submit">退出</button>
                    </form>
                </div>
            </div>
        </header>

        <div class="content">
            <?php if(session('ok')): ?>
                <div class="alert alert-ok"><span>✓</span><span><?php echo e(session('ok')); ?></span></div>
            <?php endif; ?>
            <?php if(session('err')): ?>
                <div class="alert alert-err"><span>!</span><span><?php echo e(session('err')); ?></span></div>
            <?php endif; ?>
            <?php if($errors->any()): ?>
                <div class="alert alert-err">
                    <span>!</span>
                    <div>
                        <div class="strong">请检查以下问题：</div>
                        <ul class="err-list">
                            <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($e); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <?php echo $__env->yieldContent('content'); ?>
        </div>
    </main>
</div>
</body>
</html>
<?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/layouts/app.blade.php ENDPATH**/ ?>