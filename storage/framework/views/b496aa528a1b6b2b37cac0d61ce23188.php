<?php $__env->startSection('title', '菜单管理'); ?>
<?php $__env->startSection('desc', '自定义后台菜单：显隐 / 排序 / 自定义链接（路由权限不受影响）'); ?>

<?php $__env->startSection('actions'); ?>
    <form method="post" action="<?php echo e(route('menus.reset')); ?>"
          onsubmit="return confirm('恢复默认将清空全部显隐、排序与自定义链接，确认？')" style="display:inline"><?php echo csrf_field(); ?>
        <button class="btn" type="submit">恢复默认</button>
    </form>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <form method="post" action="<?php echo e(route('menus.store')); ?>">
        <?php echo csrf_field(); ?>
        <div class="card">
            <div class="card-head">
                <h2 class="card-title">分组与菜单</h2>
                <button class="btn btn-primary btn-sm" type="submit">保存配置</button>
            </div>
            <div class="card-body tight">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th style="width:90px">分组序号</th>
                            <th>分组 / 菜单</th>
                            <th style="width:110px">分组显隐</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php $__currentLoopData = $groups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $group): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php ($title = (string) ($group['title'] ?? '')); ?>
                            <tr>
                                <td>
                                    <input type="number" name="order[<?php echo e($title); ?>]" min="0" max="999"
                                           value="<?php echo e($positions[$title] ?? ''); ?>" style="width:70px">
                                </td>
                                <td class="strong"><?php echo e($title); ?></td>
                                <td>
                                    <label style="display:flex;align-items:center;gap:6px;cursor:pointer">
                                        <input type="checkbox" name="hidden_groups[]" value="<?php echo e($title); ?>"
                                            <?php echo e(in_array($title, $override['hidden_groups'], true) ? 'checked' : ''); ?>>
                                        <span class="muted">隐藏</span>
                                    </label>
                                </td>
                            </tr>
                            <?php $__currentLoopData = $group['items'] ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $it): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php ($key = $it['route'] ?? ($it['hub'] ?? ($it['name'] ?? ''))); ?>
                                <tr>
                                    <td class="muted mono" style="font-size:12px">└</td>
                                    <td>
                                        <span class="ico"><?php echo e($it['icon'] ?? ''); ?></span>
                                        <?php echo e($it['name'] ?? ''); ?>

                                        <?php if(!empty($it['status']) && $it['status'] !== 'ready'): ?>
                                            <span class="badge badge-muted">规划中</span>
                                        <?php endif; ?>
                                        <?php if(!empty($it['permission'])): ?>
                                            <span class="muted" style="font-size:12px">（<?php echo e($it['permission']); ?>）</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <label style="display:flex;align-items:center;gap:6px;cursor:pointer">
                                            <input type="checkbox" name="hidden_items[]" value="<?php echo e($key); ?>"
                                                <?php echo e(in_array($key, $override['hidden_items'], true) ? 'checked' : ''); ?>>
                                            <span class="muted">隐藏</span>
                                        </label>
                                    </td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>
                <div class="hint" style="margin-top:10px">
                    说明：隐藏只影响侧边栏显示，已隐藏菜单的路由与权限校验仍然生效（防止「看不见但能进」的越权）；
                    序号越小越靠前，相同序号按原顺序排列。
                </div>
            </div>
            <div class="card-body" style="border-top:1px solid var(--line)">
                <button class="btn btn-primary" type="submit">保存配置</button>
            </div>
        </div>
    </form>

    <div class="card" style="margin-top:18px">
        <div class="card-head"><h2 class="card-title">自定义链接</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>名称</th><th>图标</th><th>链接</th><th>所属分组</th><th>操作</th></tr></thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $override['custom']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $link): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="strong"><?php echo e($link['name'] ?? ''); ?></td>
                            <td><?php echo e($link['icon'] ?? '🔗'); ?></td>
                            <td class="mono" style="max-width:280px;overflow:hidden;text-overflow:ellipsis"><?php echo e($link['url'] ?? ''); ?></td>
                            <td><?php echo e(($link['group'] ?? '') !== '' ? $link['group'] : '自定义'); ?></td>
                            <td class="nowrap">
                                <form method="post" action="<?php echo e(route('menus.custom.remove', $i)); ?>"
                                      onsubmit="return confirm('确认删除自定义菜单「<?php echo e($link['name'] ?? ''); ?>」？')" style="display:inline"><?php echo csrf_field(); ?>
                                    <button class="btn btn-sm btn-danger" type="submit">删除</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="5"><div class="empty"><div class="big">🔗</div>暂无自定义链接，可在下方添加</div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-body" style="border-top:1px solid var(--line)">
            <form method="post" action="<?php echo e(route('menus.custom.store')); ?>" class="inline-form" style="flex-wrap:wrap;gap:8px">
                <?php echo csrf_field(); ?>
                <input type="text" name="name" maxlength="40" required placeholder="菜单名称" style="width:150px">
                <input type="text" name="icon" maxlength="8" placeholder="图标（选填）" style="width:110px">
                <input type="url" name="url" maxlength="255" required placeholder="https://..." style="width:240px">
                <select name="group" style="width:130px">
                    <option value="">自定义（新分组）</option>
                    <?php $__currentLoopData = $customGroups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $g): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($g); ?>"><?php echo e($g); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
                <button class="btn btn-primary btn-sm" type="submit">＋ 添加链接</button>
            </form>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/menus/index.blade.php ENDPATH**/ ?>