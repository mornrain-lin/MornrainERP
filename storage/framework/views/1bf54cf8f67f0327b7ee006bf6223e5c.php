<?php $__env->startSection('title', '平台对接'); ?>
<?php $__env->startSection('desc', '配置店铺 OpenAPI 凭证后即可自动拉单，也可在命令行用 php artisan orders:sync --all 定时执行'); ?>

<?php $__env->startSection('actions'); ?>
    <form method="post" action="<?php echo e(route('sync.run-all')); ?>" onsubmit="return confirm('确认同步所有已启用店铺？')">
        <?php echo csrf_field(); ?>
        <button class="btn btn-primary" type="submit">⇄ 同步全部</button>
    </form>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="kpi-grid">
        <div class="kpi kpi-accent">
            <div class="kpi-label">已配置对接</div>
            <div class="kpi-value"><?php echo e($shops->filter(fn($s) => $s->isApiConfigured())->count()); ?> <span class="muted" style="font-size:14px">/ <?php echo e($shops->count()); ?></span></div>
            <div class="kpi-foot">店铺总数 <?php echo e($shops->count()); ?> 个</div>
        </div>
        <div class="kpi kpi-accent green">
            <div class="kpi-label">已开启自动拉单</div>
            <div class="kpi-value"><?php echo e($shops->filter(fn($s) => $s->sync_enabled)->count()); ?></div>
            <div class="kpi-foot">开启后会被定时命令扫描</div>
        </div>
        <div class="kpi kpi-accent amber">
            <div class="kpi-label">最近一次同步</div>
            <div class="kpi-value small">
                <?php if($logs->isNotEmpty()): ?>
                    <?php echo e($logs->first()->created_at->format('m-d H:i')); ?>

                <?php else: ?>
                    —
                <?php endif; ?>
            </div>
            <div class="kpi-foot">
                <?php echo e($logs->isNotEmpty() ? ($logs->first()->isSuccess() ? '成功' : '失败') : '暂无同步记录'); ?>

            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <h2 class="card-title">店铺对接状态</h2>
            <span class="muted" style="font-size:12px">按「立即同步」可手动拉取最近 3 天订单</span>
        </div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr>
                        <th>店铺</th><th>连接器</th><th>接口地址</th><th>自动拉单</th>
                        <th>上次同步</th><th>上次结果</th><th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $shops; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="strong">
                                <?php echo e($s->name); ?>

                                <div class="muted" style="font-size:11px"><?php echo e($s->platform?->name); ?> · <?php echo e($s->region ?? '—'); ?></div>
                            </td>
                            <td class="muted"><?php echo e($connectors[$s->id] ?? '—'); ?></td>
                            <td class="mono"><?php echo e($s->api_base ?: '未配置'); ?></td>
                            <td>
                                <?php if($s->sync_enabled): ?>
                                    <span class="badge badge-success">已开启</span>
                                <?php else: ?>
                                    <span class="badge badge-muted">未开启</span>
                                <?php endif; ?>
                            </td>
                            <td class="nowrap muted"><?php echo e($s->last_synced_at?->format('m-d H:i') ?? '从未同步'); ?></td>
                            <td>
                                <?php if($s->last_sync_status === 'success'): ?>
                                    <span class="badge badge-success">成功</span>
                                <?php elseif($s->last_sync_status === 'failed'): ?>
                                    <span class="badge badge-danger">失败</span>
                                <?php else: ?>
                                    <span class="badge badge-muted">—</span>
                                <?php endif; ?>
                                <?php if($s->last_sync_message): ?>
                                    <div class="muted" style="font-size:11px"><?php echo e($s->last_sync_message); ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="nowrap">
                                <form method="post" action="<?php echo e(route('sync.run', $s)); ?>" style="display:inline"
                                      onsubmit="return confirm('确认同步「<?php echo e($s->name); ?>」最近 3 天订单？')">
                                    <?php echo csrf_field(); ?>
                                    <button class="btn btn-sm" type="submit" <?php if(! $s->isApiConfigured()): echo 'disabled'; endif; ?>>立即同步</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="7"><div class="empty"><div class="big">⇄</div>还没有店铺，请先到店铺管理创建</div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php $__currentLoopData = $shops; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="card">
            <div class="card-head">
                <h2 class="card-title"><?php echo e($s->name); ?> · 凭证配置</h2>
                <span class="muted" style="font-size:12px">
                    AppSecret 加密存储，留空表示不修改
                    <?php if($s->isApiConfigured()): ?> · <span class="badge badge-success">已配置</span><?php endif; ?>
                </span>
            </div>
            <div class="card-body">
                <form method="post" action="<?php echo e(route('sync.config', $s)); ?>">
                    <?php echo csrf_field(); ?>
                    <?php echo method_field('PUT'); ?>
                    <div class="form-grid">
                        <div class="field">
                            <label for="api_base_<?php echo e($s->id); ?>">API 根地址</label>
                            <input type="text" id="api_base_<?php echo e($s->id); ?>" name="api_base" value="<?php echo e($s->api_base); ?>" placeholder="https://openapi.example.com">
                        </div>
                        <div class="field">
                            <label for="app_key_<?php echo e($s->id); ?>">AppKey / ClientId</label>
                            <input type="text" id="app_key_<?php echo e($s->id); ?>" name="app_key" value="<?php echo e($s->app_key); ?>" autocomplete="off">
                        </div>
                        <div class="field">
                            <label for="app_secret_<?php echo e($s->id); ?>">AppSecret</label>
                            <input type="password" id="app_secret_<?php echo e($s->id); ?>" name="app_secret" placeholder="留空则不修改" autocomplete="new-password">
                        </div>
                        <div class="field">
                            <label for="sync_enabled_<?php echo e($s->id); ?>">自动拉单</label>
                            <select id="sync_enabled_<?php echo e($s->id); ?>" name="sync_enabled">
                                <option value="0" <?php if(! $s->sync_enabled): echo 'selected'; endif; ?>>关闭</option>
                                <option value="1" <?php if($s->sync_enabled): echo 'selected'; endif; ?>>开启</option>
                            </select>
                        </div>
                    </div>
                    <div class="btn-row" style="margin-top:14px">
                        <button class="btn btn-primary" type="submit">保存配置</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

    <div class="card">
        <div class="card-head"><h2 class="card-title">同步日志</h2><span class="muted" style="font-size:12px">最近 20 条</span></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr>
                        <th>时间</th><th>店铺</th><th>触发</th><th>时间窗</th>
                        <th class="num">拉取</th><th class="num">新建</th><th class="num">更新</th>
                        <th class="num">耗时</th><th>结果</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $logs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $log): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="nowrap mono"><?php echo e($log->created_at->format('m-d H:i:s')); ?></td>
                            <td><?php echo e($log->shop?->name ?? '—'); ?></td>
                            <td class="muted"><?php echo e($log->trigger === 'command' ? '命令行' : '手动'); ?></td>
                            <td class="nowrap muted" style="font-size:12px">
                                <?php echo e($log->range_from?->format('m-d H:i')); ?> → <?php echo e($log->range_to?->format('m-d H:i')); ?>

                            </td>
                            <td class="num"><?php echo e($log->fetched); ?></td>
                            <td class="num"><?php echo e($log->created); ?></td>
                            <td class="num"><?php echo e($log->updated); ?></td>
                            <td class="num muted"><?php echo e($log->duration_ms); ?> ms</td>
                            <td>
                                <span class="badge <?php echo e($log->isSuccess() ? 'badge-success' : 'badge-danger'); ?>">
                                    <?php echo e($log->isSuccess() ? '成功' : '失败'); ?>

                                </span>
                                <?php if($log->message): ?>
                                    <div class="muted" style="font-size:11px"><?php echo e(Str::limit($log->message, 60)); ?></div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="9"><div class="empty"><div class="big">⇄</div>还没有同步记录</div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">接口契约（通用 REST 连接器）</h2></div>
        <div class="card-body">
            <div class="form-grid">
                <div class="field">
                    <div class="hint">
                        请求：<span class="mono">GET {api_base}/orders?updated_from=&amp;updated_to=&amp;page=&amp;page_size=</span><br>
                        鉴权头：<span class="mono">X-Api-Key / X-Timestamp / X-Signature</span><br>
                        签名：<span class="mono">HMAC-SHA256(app_key + "\n" + timestamp + "\n" + "/orders", app_secret)</span>
                    </div>
                </div>
                <div class="field">
                    <div class="hint">
                        响应：<span class="mono">{"data":[{ "order_no":"", "buyer":{"name":""}, "goods_amount":0, "items":[{"sku":"","quantity":1,"price":0}] }], "has_more":false}</span><br>
                        订单号、商品金额、明细 SKU 为必填，其余字段缺失按 0 / null 处理。<br>
                        定时拉单：<span class="mono">php artisan orders:sync --all</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/sync/index.blade.php ENDPATH**/ ?>