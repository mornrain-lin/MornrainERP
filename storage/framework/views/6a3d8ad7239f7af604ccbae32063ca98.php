<?php $__env->startSection('title', 'CRM 客户关系'); ?>
<?php $__env->startSection('desc', '线索漏斗 · 商机管道 · 跟进动态 · 赢单转销售订单'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn" href="<?php echo e(route('crm.leads')); ?>">线索</a>
    <a class="btn" href="<?php echo e(route('crm.opportunities')); ?>">商机</a>
    <a class="btn btn-primary" href="<?php echo e(route('crm.leads.create')); ?>">＋ 新建线索</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="kpi-grid">
        <div class="kpi">
            <div class="kpi-label">线索总数</div>
            <div class="kpi-value"><?php echo e($leadTotal); ?></div>
            <div class="kpi-foot">已验证 <?php echo e($leadFunnel['qualified'] ?? 0); ?> · 已转化 <?php echo e($leadFunnel['converted'] ?? 0); ?></div>
        </div>
        <div class="kpi">
            <div class="kpi-label">进行中商机金额</div>
            <div class="kpi-value">¥<?php echo e(number_format($openAmount, 2)); ?></div>
            <div class="kpi-foot">尚未关闭的管道价值</div>
        </div>
        <div class="kpi">
            <div class="kpi-label">已赢单金额</div>
            <div class="kpi-value up">¥<?php echo e(number_format($wonAmount, 2)); ?></div>
            <div class="kpi-foot">赢单率 <?php echo e($winRate); ?>%</div>
        </div>
        <div class="kpi">
            <div class="kpi-label">待跟进</div>
            <div class="kpi-value"><?php echo e($dueFollowUps->count()); ?></div>
            <div class="kpi-foot">未来 24 小时内到期</div>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">线索漏斗</h2><a class="btn btn-sm" href="<?php echo e(route('crm.leads')); ?>">全部线索</a></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>状态</th><th class="num">数量</th><th style="width:280px">占比</th></tr></thead>
                    <tbody>
                    <?php $__currentLoopData = ['new' => '新线索', 'contacted' => '已接触', 'qualified' => '已验证', 'converted' => '已转化', 'lost' => '已流失']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php $cnt = (int) ($leadFunnel[$k] ?? 0); ?>
                        <tr>
                            <td><span class="badge badge-<?php echo e(\App\Models\CrmLead::statusTone($k)); ?>"><?php echo e($v); ?></span></td>
                            <td class="num strong"><?php echo e($cnt); ?></td>
                            <td>
                                <div class="bar-track"><div class="bar-fill" style="width: <?php echo e($leadTotal > 0 ? round($cnt / $leadTotal * 100, 1) : 0); ?>%"></div></div>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">商机管道</h2><a class="btn btn-sm" href="<?php echo e(route('crm.opportunities')); ?>">全部商机</a></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>阶段</th><th class="num">商机数</th><th class="num">金额合计</th></tr></thead>
                    <tbody>
                    <?php $__currentLoopData = \App\Models\CrmOpportunity::STAGES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr>
                            <td><span class="badge badge-<?php echo e(\App\Models\CrmOpportunity::stageTone($k)); ?>"><?php echo e($v); ?></span></td>
                            <td class="num"><?php echo e((int) ($pipelineCnt[$k] ?? 0)); ?></td>
                            <td class="num strong">¥<?php echo e(number_format((float) ($pipeline[$k] ?? 0), 2)); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">跟进动态</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>时间</th><th>对象</th><th>方式</th><th>内容</th><th>跟进人</th></tr></thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $recentFollowUps; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="nowrap mono"><?php echo e($f->created_at?->format('m-d H:i')); ?></td>
                            <td>
                                <?php if($f->followable instanceof \App\Models\CrmLead): ?>
                                    <a href="<?php echo e(route('crm.leads.show', $f->followable)); ?>">线索 · <?php echo e(\Illuminate\Support\Str::limit($f->followable->name, 12)); ?></a>
                                <?php elseif($f->followable instanceof \App\Models\CrmOpportunity): ?>
                                    <a href="<?php echo e(route('crm.opportunities.show', $f->followable)); ?>">商机 · <?php echo e(\Illuminate\Support\Str::limit($f->followable->name, 12)); ?></a>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                            <td><?php echo e(\App\Models\CrmFollowUp::typeLabel($f->type)); ?></td>
                            <td class="muted"><?php echo e(\Illuminate\Support\Str::limit($f->content, 50)); ?></td>
                            <td class="muted"><?php echo e($f->user?->name ?? '—'); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="5"><div class="empty"><div class="big">🤝</div>暂无跟进记录</div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/crm/index.blade.php ENDPATH**/ ?>