<?php $__env->startSection('title', '售后工单 '.$ticket->ticket_no); ?>
<?php $__env->startSection('desc', '云售后 · 工单详情与处理'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn" href="<?php echo e(route('aftersale.index')); ?>">返回列表</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <?php if(session('success')): ?>
        <div class="alert alert-ok"><?php echo e(session('success')); ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-head">
            <h2 class="card-title"><?php echo e($ticket->ticket_no); ?> · <?php echo e($ticket->subject); ?></h2>
            <div class="card-tools">
                <span class="badge badge-<?php echo e(\App\Models\AfterSaleTicket::priorityTone($ticket->priority)); ?>"><?php echo e(\App\Models\AfterSaleTicket::priorityLabel($ticket->priority)); ?>优先级</span>
                <span class="badge badge-<?php echo e(\App\Models\AfterSaleTicket::statusTone($ticket->status)); ?>"><?php echo e(\App\Models\AfterSaleTicket::statusLabel($ticket->status)); ?></span>
            </div>
        </div>
        <div class="card-body">
            <div class="info-grid">
                <div><span>类型</span><span><?php echo e(\App\Models\AfterSaleTicket::typeLabel($ticket->type)); ?></span></div>
                <div><span>订单号</span><span class="mono"><?php echo e($ticket->order_no ?? '—'); ?></span></div>
                <div><span>客户</span><span><?php echo e($ticket->customer_name ?? ($ticket->customer->name ?? '—')); ?></span></div>
                <div><span>联系方式</span><span><?php echo e($ticket->contact ?? '—'); ?></span></div>
                <div><span>处理人</span><span><?php echo e($ticket->handler->name ?? '未指派'); ?></span></div>
                <div><span>创建人</span><span><?php echo e($ticket->creator->name ?? '—'); ?></span></div>
                <div><span>创建时间</span><span class="nowrap"><?php echo e($ticket->created_at->format('Y-m-d H:i')); ?></span></div>
                <div><span>解决时间</span><span class="nowrap"><?php echo e($ticket->resolved_at?->format('Y-m-d H:i') ?? '—'); ?></span></div>
            </div>

            <h3 class="card-title">问题描述</h3>
            <p><?php echo e($ticket->description); ?></p>
            <?php if($ticket->resolution): ?>
                <h3 class="card-title">处理结果</h3>
                <p><?php echo e($ticket->resolution); ?></p>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">处理操作</h2></div>
        <div class="card-body">
            <form method="POST" action="<?php echo e(route('aftersale.progress', $ticket)); ?>" class="form-grid">
                <?php echo csrf_field(); ?>
                <div class="field">
                    <label>记录处理进度</label>
                    <textarea name="content" rows="2" placeholder="本次处理动作 / 与客户沟通结果" required maxlength="500"></textarea>
                </div>
                <div class="field">
                    <button type="submit" class="btn">记进度</button>
                </div>
            </form>

            <form method="POST" action="<?php echo e(route('aftersale.assign', $ticket)); ?>" class="form-grid">
                <?php echo csrf_field(); ?>
                <div class="field">
                    <label>指派处理人</label>
                    <select name="handler_id" required>
                        <?php $__currentLoopData = $handlers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $u): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($u->id); ?>" <?php if($ticket->handler_id === $u->id): echo 'selected'; endif; ?>><?php echo e($u->name); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="field">
                    <button type="submit" class="btn">指派</button>
                </div>
            </form>

            <?php if(! in_array($ticket->status, [\App\Models\AfterSaleTicket::STATUS_RESOLVED, \App\Models\AfterSaleTicket::STATUS_CLOSED])): ?>
                <form method="POST" action="<?php echo e(route('aftersale.resolve', $ticket)); ?>" class="form-grid">
                    <?php echo csrf_field(); ?>
                    <div class="field">
                        <label>标记解决（填写处理结果）</label>
                        <textarea name="resolution" rows="2" placeholder="最终处理结果：退款 / 换货 / 维修完成 / 已解释…" required maxlength="500"></textarea>
                    </div>
                    <div class="field">
                        <button type="submit" class="btn btn-primary">标记解决</button>
                    </div>
                </form>
            <?php elseif($ticket->status === \App\Models\AfterSaleTicket::STATUS_RESOLVED): ?>
                <form method="POST" action="<?php echo e(route('aftersale.close', $ticket)); ?>">
                    <?php echo csrf_field(); ?>
                    <button type="submit" class="btn">关闭工单</button>
                </form>
            <?php elseif($ticket->status === \App\Models\AfterSaleTicket::STATUS_CLOSED): ?>
                <form method="POST" action="<?php echo e(route('aftersale.reopen', $ticket)); ?>">
                    <?php echo csrf_field(); ?>
                    <button type="submit" class="btn">重新开启</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">处理记录</h2></div>
        <div class="card-body tight">
            <?php if($ticket->logs->isEmpty()): ?>
                <div class="empty"><div class="big">📋</div>暂无处理记录</div>
            <?php else: ?>
                <ul class="timeline">
                    <?php $__currentLoopData = $ticket->logs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $log): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li>
                            <span class="t-status"><?php echo e(\App\Models\AfterSaleLog::actionLabel($log->action)); ?></span>
                            <span class="t-time"><?php echo e($log->operator->name ?? '系统'); ?> · <?php echo e($log->created_at->format('Y-m-d H:i')); ?></span>
                            <span class="t-desc"><?php echo e($log->content); ?></span>
                        </li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH G:\ERP源码_M盘\MornrainERP\resources\views/after-sale/show.blade.php ENDPATH**/ ?>