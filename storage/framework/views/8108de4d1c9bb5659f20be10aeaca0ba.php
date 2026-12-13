<?php $__env->startSection('title', '经营概览'); ?>
<?php $__env->startSection('desc', '订单、营收与毛利的实时快照 — ' . now()->format('Y年m月d日 H:i')); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn btn-primary" href="<?php echo e(route('orders.create')); ?>">＋ 新建订单</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <?php
        $maxRev = max(1, collect($trend)->max('revenue'));
    ?>

    
    <div class="kpi-grid">
        <div class="kpi kpi-accent">
            <div class="kpi-label">今日订单</div>
            <div class="kpi-value"><?php echo e(number_format($kpi['today_orders'])); ?></div>
            <div class="kpi-foot">本月 <?php echo e(number_format($kpi['month_orders'])); ?> 单 · 较昨日 <?php echo e($kpi['dod']['orders'] === null ? '—' : ($kpi['dod']['orders'] >= 0 ? '↑' : '↓') . abs($kpi['dod']['orders']) . '%'); ?></div>
        </div>
        <div class="kpi kpi-accent green">
            <div class="kpi-label">今日营收（CNY）</div>
            <div class="kpi-value">¥<?php echo e(number_format($kpi['today_revenue'], 2)); ?></div>
            <div class="kpi-foot">
                较昨日
                <span class="<?php echo e($kpi['dod']['revenue'] === null ? 'muted' : ($kpi['dod']['revenue'] >= 0 ? 'up' : 'down')); ?>">
                    <?php echo e($kpi['dod']['revenue'] === null ? '—' : ($kpi['dod']['revenue'] >= 0 ? '↑' : '↓') . abs($kpi['dod']['revenue']) . '%'); ?>

                </span>
                · 本月 ¥<?php echo e(number_format($kpi['month_revenue'], 0)); ?>

            </div>
        </div>
        <div class="kpi kpi-accent green">
            <div class="kpi-label">今日毛利（CNY）</div>
            <div class="kpi-value">¥<?php echo e(number_format($kpi['today_profit'], 2)); ?></div>
            <div class="kpi-foot">
                较昨日
                <span class="<?php echo e($kpi['dod']['profit'] === null ? 'muted' : ($kpi['dod']['profit'] >= 0 ? 'up' : 'down')); ?>">
                    <?php echo e($kpi['dod']['profit'] === null ? '—' : ($kpi['dod']['profit'] >= 0 ? '↑' : '↓') . abs($kpi['dod']['profit']) . '%'); ?>

                </span>
                · 本月 ¥<?php echo e(number_format($kpi['month_profit'], 0)); ?>

            </div>
        </div>
        <div class="kpi kpi-accent">
            <div class="kpi-label">本月毛利率</div>
            <div class="kpi-value"><?php echo e($kpi['month_margin']); ?><span style="font-size:16px">%</span></div>
            <div class="kpi-foot">
                环比上月
                <span class="<?php echo e($kpi['mom']['revenue'] === null ? 'muted' : ($kpi['mom']['revenue'] >= 0 ? 'up' : 'down')); ?>">
                    <?php echo e($kpi['mom']['revenue'] === null ? '—' : ($kpi['mom']['revenue'] >= 0 ? '↑' : '↓') . abs($kpi['mom']['revenue']) . '%'); ?>

                </span>
                营收
            </div>
        </div>
        <div class="kpi kpi-accent amber">
            <div class="kpi-label">待发货</div>
            <div class="kpi-value"><?php echo e(number_format($kpi['pending_ship'])); ?></div>
            <div class="kpi-foot">需要尽快处理</div>
        </div>
        <div class="kpi kpi-accent red">
            <div class="kpi-label">退款中</div>
            <div class="kpi-value"><?php echo e(number_format($kpi['refunding'])); ?></div>
            <div class="kpi-foot">关注资金与库存回滚</div>
        </div>
        <?php if($quotaInfo['limit'] > 0): ?>
            <div class="kpi kpi-accent amber">
                <div class="kpi-label">本月订单额度（<?php echo e($quotaInfo['plan'] === 'free' ? '免费版' : $quotaInfo['plan']); ?>）</div>
                <div class="kpi-value"><?php echo e(number_format($quotaInfo['used'])); ?><span style="font-size:16px"> / <?php echo e(number_format($quotaInfo['limit'])); ?></span></div>
                <div class="kpi-foot">剩余 <?php echo e(number_format($quotaInfo['remaining'])); ?> 单</div>
            </div>
        <?php else: ?>
            <div class="kpi kpi-accent">
                <div class="kpi-label">本月订单数</div>
                <div class="kpi-value"><?php echo e(number_format($quotaInfo['used'])); ?></div>
                <div class="kpi-foot">当前套餐不限量</div>
            </div>
        <?php endif; ?>
        <div class="kpi kpi-accent amber">
            <div class="kpi-label">本月广告费</div>
            <div class="kpi-value">¥<?php echo e(number_format($kpi['month_ad'], 2)); ?></div>
            <div class="kpi-foot">占营收 <?php echo e($kpi['month_ad_share']); ?>%</div>
        </div>
    </div>

    <?php if($quotaInfo['limit'] > 0): ?>
        <div class="quota-bar-wrap">
            <div class="quota-bar-head">
                <span>本月订单额度使用</span>
                <span class="<?php echo e($quotaInfo['pct'] >= 100 ? 'down' : 'muted'); ?>"><?php echo e($quotaInfo['used']); ?> / <?php echo e($quotaInfo['limit']); ?>（<?php echo e($quotaInfo['pct']); ?>%）</span>
            </div>
            <div class="quota-bar">
                <div class="quota-fill <?php echo e($quotaInfo['pct'] >= 100 ? 'full' : ''); ?>" style="width: <?php echo e(min(100, $quotaInfo['pct'])); ?>%"></div>
            </div>
        </div>
    <?php endif; ?>

    <?php if($lowStock->isNotEmpty()): ?>
        <div class="alert alert-err">
            <span>!</span>
            <div>
                <span class="strong"><?php echo e($lowStock->count()); ?> 个 SKU 低于安全库存：</span>
                <?php echo e($lowStock->take(6)->map(fn ($p) => $p->sku . '（剩 ' . $p->stock . ' / 安全 ' . $p->safety_stock . '）')->implode('、')); ?>

                <?php if($lowStock->count() > 6): ?> 等 <?php endif; ?>
                <a href="<?php echo e(route('inventory.index')); ?>">去补货 →</a>
            </div>
        </div>
    <?php endif; ?>

    <?php if($announcements->isNotEmpty()): ?>
        
        <?php $canOa = auth()->user()?->hasPermission('oa.view') ?? false; ?>
        <div class="card" style="margin-bottom:18px">
            <div class="card-head">
                <h2 class="card-title">📢 最新公告</h2>
                <?php if($canOa): ?>
                    <a class="btn btn-sm" href="<?php echo e(route('oa.index')); ?>">全部 →</a>
                <?php endif; ?>
            </div>
            <div class="card-body tight">
                <div class="table-wrap">
                    <table class="tbl">
                        <tbody>
                        <?php $__currentLoopData = $announcements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ann): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr>
                                <td class="strong" style="width:34px">
                                    <?php if($ann->is_pinned): ?><span class="badge badge-danger">顶</span><?php endif; ?>
                                </td>
                                <td>
                                    <?php if($canOa): ?>
                                        <a href="<?php echo e(route('oa.announcements.show', $ann)); ?>"><?php echo e($ann->title); ?></a>
                                    <?php else: ?>
                                        <span class="strong"><?php echo e($ann->title); ?></span>
                                    <?php endif; ?>
                                    <span class="muted" style="font-size:12px"> · <?php echo e(\Illuminate\Support\Str::limit($ann->content, 60)); ?></span>
                                </td>
                                <td class="nowrap mono muted" style="width:130px;text-align:right"><?php echo e($ann->published_at?->format('m-d H:i')); ?></td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="grid grid-2">
        
        <div class="card">
            <div class="card-head">
                <div>
                    <h2 class="card-title">近 <?php echo e(count($trend)); ?> 日营收 / 毛利趋势</h2>
                    <div class="card-desc">柱高按区间内最大营收缩放</div>
                </div>
                <div class="legend">
                    <span><i style="background:#2f6fed"></i>营收</span>
                    <span><i style="background:#12a06a"></i>毛利</span>
                </div>
            </div>
            <div class="card-body">
                <div class="trend">
                    <?php $__currentLoopData = $trend; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="trend-col">
                            <div class="trend-bars">
                                <div class="trend-bar rev" style="height: <?php echo e(round($t['revenue'] / $maxRev * 100)); ?>%"
                                     title="营收 ¥<?php echo e(number_format($t['revenue'], 2)); ?>"></div>
                                <div class="trend-bar pro" style="height: <?php echo e(round(max(0, $t['profit']) / $maxRev * 100)); ?>%"
                                     title="毛利 ¥<?php echo e(number_format($t['profit'], 2)); ?>"></div>
                            </div>
                            <div class="trend-label"><?php echo e($loop->index % 2 === 0 ? $t['date'] : ''); ?></div>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </div>
        </div>

        
        <div class="card">
            <div class="card-head">
                <div>
                    <h2 class="card-title">本月各平台营收占比</h2>
                    <div class="card-desc">按平台归集，方便看出主战场</div>
                </div>
            </div>
            <div class="card-body">
                <?php $__empty_1 = true; $__currentLoopData = $platformStats; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ps): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <div style="margin-bottom:14px">
                        <div class="row-between" style="margin-bottom:5px">
                            <span class="chip"><span class="dot" style="background:<?php echo e($ps['color']); ?>"></span><?php echo e($ps['name']); ?></span>
                            <span class="mono">
                                <?php echo e($ps['orders']); ?> 单 · ¥<?php echo e(number_format($ps['revenue'], 2)); ?>

                                <span class="muted">/ 毛利 ¥<?php echo e(number_format($ps['profit'], 2)); ?>（<?php echo e($ps['margin']); ?>%）</span>
                            </span>
                        </div>
                        <div class="bar-track">
                            <div class="bar-fill" style="width: <?php echo e($ps['revenue'] > 0 ? max(2, round($ps['revenue'] / $platformMax * 100)) : 0); ?>%; background: <?php echo e($ps['color']); ?>"></div>
                        </div>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <div class="empty">暂无本月数据</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="grid grid-2" style="margin-top:18px">
        
        <div class="card">
            <div class="card-head">
                <h2 class="card-title">待发货订单</h2>
                <a class="btn btn-sm" href="<?php echo e(route('orders.index', ['status' => 'paid'])); ?>">全部 →</a>
            </div>
            <div class="card-body tight">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>订单号</th><th>平台/店铺</th><th class="num">金额</th><th>状态</th></tr></thead>
                        <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = $pendingOrders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $o): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr>
                                <td><a class="mono" href="<?php echo e(route('orders.show', $o)); ?>"><?php echo e($o->order_no); ?></a></td>
                                <td><?php echo e($o->platform?->name); ?><span class="muted"> · <?php echo e($o->shop?->name); ?></span></td>
                                <td class="num"><?php echo e($o->currency); ?> <?php echo e(number_format($o->goods_amount, 2)); ?></td>
                                <td><span class="badge badge-<?php echo e($o->status->tone()); ?>"><?php echo e($o->status->label()); ?></span></td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr><td colspan="4" class="empty">没有待发货订单，很棒 👍</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        
        <div class="card">
            <div class="card-head">
                <h2 class="card-title">最新订单</h2>
                <a class="btn btn-sm" href="<?php echo e(route('orders.index')); ?>">全部 →</a>
            </div>
            <div class="card-body tight">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>订单号</th><th>买家</th><th class="num">毛利</th><th class="num">毛利率</th></tr></thead>
                        <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = $latestOrders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $o): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <?php $p = $o->profit(); ?>
                            <tr>
                                <td><a class="mono" href="<?php echo e(route('orders.show', $o)); ?>"><?php echo e($o->order_no); ?></a></td>
                                <td><?php echo e($o->buyer_name ?? '—'); ?><span class="muted"> · <?php echo e($o->buyer_country); ?></span></td>
                                <td class="num <?php echo e($p['profit'] >= 0 ? 'up' : 'down'); ?>">¥<?php echo e(number_format($p['profit'], 2)); ?></td>
                                <td class="num"><?php echo e($p['margin']); ?>%</td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr><td colspan="4" class="empty">还没有订单，点右上角「＋ 新建订单」试试</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/dashboard.blade.php ENDPATH**/ ?>