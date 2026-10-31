@extends('layouts.app')

@section('title', '项目看板 · ' . $project->name)
@section('desc', $project->code . ' · 任务看板 · 工时填报 · 进度 ' . $project->progress . '%')

@section('actions')
    <a class="btn" href="{{ route('pm.index') }}">← 项目列表</a>
    <a class="btn" href="{{ route('pm.edit', $project) }}">编辑项目</a>
@endsection

@section('content')
    {{-- 项目信息 --}}
    <div class="card">
        <div class="card-head">
            <h2 class="card-title">{{ $project->name }}</h2>
            <span class="badge badge-{{ \App\Models\PmProject::statusTone($project->status) }}">{{ \App\Models\PmProject::statusLabel($project->status) }}</span>
            <span class="badge badge-muted">{{ \App\Models\PmProject::priorityLabels()[$project->priority] ?? '普通' }}优先级</span>
        </div>
        <div class="card-body">
            <div class="form-grid">
                <div class="field"><span class="field-label">项目编号</span><div class="strong mono">{{ $project->code }}</div></div>
                <div class="field"><span class="field-label">负责人</span><div>{{ $project->owner?->name ?? '未指定' }}</div></div>
                <div class="field"><span class="field-label">关联客户</span><div>{{ $project->customer?->name ?? '—' }}</div></div>
                <div class="field"><span class="field-label">计划周期</span><div class="muted">
                    {{ $project->start_date?->format('Y-m-d') ?? '—' }} ~ {{ $project->due_date?->format('Y-m-d') ?? '—' }}
                </div></div>
                <div class="field"><span class="field-label">项目预算</span><div class="strong">{{ $project->budget > 0 ? '¥' . number_format($project->budget, 2) : '未设预算' }}</div></div>
                <div class="field"><span class="field-label">任务数</span><div class="strong">{{ $project->tasks->count() }}（已完成 {{ $project->tasks->where('status', \App\Models\PmTask::STATUS_DONE)->count() }}）</div></div>
                <div class="field"><span class="field-label">累计工时</span><div class="strong">{{ number_format((float) $project->tasks->sum('spent_hours'), 1) }} h</div></div>
                <div class="field"><span class="field-label">项目说明</span><div class="muted">{{ $project->remark ?: '—' }}</div></div>
            </div>

            <div style="margin-top:14px;display:flex;align-items:center;gap:12px">
                <span class="field-label" style="min-width:64px">整体进度</span>
                <div style="flex:1;height:10px;background:var(--line);border-radius:5px;overflow:hidden">
                    <div style="width:{{ $project->progress }}%;height:100%;background:var(--primary,#3b6ef0)"></div>
                </div>
                <span class="strong mono" style="width:44px;text-align:right">{{ $project->progress }}%</span>
            </div>

            <div style="margin-top:16px;display:flex;gap:8px;flex-wrap:wrap">
                @if ($project->status === \App\Models\PmProject::STATUS_ACTIVE)
                    <form method="post" action="{{ route('pm.move-status', $project) }}">@csrf
                        <input type="hidden" name="status" value="{{ \App\Models\PmProject::STATUS_PAUSED }}">
                        <button class="btn btn-sm" type="submit">暂停项目</button>
                    </form>
                    <form method="post" action="{{ route('pm.move-status', $project) }}"
                          onsubmit="return confirm('确认完成项目？进度将置为 100%')">@csrf
                        <input type="hidden" name="status" value="{{ \App\Models\PmProject::STATUS_COMPLETED }}">
                        <button class="btn btn-sm btn-primary" type="submit">标记完成</button>
                    </form>
                @elseif (in_array($project->status, [\App\Models\PmProject::STATUS_PAUSED, \App\Models\PmProject::STATUS_COMPLETED]))
                    <form method="post" action="{{ route('pm.move-status', $project) }}">@csrf
                        <input type="hidden" name="status" value="{{ \App\Models\PmProject::STATUS_ACTIVE }}">
                        <button class="btn btn-sm" type="submit">恢复进行</button>
                    </form>
                @endif
                @if ($project->status !== \App\Models\PmProject::STATUS_ARCHIVED)
                    <form method="post" action="{{ route('pm.move-status', $project) }}"
                          onsubmit="return confirm('归档后项目转入历史，确认归档？')">@csrf
                        <input type="hidden" name="status" value="{{ \App\Models\PmProject::STATUS_ARCHIVED }}">
                        <button class="btn btn-sm" type="submit">归档</button>
                    </form>
                @endif
                <form method="post" action="{{ route('pm.destroy', $project) }}"
                      onsubmit="return confirm('删除项目将同时删除其全部任务与工时记录，确认删除？')">@csrf @method('DELETE')
                    <button class="btn btn-sm btn-danger" type="submit">删除项目</button>
                </form>
            </div>
        </div>
    </div>

    {{-- 新建任务 --}}
    <div class="card" style="margin-top:18px">
        <div class="card-head"><h2 class="card-title">新建任务</h2></div>
        <div class="card-body">
            <form method="post" action="{{ route('pm.tasks.store', $project) }}" class="inline-form" style="flex-wrap:wrap;gap:8px">
                @csrf
                <input type="text" name="title" maxlength="160" required placeholder="任务标题" style="width:220px">
                <select name="assignee_id" style="width:110px">
                    <option value="">未分派</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                    @endforeach
                </select>
                <select name="priority" style="width:90px">
                    @foreach (\App\Models\PmProject::priorityLabels() as $k => $v)
                        <option value="{{ $k }}">{{ $v }}</option>
                    @endforeach
                </select>
                <input type="number" name="estimate_hours" step="0.5" min="0" placeholder="预估工时" style="width:110px">
                <input type="date" name="due_date" style="width:140px">
                <button class="btn btn-primary btn-sm" type="submit">＋ 添加任务</button>
            </form>
        </div>
    </div>

    {{-- 任务看板 --}}
    <div style="display:flex;gap:12px;margin-top:18px;align-items:flex-start;flex-wrap:wrap">
        @foreach ($columns as $statusKey => $col)
            <div style="flex:1;min-width:230px;background:var(--surface,#f7f8fa);border:1px solid var(--line);border-radius:10px;padding:10px">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
                    <span class="badge badge-{{ \App\Models\PmTask::statusTone($statusKey) }}">{{ $col['label'] }}</span>
                    <span class="muted mono">{{ $col['tasks']->count() }}</span>
                </div>

                @forelse ($col['tasks'] as $task)
                    <div style="background:#fff;border:1px solid var(--line);border-radius:8px;padding:10px;margin-bottom:8px">
                        <div class="strong" style="font-size:13px;line-height:1.5">{{ $task->title }}</div>
                        <div class="muted" style="font-size:12px;margin-top:6px;display:flex;gap:8px;flex-wrap:wrap">
                            <span class="badge badge-muted">{{ \App\Models\PmTask::priorityLabel($task->priority) }}</span>
                            <span>负责人：{{ $task->assignee?->name ?? '未分派' }}</span>
                            @if ($task->due_date)
                                <span>截止：{{ $task->due_date->format('m-d') }}</span>
                            @endif
                            <span>工时：{{ (float) $task->spent_hours }}/{{ $task->estimate_hours !== null ? (float) $task->estimate_hours : '—' }}h</span>
                        </div>

                        <div style="display:flex;gap:6px;margin-top:8px;flex-wrap:wrap;align-items:center">
                            {{-- 状态推进 --}}
                            <form method="post" action="{{ route('pm.tasks.move', $task) }}">
                                @csrf
                                <select name="status" onchange="this.form.submit()" style="width:96px;font-size:12px">
                                    @foreach (\App\Models\PmTask::statusLabels() as $k => $v)
                                        <option value="{{ $k }}" @selected($task->status === $k)>→ {{ $v }}</option>
                                    @endforeach
                                </select>
                            </form>

                            {{-- 改派 --}}
                            <form method="post" action="{{ route('pm.tasks.update', $task) }}">
                                @csrf
                                <select name="assignee_id" onchange="this.form.submit()" style="width:92px;font-size:12px">
                                    <option value="">改派…</option>
                                    @foreach ($users as $u)
                                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                                    @endforeach
                                </select>
                            </form>

                            <form method="post" action="{{ route('pm.tasks.destroy', $task) }}"
                                  onsubmit="return confirm('确认删除任务「{{ $task->title }}」？')">@csrf
                                <button class="btn btn-sm btn-danger" type="submit" style="font-size:12px">删除</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="muted" style="font-size:12px;text-align:center;padding:14px 0">暂无任务</div>
                @endforelse
            </div>
        @endforeach
    </div>

    {{-- 工时填报 --}}
    <div class="card" style="margin-top:18px">
        <div class="card-head"><h2 class="card-title">工时填报</h2></div>
        <div class="card-body">
            <form method="post" action="{{ route('pm.times.store') }}" class="inline-form" style="flex-wrap:wrap;gap:8px"
                  onsubmit="return document.getElementById('ts-task').value !== ''">
                @csrf
                <select name="task_id" id="ts-task" style="width:220px" required>
                    <option value="">选择任务</option>
                    @foreach ($project->tasks as $t)
                        <option value="{{ $t->id }}">{{ \Illuminate\Support\Str::limit($t->title, 24) }}（{{ (float) $t->spent_hours }}h）</option>
                    @endforeach
                </select>
                <input type="date" name="work_date" value="{{ now()->toDateString() }}" style="width:140px" required>
                <input type="number" name="hours" step="0.5" min="0.5" max="24" placeholder="工时" style="width:90px" required>
                <input type="text" name="content" maxlength="500" placeholder="工作内容" style="width:240px" required>
                <button class="btn btn-primary btn-sm" type="submit">填报</button>
            </form>
            @if ($project->tasks->isEmpty())
                <div class="hint" style="margin-top:8px">当前项目还没有任务，先在看板上方新建任务</div>
            @endif
        </div>
        @if ($timesheets->isNotEmpty())
            <div class="card-body tight">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>日期</th><th>任务</th><th>填报人</th><th class="num">工时(h)</th><th>内容</th><th>操作</th></tr></thead>
                        <tbody>
                        @foreach ($timesheets as $ts)
                            <tr>
                                <td class="nowrap mono">{{ $ts->work_date?->format('Y-m-d') }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($ts->task?->title ?? '—', 30) }}</td>
                                <td>{{ $ts->user?->name ?? '—' }}</td>
                                <td class="num strong">{{ (float) $ts->hours }}</td>
                                <td class="muted">{{ \Illuminate\Support\Str::limit($ts->content, 50) }}</td>
                                <td class="nowrap">
                                    <form method="post" action="{{ route('pm.times.destroy', $ts) }}"
                                          onsubmit="return confirm('确认删除该工时记录？任务累计工时会同步扣减')">@csrf
                                        <button class="btn btn-sm btn-danger" type="submit" style="font-size:12px">删除</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
@endsection
