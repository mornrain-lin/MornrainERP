<?php $__env->startSection('title', '设计报表：'.$template->name); ?>
<?php $__env->startSection('desc', '调整数据源 / 展示列 / 筛选项'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn" href="<?php echo e(route('report-design.show', $template)); ?>">返回运行</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <?php if($errors->any()): ?>
        <div class="alert alert-err">
            <ul style="margin:0;padding-left:18px">
                <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li><?php echo e($e); ?></li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php
        $selectedColumns = collect($template->columns)->pluck('field')->all();
        $selectedFilters = collect($template->filters)->map(fn ($f) => $f['field'].':'.$f['operator'])->all();
    ?>

    <form method="POST" action="<?php echo e(route('report-design.update', $template)); ?>" class="form-grid" id="designerForm">
        <?php echo csrf_field(); ?>
        <?php echo method_field('PUT'); ?>

        <div class="field">
            <label class="field-label">报表名称 <span class="req">*</span></label>
            <input type="text" name="name" value="<?php echo e(old('name', $template->name)); ?>" required maxlength="120">
        </div>
        <div class="field">
            <label class="field-label">报表编码 <span class="req">*</span></label>
            <input type="text" name="code" value="<?php echo e(old('code', $template->code)); ?>" required maxlength="60" pattern="[a-z0-9_]+">
            <p class="muted" style="font-size:12px;margin:4px 0 0">小写字母 / 数字 / 下划线，全局唯一</p>
        </div>
        <div class="field">
            <label class="field-label">数据源 <span class="req">*</span></label>
            <select name="data_source" id="dataSource" required>
                <?php $__currentLoopData = $sources; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $src): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($key); ?>" <?php echo e(old('data_source', $template->data_source) === $key ? 'selected' : ''); ?>><?php echo e($src['label']); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
        <div class="field field-full">
            <label class="field-label">报表说明</label>
            <input type="text" name="description" value="<?php echo e(old('description', $template->description)); ?>" maxlength="255">
        </div>

        <div class="field field-full">
            <label class="field-label">展示列 <span class="req">*</span>（至少勾选一列）</label>
            <?php $__currentLoopData = $sources; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $src): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="source-panel" id="panel-<?php echo e($key); ?>" style="<?php echo e(old('data_source', $template->data_source) === $key ? '' : 'display:none'); ?>">
                    <div style="display:flex;flex-wrap:wrap;gap:10px">
                        <?php $__currentLoopData = $src['fields']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <label style="display:flex;align-items:center;gap:5px;font-size:13px;background:var(--line-2);padding:4px 10px;border-radius:6px">
                                <input type="checkbox" name="col_fields[<?php echo e($f['field']); ?>]" value="<?php echo e($f['field']); ?>|<?php echo e($f['label']); ?>"
                                       <?php echo e(in_array($f['field'], $selectedColumns) ? 'checked' : ''); ?>>
                                <?php echo e($f['label']); ?>

                            </label>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>

        <div class="field field-full">
            <label class="field-label">筛选项（可选）</label>
            <?php $__currentLoopData = $sources; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $src): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="source-panel" id="filter-panel-<?php echo e($key); ?>" style="<?php echo e(old('data_source', $template->data_source) === $key ? '' : 'display:none'); ?>">
                    <div style="display:flex;flex-wrap:wrap;gap:10px">
                        <?php $__currentLoopData = $src['filters']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <label style="display:flex;align-items:center;gap:5px;font-size:13px;background:var(--line-2);padding:4px 10px;border-radius:6px">
                                <input type="checkbox" name="filter_fields[<?php echo e($f['field']); ?>]" value="<?php echo e($f['operator']); ?>"
                                       <?php echo e(in_array($f['field'].':'.$f['operator'], $selectedFilters) ? 'checked' : ''); ?>>
                                <?php echo e($f['label']); ?>（<?php echo e($f['operator'] === 'eq' ? '精确' : ($f['operator'] === 'contains' ? '包含' : '区间')); ?>）
                            </label>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>

        <div class="field field-full">
            <button type="submit" class="btn btn-primary" onclick="return checkColumns()">保存</button>
        </div>
    </form>

    <script>
        const sourceSelect = document.getElementById('dataSource');
        sourceSelect.addEventListener('change', function () {
            document.querySelectorAll('.source-panel').forEach(p => p.style.display = 'none');
            const key = this.value;
            if (key) {
                document.getElementById('panel-' + key).style.display = '';
                document.getElementById('filter-panel-' + key).style.display = '';
            }
        });
        function checkColumns() {
            const key = sourceSelect.value;
            if (!key) return true;
            const checked = document.getElementById('panel-' + key).querySelectorAll('input:checked').length;
            if (checked === 0) {
                alert('请至少勾选一列展示字段');
                return false;
            }
            return true;
        }
    </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH G:\ERP源码_M盘\MornrainERP\resources\views/report-design/edit.blade.php ENDPATH**/ ?>