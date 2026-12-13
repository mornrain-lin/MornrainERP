<?php $__env->startSection('title', '账号管理'); ?>
<?php $__env->startSection('desc', '两级角色：管理员可改基础资料与对接配置，运营负责日常订单处理'); ?>

<?php $__env->startSection('content'); ?>
    <div class="card">
        <div class="card-head">
            <h2 class="card-title">账号列表</h2>
            <span class="muted" style="font-size:12px">共 <?php echo e($users->total()); ?> 个账号</span>
        </div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr>
                        <th>姓名</th><th>登录邮箱</th><th>角色</th><th>最近登录</th>
                        <th>状态</th><th class="nowrap">重置密码</th><th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $users; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $u): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="strong">
                                <?php echo e($u->name); ?>

                                <?php if($u->id === auth()->id()): ?><span class="badge badge-info">当前</span><?php endif; ?>
                            </td>
                            <td class="mono"><?php echo e($u->email); ?></td>
                            <td>
                                <?php if($u->isAdmin()): ?>
                                    <span class="badge badge-primary">管理员</span>
                                <?php else: ?>
                                    <span class="badge badge-muted">运营</span>
                                <?php endif; ?>
                            </td>
                            <td class="nowrap muted"><?php echo e($u->last_login_at?->format('Y-m-d H:i') ?? '从未登录'); ?></td>
                            <td>
                                <?php if($u->is_active): ?>
                                    <span class="badge badge-success">启用</span>
                                <?php else: ?>
                                    <span class="badge badge-muted">停用</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="post" action="<?php echo e(route('users.password', $u)); ?>" class="inline-form">
                                    <?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>
                                    <input type="password" name="password" placeholder="新密码" style="width:130px" required>
                                    <button class="btn btn-sm" type="submit" onclick="return confirm('确认重置 <?php echo e($u->name); ?> 的密码？')">重置</button>
                                </form>
                            </td>
                            <td class="nowrap">
                                <form method="post" action="<?php echo e(route('users.toggle', $u)); ?>" style="display:inline">
                                    <?php echo csrf_field(); ?>
                                    <button class="btn btn-sm" type="submit"><?php echo e($u->is_active ? '停用' : '启用'); ?></button>
                                </form>
                                <?php if($u->id !== auth()->id()): ?>
                                    <form method="post" action="<?php echo e(route('users.destroy', $u)); ?>" style="display:inline"
                                          onsubmit="return confirm('确认删除账号 <?php echo e($u->name); ?>？')">
                                        <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
                                        <button class="btn btn-sm btn-danger" type="submit">删除</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="7"><div class="empty"><div class="big">☺</div>还没有账号</div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php if($users->hasPages()): ?>
            <div class="pagination-wrap"><?php echo e($users->links()); ?></div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">新增账号</h2><span class="muted" style="font-size:12px">初始密码请通过其它渠道告知对方</span></div>
        <div class="card-body">
            <form method="post" action="<?php echo e(route('users.store')); ?>">
                <?php echo csrf_field(); ?>
                <div class="form-grid">
                    <div class="field">
                        <label for="name">姓名</label>
                        <input type="text" id="name" name="name" required>
                    </div>
                    <div class="field">
                        <label for="email">登录邮箱</label>
                        <input type="text" id="email" name="email" required>
                    </div>
                    <div class="field">
                        <label for="password">初始密码</label>
                        <input type="text" id="password" name="password" required>
                        <div class="hint">至少 8 位，含大小写字母与数字</div>
                    </div>
                    <div class="field">
                        <label for="role">角色</label>
                        <select id="role" name="role">
                            <?php $__currentLoopData = \App\Models\User::roleOptions(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($value); ?>"><?php echo e($label); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                </div>
                <div class="btn-row" style="margin-top:16px">
                    <button class="btn btn-primary" type="submit">创建账号</button>
                </div>
            </form>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/users/index.blade.php ENDPATH**/ ?>