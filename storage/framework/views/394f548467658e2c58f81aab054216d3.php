<?php $__env->startSection('title', '云售后'); ?>
<?php $__env->startSection('desc', '售后工单 · 登记 / 指派 / 处理 / 解决'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn btn-primary" href="<?php echo e(route('aftersale.create')); ?>">＋ 新建工单</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="kpi-grid">
        <div class="kpi"><div class="kpi-label">待处理</div><div class="kpi-value"><?php echo e($pending); ?></div><div class="kpi-foot">新工单待指派</div></div>
        <div class="kpi"><div class="kpi-label">处理中</div><div class="kpi-value"><?php echo e($processing); ?></div><div class="kpi-foot">正在跟进</div></div>
        <div class="kpi"><div class="kpi-label">待客户确认</div><div class="kpi-value"><?php echo e($waiting); ?></div><div class="kpi-foot">等客户反馈</div></div>
        <div class="kpi"><div class="kpi-label">已解决</div><div class="kpi-value"><?php echo e($resolved); ?></div><div class="kpi-foot">已给出处理结果</div></div>
        <div class="kpi"><div class="kpi-label">已关闭</div><div class="kpi-value"><?php echo e($closed); ?></div><div class="kpi-foot">归档结束</div></div>
        <?php if($urgent > 0): ?>
            <div class="kpi"><div class="kpi-label">紧急未结</div><div class="kpi-value"><?php echo e($urgent); ?></div><div class="kpi-foot">高优先级未解决</div></div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-head">
            <h2 class="card-title">工单列表</h2>
            <div class="card-tools">
                <a class="btn btn-sm <?php echo e($status === 'all' ? 'btn-primary' : ''); ?>" href="<?php echo e(route('aftersale.index')); ?>">全部</a>
                <?php $__currentLoopData = ['pending' => '待处理', 'processing' => '处理中', 'waiting' => '待确认', 'resolved' => '已解决', 'closed' => '已关闭']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a class="btn btn-sm <?php echo e($status === $k ? 'btn-primary' : ''); ?>" href="<?php echo e(route('aftersale.index', ['status' => $k])); ?>"><?php echo e($label); ?></a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </div>
        <div class="card-body tight">
            <?php if($list->isEmpty()): ?>
                <div class="empty"><div class="big">🎫</div>暂无售后工单</div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>工单号</th><th>类型</th><th>主题</th><th>客户</th><th>订单号</th><th>优先级</th><th>状态</th><th>处理人</th><th>创建时间</th><th></th></tr></thead>
                        <tbody>
                        <?php $__currentLoopData = $list; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr>
                                <td class="mono"><?php echo e($t->ticket_no); ?></td>
                                <td><?php echo e(\App\Models\AfterSaleTicket::typeLabel($t->type)); ?></td>
                                <td class="cell-main"><?php echo e($t->subject); ?></td>
                                <td><?php echo e($t->customer_name ?? ($t->customer->name ?? '—')); ?></td>
                                <td class="mono"><?php echo e($t->order_no ?? '—'); ?></td>
                                <td><span class="badge badge-<?php echo e(\App\Models\AfterSaleTicket::priorityTone($t->priority)); ?>"><?php echo e(\App\Models\AfterSaleTicket::priorityLabel($t->priority)); ?></span></td>
                                <td><span class="badge badge-<?php echo e(\App\Models\AfterSaleTicket::statusTone($t->status)); ?>"><?php echo e(\App\Models\AfterSaleTicket::statusLabel($t->status)); ?></span></td>
                                <td><?php echo e($t->handler->name ?? '—'); ?></td>
                                <td class="nowrap"><?php echo e($t->created_at->format('Y-m-d H:i')); ?></td>
                                <td><a class="btn btn-sm" href="<?php echo e(route('aftersale.show', $t)); ?>">处理</a></td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>
                <div class="pagination-wrap"><?php echo e($list->links()); ?></div>
            <?php endif; ?>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH G:\ERP源码_M盘\MornrainERP\resources\views/after-sale/index.blade.php ENDPATH**/ ?>