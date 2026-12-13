<?php $__env->startSection('title', isset($survey) ? '编辑问卷' : '新建问卷'); ?>
<?php $__env->startSection('desc', isset($survey) ? '调整标题与题目结构' : '创建问卷并设置题目'); ?>

<?php $__env->startSection('actions'); ?>
    <a class="btn" href="<?php echo e(isset($survey) ? route('survey.show', $survey) : route('survey.index')); ?>">返回</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="card">
        <div class="card-head"><h2 class="card-title"><?php echo e(isset($survey) ? '编辑问卷' : '新建问卷'); ?></h2></div>
        <div class="card-body">
            <?php if(isset($survey) && ! $editable): ?>
                <div class="alert alert-err">该问卷已发布或已有答卷，仅可修改标题与描述，题目结构不可调整。</div>
            <?php endif; ?>
            <?php if($errors->any()): ?>
                <div class="alert alert-err">
                    <ul><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($e); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?php echo e(isset($survey) ? route('survey.update', $survey) : route('survey.store')); ?>" class="form-grid">
                <?php echo csrf_field(); ?>
                <?php if(isset($survey)): ?>
                    <?php echo method_field('PUT'); ?>
                <?php endif; ?>

                <div class="field field-full">
                    <label>问卷标题 <span class="req">*</span></label>
                    <input type="text" name="title" value="<?php echo e(old('title', $survey->title ?? '')); ?>" placeholder="如：客户满意度调研" required maxlength="120">
                </div>
                <div class="field field-full">
                    <label>问卷说明</label>
                    <textarea name="description" rows="3" placeholder="面向谁的问卷、填写提示…" maxlength="2000"><?php echo e(old('description', $survey->description ?? '')); ?></textarea>
                </div>

                <div class="field field-full">
                    <label>题目 <span class="req">*</span></label>
                    <div id="questions"></div>
                    <button type="button" class="btn btn-sm" onclick="addQuestion()">＋ 添加题目</button>
                </div>

                <div class="field field-full">
                    <button type="submit" class="btn btn-primary">保存</button>
                    <a class="btn" href="<?php echo e(isset($survey) ? route('survey.show', $survey) : route('survey.index')); ?>">取消</a>
                </div>
            </form>
        </div>
    </div>

    <?php
        $initial = isset($survey)
            ? $survey->questions->map(fn ($q) => [
                'type' => $q->type,
                'title' => $q->title,
                'required' => (bool) $q->required,
                'options' => $q->hasOptions() ? $q->options->pluck('label')->all() : [],
            ])->all()
            : [];
    ?>

    <script>
        const TYPES = <?php echo json_encode($questionTypes, 15, 512) ?>;
        let qSeq = 0;

        function esc(v) {
            return (v ?? '').toString().replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }

        function optionsBlock(qi, options = []) {
            return `<div class="opts" data-qi="${qi}">
                ${options.map((o, i) => optionRow(qi, i, o)).join('')}
                <button type="button" class="btn btn-sm" onclick="addOption(${qi})">＋ 选项</button>
            </div>`;
        }

        function optionRow(qi, oi, label = '') {
            return `<div class="opt-row" style="display:flex;gap:6px;margin-bottom:6px;align-items:center">
                <input type="text" name="questions[${qi}][options][${oi}]" value="${esc(label)}" placeholder="选项内容" style="flex:1" maxlength="255">
                <button type="button" class="btn btn-sm btn-danger" onclick="this.parentElement.remove()">✕</button>
            </div>`;
        }

        function addQuestion(data = {}) {
            const qi = qSeq++;
            const type = data.type ?? 'single';
            const required = data.required ?? true;
            const options = data.options ?? [];

            const row = document.createElement('div');
            row.className = 'q-row';
            row.dataset.qi = qi;
            row.style.cssText = 'border:1px solid var(--line-2);border-radius:10px;padding:12px;margin-bottom:12px;background:var(--bg-soft)';

            let html = `
                <div style="display:flex;gap:8px;margin-bottom:8px">
                    <select name="questions[${qi}][type]" class="q-type" onchange="onTypeChange(this)">
                        ${Object.entries(TYPES).map(([k, v]) => `<option value="${k}" ${k === type ? 'selected' : ''}>${v}</option>`).join('')}
                    </select>
                    <input type="text" name="questions[${qi}][title]" value="${esc(data.title)}" placeholder="题目内容，如：您对本次服务的满意度？" style="flex:1" required maxlength="255">
                    <label style="white-space:nowrap;display:flex;align-items:center;gap:4px;font-size:12px">
                        <input type="hidden" name="questions[${qi}][required]" value="0">
                        <input type="checkbox" name="questions[${qi}][required]" value="1" ${required ? 'checked' : ''}> 必答
                    </label>
                    <button type="button" class="btn btn-sm btn-danger" onclick="this.closest('.q-row').remove()">删除</button>
                </div>`;
            row.innerHTML = html;
            row.insertAdjacentHTML('beforeend', `<div class="q-opts"></div>`);

            document.getElementById('questions').appendChild(row);
            row.querySelector('.q-opts').innerHTML = type === 'single' || type === 'multi' ? optionsBlock(qi, options) : '';
        }

        function onTypeChange(sel) {
            const qi = sel.closest('.q-row').dataset.qi;
            const box = sel.closest('.q-row').querySelector('.q-opts');
            box.innerHTML = (sel.value === 'single' || sel.value === 'multi') ? optionsBlock(qi) : '';
        }

        function addOption(qi) {
            const opts = document.querySelector(`.opts[data-qi="${qi}"]`);
            opts.insertBefore(optionRow(qi, opts.querySelectorAll('.opt-row').length), opts.lastElementChild);
        }

        // 编辑模式回填
        document.addEventListener('DOMContentLoaded', () => {
            const initial = <?php echo json_encode($initial, 15, 512) ?>;
            (initial.length ? initial : [{ type: 'single', title: '', required: true, options: [''] }]).forEach(d => addQuestion(d));
        });
    </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\linga\Desktop\MornrainERP\resources\views/survey/create.blade.php ENDPATH**/ ?>