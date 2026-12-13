<?php $__env->startSection('title', '确认订单'); ?>
<?php $__env->startSection('desc', '填写收货信息并提交订单（支付前不减库存）'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn" href="<?php echo e(route('mall.cart')); ?>">← 返回购物车</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <?php
        $promoDiscount = $activePromotions->max(fn ($p) => $p->discountFor($total)) ?? 0;
        $promoDiscount = round((float) $promoDiscount, 2);
    ?>
    <div class="two-col">
        <div>
            <form method="post" action="<?php echo e(route('mall.orders.store')); ?>" id="checkout-form">
                <?php echo csrf_field(); ?>
                <div class="card">
                    <div class="card-head"><h2 class="card-title">收货信息</h2></div>
                    <div class="card-body">
                        <div class="form-row">
                            <div class="field"><label>收货人 *</label><input type="text" name="contact_name" value="<?php echo e(old('contact_name')); ?>" maxlength="60" required></div>
                            <div class="field"><label>联系电话 *</label><input type="text" name="contact_phone" value="<?php echo e(old('contact_phone')); ?>" maxlength="30" required></div>
                        </div>
                        <div class="field" style="margin-top:10px"><label>收货地址</label><input type="text" name="address" value="<?php echo e(old('address')); ?>" maxlength="255"></div>
                        <div class="field" style="margin-top:10px"><label>订单备注</label><textarea name="note" rows="2" maxlength="500"><?php echo e(old('note')); ?></textarea></div>
                    </div>
                </div>

                <div class="card" style="margin-top:14px">
                    <div class="card-head"><h2 class="card-title">优惠券</h2></div>
                    <div class="card-body tight">
                        <?php $__empty_1 = true; $__currentLoopData = $availableCoupons; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $uc): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <label style="display:flex;align-items:center;gap:10px;padding:10px 0;border-bottom:1px solid var(--line);cursor:pointer">
                                <input type="radio" name="coupon_id" value="<?php echo e($uc->id); ?>"
                                       data-discount="<?php echo e($uc->coupon->discountFor($total)); ?>"
                                       <?php if(old('coupon_id') == $uc->id): ?> checked <?php endif; ?>>
                                <div style="flex:1">
                                    <strong><?php echo e($uc->coupon->name); ?></strong>
                                    <span class="badge badge-warn" style="margin-left:8px"><?php echo e($uc->coupon->label()); ?></span>
                                    <div class="muted small"><?php echo e($uc->coupon->usageText()); ?></div>
                                </div>
                                <div class="up strong">可省 ¥<?php echo e(number_format($uc->coupon->discountFor($total), 2)); ?></div>
                            </label>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <div class="empty"><div class="big">🎫</div>暂无可用优惠券，可在「优惠券」中心领取</div>
                        <?php endif; ?>
                        <div class="muted small" style="padding-top:8px">券与全场活动优惠取较大者，不叠加使用</div>
                    </div>
                </div>

                <div class="card" style="margin-top:14px">
                    <div class="card-head"><h2 class="card-title">全场活动</h2></div>
                    <div class="card-body tight">
                        <?php $__empty_1 = true; $__currentLoopData = $activePromotions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $promotion): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <div style="display:flex;align-items:center;gap:10px;padding:10px 0;border-bottom:1px solid var(--line)">
                                <span class="badge badge-primary"><?php echo e($promotion->label()); ?></span>
                                <div>
                                    <strong><?php echo e($promotion->name); ?></strong>
                                    <?php if($promotion->description): ?>
                                        <div class="muted small"><?php echo e($promotion->description); ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <div class="empty"><div class="big">🎉</div>暂无进行中的全场活动</div>
                        <?php endif; ?>
                        <div class="muted small" style="padding-top:8px">下单时自动应用当前最优活动</div>
                    </div>
                </div>

                <div style="margin-top:14px"><button class="btn btn-primary" type="submit">提交订单</button></div>
            </form>
        </div>
        <div>
            <div class="card">
                <div class="card-head"><h2 class="card-title">订单明细</h2></div>
                <div class="card-body tight">
                    <div class="table-wrap">
                        <table class="tbl">
                            <thead><tr><th>商品</th><th>单价</th><th>数量</th><th>小计</th></tr></thead>
                            <tbody>
                            <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cart): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <tr>
                                    <td><?php echo e($cart->mallProduct?->name); ?></td>
                                    <td class="up">¥<?php echo e(number_format($cart->mallProduct?->price ?? 0, 2)); ?></td>
                                    <td><?php echo e($cart->qty); ?></td>
                                    <td class="up">¥<?php echo e(number_format($cart->subtotal(), 2)); ?></td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </tbody>
                            <tfoot>
                                <tr><td colspan="3" class="right strong">合计</td><td class="up strong" id="sub-total">¥<?php echo e(number_format($total, 2)); ?></td></tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card" style="margin-top:14px">
                <div class="card-head"><h2 class="card-title">金额汇总</h2></div>
                <div class="card-body tight">
                    <div class="form-row" style="justify-content:space-between">
                        <span>商品金额</span>
                        <span class="up">¥<?php echo e(number_format($total, 2)); ?></span>
                    </div>
                    <div class="form-row" style="justify-content:space-between;margin-top:6px">
                        <span>优惠（券 / 活动）</span>
                        <span class="up strong" id="discount-text" style="color:var(--danger,#e5533d)">-¥<?php echo e(number_format($promoDiscount, 2)); ?></span>
                    </div>
                    <div class="form-row" style="justify-content:space-between;margin-top:6px;border-top:1px solid var(--line);padding-top:8px">
                        <span class="strong">应付金额</span>
                        <span class="up strong" id="pay-total">¥<?php echo e(number_format(max(0, $total - $promoDiscount), 2)); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var total = <?php echo e((float) $total); ?>;
            var promoDiscount = <?php echo e($promoDiscount); ?>;
            var radios = document.querySelectorAll('input[name="coupon_id"]');

            function recalc() {
                var discount = promoDiscount;
                radios.forEach(function (r) {
                    if (r.checked) {
                        var d = parseFloat(r.getAttribute('data-discount')) || 0;
                        if (d > discount) {
                            discount = d;
                        }
                    }
                });
                discount = Math.max(0, discount);
                var pay = Math.max(0, total - discount);
                document.getElementById('discount-text').textContent = '-¥' + discount.toFixed(2);
                document.getElementById('pay-total').textContent = '¥' + pay.toFixed(2);
            }

            radios.forEach(function (r) { r.addEventListener('change', recalc); });
        })();
    </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH G:\ERP源码_M盘\MornrainERP\resources\views/mall/checkout.blade.php ENDPATH**/ ?>