<?php $__env->startSection('title', '订单管理'); ?>
<?php $__env->startSection('desc', '多平台订单归集 · 状态流转 · 利润实时可见'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn" href="<?php echo e(route('orders.export', request()->query())); ?>">↓ 导出 CSV</a>
    <a class="btn" href="<?php echo e(route('orders.import.form')); ?>">⇪ 导入</a>
    <a class="btn btn-primary" href="<?php echo e(route('orders.create')); ?>">＋ 新建订单</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    
    <div class="card">
        <div class="card-body">
            <form method="get" action="<?php echo e(route('orders.index')); ?>" class="filter-bar">
                <div class="field">
                    <label>平台</label>
                    <select name="platform_id">
                        <option value="">全部平台</option>
                        <?php $__currentLoopData = $platforms; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($p->id); ?>" <?php if(($filters['platform_id'] ?? '') == $p->id): echo 'selected'; endif; ?>><?php echo e($p->name); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="field">
                    <label>店铺</label>
                    <select name="shop_id">
                        <option value="">全部店铺</option>
                        <?php $__currentLoopData = $shops; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($s->id); ?>" <?php if(($filters['shop_id'] ?? '') == $s->id): echo 'selected'; endif; ?>><?php echo e($s->display_name); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="field">
                    <label>状态</label>
                    <select name="status">
                        <option value="">全部状态</option>
                        <?php $__currentLoopData = $statuses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($s['value']); ?>" <?php if(($filters['status'] ?? '') === $s['value']): echo 'selected'; endif; ?>><?php echo e($s['label']); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="field" style="min-width:180px">
                    <label>关键词</label>
                    <input type="text" name="q" value="<?php echo e($filters['q'] ?? ''); ?>" placeholder="订单号 / 买家 / SKU">
                </div>
                <div class="field">
                    <label>起始日期</label>
                    <input type="date" name="date_from" value="<?php echo e($filters['date_from'] ?? ''); ?>">
                </div>
                <div class="field">
                    <label>结束日期</label>
                    <input type="date" name="date_to" value="<?php echo e($filters['date_to'] ?? ''); ?>">
                </div>
                <div class="field" style="flex-direction:row;gap:8px">
                    <button class="btn btn-primary" type="submit">筛选</button>
                    <a class="btn" href="<?php echo e(route('orders.index')); ?>">重置</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card" style="margin-top:18px">
        <div class="card-head">
            <div>
                <h2 class="card-title">订单列表</h2>
                <div class="card-desc">
                    共 <?php echo e(number_format($orders->total())); ?> 条 ·
                    本页营收 <span class="strong">¥<?php echo e(number_format($pageRevenue, 2)); ?></span> ·
                    本页毛利 <span class="strong <?php echo e($pageProfit >= 0 ? 'up' : 'down'); ?>">¥<?php echo e(number_format($pageProfit, 2)); ?></span>
                </div>
            </div>
            <details>
                <summary class="btn btn-sm" style="cursor:pointer;list-style:none">⇧ 批量发货</summary>
                <div style="position:absolute;z-index:30;right:24px;margin-top:8px;width:380px" class="card">
                    <div class="card-body">
                        <form method="post" action="<?php echo e(route('orders.batch-ship')); ?>">
                            <?php echo csrf_field(); ?>
                            <div class="field" style="margin-bottom:10px">
                                <label>物流商</label>
                                <select name="carrier">
                                    <?php $__currentLoopData = \App\Models\Shipment::CARRIERS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($c); ?>"><?php echo e($c); ?></option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                            <div class="field" style="margin-bottom:10px">
                                <label>逐行填写：订单号,运单号</label>
                                <textarea name="tracking_nos" rows="5" placeholder="SP-240101-0001,YT1234567890&#10;LZ-240101-0002,4PX99887766"></textarea>
                            </div>
                            <button class="btn btn-primary" type="submit">确认批量发货</button>
                        </form>
                    </div>
                </div>
            </details>
        </div>

        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr>
                        <th>订单号</th>
                        <th>平台 / 店铺</th>
                        <th>买家</th>
                        <th class="num">件数</th>
                        <th class="num">商品金额</th>
                        <th class="num">营收(CNY)</th>
                        <th class="num">毛利(CNY)</th>
                        <th class="num">毛利率</th>
                        <th>状态</th>
                        <th>下单时间</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $orders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $o): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php $p = $o->profit(); ?>
                        <tr>
                            <td>
                                <a class="mono strong" href="<?php echo e(route('orders.show', $o)); ?>"><?php echo e($o->order_no); ?></a>
                                <?php if($o->source !== 'manual'): ?>
                                    <div class="muted" style="font-size:11px"><?php echo e($o->source === 'api' ? '平台同步' : 'CSV 导入'); ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="nowrap">
                                <span class="chip"><span class="dot" style="background:<?php echo e($o->platform?->color); ?>"></span><?php echo e($o->platform?->name); ?></span>
                                <div class="muted" style="font-size:11px"><?php echo e($o->shop?->name); ?><?php echo e($o->shop?->region ? ' · ' . $o->shop->region : ''); ?></div>
                            </td>
                            <td><?php echo e($o->buyer_name ?? '—'); ?><div class="muted" style="font-size:11px"><?php echo e($o->buyer_country); ?></div></td>
                            <td class="num"><?php echo e((int) ($o->total_quantity ?? 0)); ?></td>
                            <td class="num"><?php echo e($o->currency); ?> <?php echo e(number_format($o->goods_amount, 2)); ?></td>
                            <td class="num">¥<?php echo e(number_format($p['revenue'], 2)); ?></td>
                            <td class="num strong <?php echo e($p['profit'] >= 0 ? 'up' : 'down'); ?>">¥<?php echo e(number_format($p['profit'], 2)); ?></td>
                            <td class="num"><?php echo e($p['margin']); ?>%</td>
                            <td><span class="badge badge-<?php echo e($o->status->tone()); ?>"><?php echo e($o->status->label()); ?></span></td>
                            <td class="muted nowrap"><?php echo e($o->created_at->format('m-d H:i')); ?></td>
                            <td class="nowrap">
                                <a class="btn btn-sm" href="<?php echo e(route('orders.show', $o)); ?>">详情</a>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="11">
                                <div class="empty">
                                    <div class="big">▤</div>
                                    没有符合条件的订单<br>
                                    <span style="font-size:12px">试试调整筛选条件，或点右上角「新建订单」</span>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if($orders->hasPages()): ?>
            <div class="pagination-wrap"><?php echo e($orders->links()); ?></div>
        <?php endif; ?>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/orders/index.blade.php ENDPATH**/ ?>