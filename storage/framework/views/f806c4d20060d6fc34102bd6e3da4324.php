<?php $__env->startSection('title', $editing ? '编辑商城商品' : '上架商城商品'); ?>
<?php $__env->startSection('desc', '关联 ERP 商品（库存口径统一），设置商城售价与促销价'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn" href="<?php echo e(route('mall.products.index')); ?>">← 返回</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <form method="post" action="<?php echo e($editing ? route('mall.products.update', $mp) : route('mall.products.store')); ?>">
        <?php echo csrf_field(); ?>
        <?php if($editing): ?> <?php echo method_field('put'); ?> <?php endif; ?>
        <div class="card">
            <div class="card-head"><h2 class="card-title">商品信息</h2></div>
            <div class="card-body">
                <div class="form-row">
                    <div class="field">
                        <label>关联 ERP 商品 *</label>
                        <select name="product_id" required>
                            <option value="">— 选择商品 —</option>
                            <?php $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($p->id); ?>" <?php if(old('product_id', $mp->product_id ?? '') == $p->id): echo 'selected'; endif; ?>><?php echo e($p->sku); ?> · <?php echo e($p->name); ?>（库存 <?php echo e($p->stock); ?>）</option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <div class="field"><label>展示名称</label><input type="text" name="name" value="<?php echo e(old('name', $mp->name ?? '')); ?>" maxlength="120" placeholder="留空则取 ERP 商品名"></div>
                </div>
                <div class="form-row">
                    <div class="field"><label>商城售价（CNY）*</label><input type="number" step="0.01" name="price" value="<?php echo e(old('price', $mp->price ?? '')); ?>" min="0" required></div>
                    <div class="field"><label>促销原价（划线价）</label><input type="number" step="0.01" name="original_price" value="<?php echo e(old('original_price', $mp->original_price ?? '')); ?>" min="0"></div>
                </div>
                <div class="form-row">
                    <div class="field"><label>封面（emoji 或图片地址）</label><input type="text" name="cover" value="<?php echo e(old('cover', $mp->cover ?? '')); ?>" maxlength="160" placeholder="例如 🍯 或 https://..."></div>
                    <div class="field"><label>排序</label><input type="number" name="sort" value="<?php echo e(old('sort', $mp->sort ?? 0)); ?>"></div>
                </div>
                <div class="field" style="margin-top:10px">
                    <label class="chk"><input type="checkbox" name="is_online" value="1" <?php if(old('is_online', $mp->is_online ?? false)): echo 'checked'; endif; ?>> 立即上架（在前台展示）</label>
                </div>
                <div class="field" style="margin-top:10px"><label>商品描述</label><textarea name="description" rows="3" maxlength="2000"><?php echo e(old('description', $mp->description ?? '')); ?></textarea></div>
            </div>
        </div>
        <div style="margin-top:14px"><button class="btn btn-primary" type="submit"><?php echo e($editing ? '保存修改' : '上架'); ?></button></div>
    </form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/mall/product-form.blade.php ENDPATH**/ ?>