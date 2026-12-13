<?php $__env->startSection('title', 'AI 经营助手'); ?>
<?php $__env->startSection('desc', '规则式经营洞察 · 异常预警 · 智能建议（本地计算，无外部依赖）'); ?>

<?php $__env->startSection('actions'); ?>
    <form method="get" style="display:inline-flex;gap:8px;align-items:center" onsubmit="return false">
        <label class="muted" style="font-size:12px">分析窗口</label>
        <select name="days" onchange="location.href='?days='+this.value">
            <option value="7" <?php if($days===7): echo 'selected'; endif; ?>>近 7 天</option>
            <option value="14" <?php if($days===14): echo 'selected'; endif; ?>>近 14 天</option>
            <option value="30" <?php if($days===30): echo 'selected'; endif; ?>>近 30 天</option>
            <option value="60" <?php if($days===60): echo 'selected'; endif; ?>>近 60 天</option>
            <option value="90" <?php if($days===90): echo 'selected'; endif; ?>>近 90 天</option>
        </select>
    </form>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    
    <div class="kpi-grid" style="margin-bottom:16px">
        <div class="kpi kpi-accent amber"><div class="kpi-label">⚠️ 风险信号</div><div class="kpi-value"><?php echo e($totalRisk); ?></div></div>
        <div class="kpi kpi-accent"><div class="kpi-label">📉 低库存</div><div class="kpi-value"><?php echo e($ctx['lowStock']->count()); ?></div></div>
        <div class="kpi kpi-accent red"><div class="kpi-label">💸 利润异常</div><div class="kpi-value"><?php echo e($ctx['profitAnomalies']->count()); ?></div></div>
        <div class="kpi kpi-accent"><div class="kpi-label">⏰ 逾期(应付+应收)</div><div class="kpi-value"><?php echo e($ctx['overduePayables']->count() + $ctx['overdueReceivables']->count()); ?></div></div>
    </div>

    <div class="card" style="margin-bottom:16px">
        <div class="card-head"><h2 class="card-title">🤖 智能问答</h2><span class="badge">本地规则式 · 免配置</span></div>
        <div class="card-body">
            <form method="post" action="<?php echo e(route('ai.ask', ['days' => $days])); ?>" style="display:flex;gap:8px;align-items:center">
                <?php echo csrf_field(); ?>
                <input type="text" name="question" required maxlength="200" value="<?php echo e(old('question', session('ask.question') ?? '')); ?>"
                       placeholder="试试问：本月毛利如何？哪些商品低于安全库存？应收回款有哪些逾期？近期销售趋势？人力成本占比？"
                       style="flex:1">
                <button type="submit" class="btn">分析</button>
            </form>
            <?php $ask = session('ask'); ?>
            <?php if($ask): ?>
                <div style="margin-top:10px;padding:10px 12px;background:var(--bg);border:1px solid var(--line);border-radius:8px">
                    <div class="muted" style="font-size:12px;margin-bottom:4px">Q：<?php echo e($ask['question']); ?></div>
                    <div style="font-size:14px;line-height:1.7"><?php echo e($ask['answer']); ?></div>
                    <?php if($ask['rows']->isNotEmpty()): ?>
                        <div class="table-wrap" style="margin-top:8px">
                            <table class="tbl">
                                <?php $__currentLoopData = $ask['rows']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <tr><?php $__currentLoopData = $row; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cell): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><td><?php echo e($cell); ?></td><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card" style="margin-bottom:16px">
        <div class="card-head"><h2 class="card-title">🤖 经营建议</h2></div>
        <div class="card-body">
            <ul style="margin:0;padding-left:18px;line-height:2">
                <?php $__currentLoopData = $suggestions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tip): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li><?php echo e($tip); ?></li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
        </div>
    </div>

    
    <div style="display:flex;gap:16px;align-items:flex-start;flex-wrap:wrap;margin-bottom:16px">
        <div style="flex:2;min-width:460px">
            <div class="card">
                <div class="card-head">
                    <h2 class="card-title">📈 销售趋势（近 <?php echo e($days); ?> 天逐日营收）</h2>
                    <span class="badge <?php echo e(($trends['growth'] ?? 0) < 0 ? 'badge-warn' : 'badge-ok'); ?>">
                        后半段较前半段：<?php echo e(is_null($trends['growth']) ? '样本不足' : round($trends['growth'], 2) . '%'); ?>

                    </span>
                </div>
                <div class="card-body tight">
                    <div style="display:flex;gap:2px;align-items:flex-end;height:96px;padding:4px 0;overflow-x:auto">
                        <?php $maxRev = max($trends['daily']->max('revenue'), 1); ?>
                        <?php $__empty_1 = true; $__currentLoopData = $trends['daily']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <div title="<?php echo e($d['date']); ?>：¥<?php echo e(number_format($d['revenue'], 2)); ?>（<?php echo e($d['count']); ?> 单）"
                                 style="flex:1;min-width:14px;background:<?php echo e($d['profit'] < 0 ? 'var(--danger,#e5484d)' : 'var(--primary,#0b6bcb)'); ?>;height:<?php echo e(max(3, round($d['revenue'] / $maxRev * 96))); ?>px;border-radius:2px 2px 0 0"></div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <div class="empty" style="padding:30px">该窗口暂无有效订单</div>
                        <?php endif; ?>
                    </div>
                    <div style="display:flex;justify-content:space-between;font-size:12px;color:var(--muted,#8899aa)">
                        <span>累计营收 <b>¥<?php echo e(number_format($trends['total_revenue'], 2)); ?></b></span>
                        <span>毛利 <b class="<?php echo e($trends['total_profit'] < 0 ? 'down' : 'up'); ?>">¥<?php echo e(number_format($trends['total_profit'], 2)); ?></b></span>
                        <span>日均 <b>¥<?php echo e(number_format($trends['avg_revenue'], 2)); ?></b></span>
                    </div>
                </div>
            </div>
        </div>

        <div style="flex:1;min-width:300px">
            <div class="card" style="margin-bottom:14px">
                <div class="card-head"><h2 class="card-title">🔮 滚动预测</h2></div>
                <div class="card-body">
                    <div class="kpi-grid" style="margin:0">
                        <div class="kpi"><div class="kpi-label">日均营收</div><div class="kpi-value">¥<?php echo e(number_format($forecast['daily_avg'], 0)); ?></div></div>
                        <div class="kpi kpi-accent"><div class="kpi-label">未来 30 天预测</div><div class="kpi-value">¥<?php echo e(number_format($forecast['next30'], 0)); ?></div></div>
                        <div class="kpi"><div class="kpi-label">库存资金占用</div><div class="kpi-value">¥<?php echo e(number_format($forecast['stock_capital'], 0)); ?></div></div>
                        <div class="kpi kpi-accent amber"><div class="kpi-label">低库存缺口</div><div class="kpi-value"><?php echo e($forecast['shortage']); ?> 件</div></div>
                    </div>
                    <div class="muted" style="font-size:12px;margin-top:8px">
                        库存资金约相当于 <?php echo e($forecast['capital_ratio']); ?> 天销售额（资金周转粗估）。
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div style="display:flex;gap:16px;align-items:flex-start;flex-wrap:wrap;margin-bottom:16px">
        <div style="flex:1;min-width:300px">
            <div class="card">
                <div class="card-head"><h2 class="card-title">🧮 收入结构（近 <?php echo e($days); ?> 天按渠道）</h2></div>
                <div class="card-body tight">
                    <?php $bTotal = max($breakdown->sum('revenue'), 1); ?>
                    <?php $__empty_1 = true; $__currentLoopData = $breakdown; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <div style="margin-bottom:10px">
                            <div style="display:flex;justify-content:space-between;font-size:13px">
                                <span><?php echo e($b['source']); ?> <span class="muted">(<?php echo e($b['count']); ?> 单)</span></span>
                                <b>¥<?php echo e(number_format($b['revenue'], 2)); ?> <span class="muted"><?php echo e(round($b['revenue'] / $bTotal * 100, 1)); ?>%</span></b>
                            </div>
                            <div style="height:8px;background:var(--bg,#eef2f7);border-radius:4px;margin-top:4px">
                                <div style="height:8px;width:<?php echo e(round($b['revenue'] / $bTotal * 100, 1)); ?>%;background:var(--primary,#0b6bcb);border-radius:4px"></div>
                            </div>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <div class="empty" style="padding:12px">该窗口暂无有效订单</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div style="flex:1;min-width:300px">
            <div class="card">
                <div class="card-head"><h2 class="card-title">🧑‍💼 人力成本（<?php echo e($laborCost['period']); ?>）</h2></div>
                <div class="card-body">
                    <div class="kpi-grid" style="margin:0">
                        <div class="kpi"><div class="kpi-label">工资净额合计</div><div class="kpi-value">¥<?php echo e(number_format($laborCost['total'], 0)); ?></div></div>
                        <div class="kpi kpi-accent"><div class="kpi-label">其中已发放</div><div class="kpi-value">¥<?php echo e(number_format($laborCost['paid'], 0)); ?></div></div>
                        <div class="kpi"><div class="kpi-label">在职人数</div><div class="kpi-value"><?php echo e($laborCost['headcount']); ?></div></div>
                        <div class="kpi kpi-accent amber"><div class="kpi-label">人均</div><div class="kpi-value">¥<?php echo e(number_format($laborCost['per_capita'], 0)); ?></div></div>
                    </div>
                    <div class="muted" style="font-size:12px;margin-top:8px">
                        工资占近 30 天营收 <b><?php echo e($laborCost['revenue_ratio']); ?>%</b>，可结合招聘/考勤/薪资模块联动分析。
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div style="display:flex;gap:16px;align-items:flex-start;flex-wrap:wrap">
        <div style="flex:2;min-width:460px">
            
            <div class="card" style="margin-bottom:14px">
                <div class="card-head"><h2 class="card-title">📦 低库存预警</h2><span class="badge badge-warn"><?php echo e($ctx['lowStock']->count()); ?></span></div>
                <div class="card-body tight">
                    <div class="table-wrap">
                        <table class="tbl">
                            <thead><tr><th>SKU</th><th>商品</th><th>当前库存</th><th>安全库存</th><th>缺口</th></tr></thead>
                            <tbody>
                            <?php $__empty_1 = true; $__currentLoopData = $ctx['lowStock']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                <?php $safe = $p->safety_stock > 0 ? $p->safety_stock : (int) \App\Models\Setting::get('default_safety_stock', 0); ?>
                                <tr>
                                    <td class="mono"><?php echo e($p->sku); ?></td>
                                    <td><?php echo e($p->name); ?></td>
                                    <td class="down"><?php echo e($p->stock); ?></td>
                                    <td><?php echo e($safe); ?></td>
                                    <td><b><?php echo e(max(0, $safe - $p->stock)); ?></b></td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <tr><td colspan="5"><div class="empty" style="padding:14px">库存均在安全线以上</div></td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            
            <div class="card" style="margin-bottom:14px">
                <div class="card-head"><h2 class="card-title">📉 利润异常订单（毛利率＜5% 或负利润）</h2></div>
                <div class="card-body tight">
                    <div class="table-wrap">
                        <table class="tbl">
                            <thead><tr><th>订单号</th><th>收入(CNY)</th><th>成本</th><th>利润</th><th>毛利率</th></tr></thead>
                            <tbody>
                            <?php $__empty_1 = true; $__currentLoopData = $ctx['profitAnomalies']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                <tr>
                                    <td class="mono"><?php echo e($r['order']->order_no); ?></td>
                                    <td>¥<?php echo e(number_format($r['revenue'], 2)); ?></td>
                                    <td>¥<?php echo e(number_format($r['cost'], 2)); ?></td>
                                    <td class="<?php echo e($r['profit'] < 0 ? 'down' : 'up'); ?>"><b>¥<?php echo e(number_format($r['profit'], 2)); ?></b></td>
                                    <td class="<?php echo e($r['margin'] < 0 ? 'down' : 'up'); ?>"><?php echo e($r['margin']); ?>%</td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <tr><td colspan="5"><div class="empty" style="padding:14px">未发现低毛利订单</div></td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            
            <div class="card">
                <div class="card-head"><h2 class="card-title">⏰ 逾期跟进</h2></div>
                <div class="card-body">
                    <div class="muted" style="font-size:12px;margin-bottom:6px">应付逾期（采购单到期未入库）</div>
                    <?php $__empty_1 = true; $__currentLoopData = $ctx['overduePayables']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $po): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <div style="font-size:13px;padding:4px 0;border-bottom:1px solid var(--line)">
                            <span class="badge badge-danger">逾期</span> <?php echo e($po->po_no); ?> · <?php echo e($po->supplier?->name ?? '—'); ?> · 到期 <?php echo e($po->expected_at?->format('Y-m-d')); ?> · ¥<?php echo e(number_format($po->total_amount,2)); ?>

                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <div class="empty" style="padding:8px">无应付逾期</div>
                    <?php endif; ?>
                    <div class="muted" style="font-size:12px;margin:10px 0 6px">应收逾期（销售单到期未回款）</div>
                    <?php $__empty_1 = true; $__currentLoopData = $ctx['overdueReceivables']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $so): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <div style="font-size:13px;padding:4px 0;border-bottom:1px solid var(--line)">
                            <span class="badge badge-warn">逾期</span> <?php echo e($so->so_no); ?> · <?php echo e($so->customer?->name ?? '—'); ?> · 到期 <?php echo e($so->expected_at?->format('Y-m-d')); ?> · 未回款 ¥<?php echo e(number_format($so->total_amount - $so->paid_amount, 2)); ?>

                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <div class="empty" style="padding:8px">无应收逾期</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div style="flex:1;min-width:300px">
            
            <div class="card" style="margin-bottom:14px">
                <div class="card-head"><h2 class="card-title">🔥 热销 Top</h2></div>
                <div class="card-body tight">
                    <?php $__empty_1 = true; $__currentLoopData = $ctx['topSellers']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <div style="display:flex;justify-content:space-between;font-size:13px;padding:5px 0;border-bottom:1px solid var(--line)">
                            <span><?php echo e($i+1); ?>. <?php echo e($row['product']->name); ?></span>
                            <b class="up"><?php echo e($row['sold']); ?> 件</b>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <div class="empty" style="padding:10px">近期无销售</div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="card">
                <div class="card-head"><h2 class="card-title">🐌 滞销（零销有库存）</h2></div>
                <div class="card-body tight">
                    <?php $__empty_1 = true; $__currentLoopData = $ctx['slowMovers']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <div style="display:flex;justify-content:space-between;font-size:13px;padding:5px 0;border-bottom:1px solid var(--line)">
                            <span><?php echo e($p->name); ?></span>
                            <span class="muted">库存 <?php echo e($p->stock); ?></span>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <div class="empty" style="padding:10px">无滞销商品</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/ai/index.blade.php ENDPATH**/ ?>