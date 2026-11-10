<?php

namespace Mornrain\ErpPremium\Http\Controllers;

use App\Models\Customer;
use Mornrain\ErpPremium\Models\PmProject;
use Mornrain\ErpPremium\Models\PmTask;
use Mornrain\ErpPremium\Models\PmTimesheet;
use App\Models\User;
use App\Services\Audit\AuditService;
use Mornrain\ErpPremium\Services\Pm\PmService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * PM 项目管理
 *
 * 项目（立项 / 状态 / 进度推导）+ 任务看板（状态推进 / 分派）+ 工时填报。
 * 状态动作全部走 PmService。
 */
class PmController extends Controller
{
    public function __construct(private PmService $service) {}

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'all');

        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';

        $projects = PmProject::with(['owner', 'customer'])
            ->withCount('tasks')
            ->when($q !== '', function ($b) use ($like) {
                $b->where(function ($w) use ($like) {
                    $w->where('name', 'like', $like)
                        ->orWhere('code', 'like', $like)
                        ->orWhere('remark', 'like', $like);
                });
            })
            ->when($status !== 'all', fn ($b) => $b->where('status', $status))
            ->orderByRaw("CASE status WHEN 'active' THEN 1 WHEN 'paused' THEN 2 WHEN 'completed' THEN 3 WHEN 'archived' THEN 4 ELSE 5 END")
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();

        return view('pm.index', compact('projects', 'q', 'status'));
    }

    public function create()
    {
        $customers = Customer::orderBy('name')->get(['id', 'name']);
        $users = User::orderBy('name')->get(['id', 'name']);

        return view('pm.form', [
            'project' => new PmProject(),
            'customers' => $customers,
            'users' => $users,
            'editing' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $project = $this->service->createProject($request->user(), $data);

        app(AuditService::class)->log('pm.project_created', "立项项目 {$project->code}（{$project->name}）", $project);

        return redirect()->route('pm.show', $project)
            ->with('ok', "项目 {$project->code} 已立项");
    }

    /** 项目详情 = 任务看板 + 新建任务 + 工时面板 */
    public function show(PmProject $project)
    {
        $project->load(['owner', 'customer', 'tasks.assignee']);
        $users = User::orderBy('name')->get(['id', 'name']);

        $columns = [];
        foreach (PmTask::statusLabels() as $key => $label) {
            $columns[$key] = [
                'label' => $label,
                'tasks' => $project->tasks->where('status', $key)->values(),
            ];
        }

        $timesheets = PmTimesheet::whereIn('task_id', $project->tasks->pluck('id'))
            ->with(['task', 'user'])
            ->latest('work_date')
            ->latest('id')
            ->limit(30)
            ->get();

        return view('pm.show', compact('project', 'columns', 'users', 'timesheets'));
    }

    public function edit(PmProject $project)
    {
        $customers = Customer::orderBy('name')->get(['id', 'name']);
        $users = User::orderBy('name')->get(['id', 'name']);

        return view('pm.form', [
            'project' => $project,
            'customers' => $customers,
            'users' => $users,
            'editing' => true,
        ]);
    }

    public function update(Request $request, PmProject $project): RedirectResponse
    {
        $data = $this->validated($request);
        $this->service->updateProject($project, $data);

        app(AuditService::class)->log('pm.project_updated', "修改项目 {$project->code}", $project);

        return redirect()->route('pm.show', $project)->with('ok', "项目 {$project->code} 已保存");
    }

    /** 项目状态推进 */
    public function moveStatus(Request $request, PmProject $project): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'string']]);

        try {
            $this->service->moveProjectStatus($project, $data['status']);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log(
            'pm.project_status',
            "项目 {$project->code} 状态变更为「" . PmProject::statusLabel($project->status) . "」",
            $project
        );

        return back()->with('ok', "项目 {$project->code} 已更新为「" . PmProject::statusLabel($project->status) . "」");
    }

    public function destroy(PmProject $project): RedirectResponse
    {
        $code = $project->code;
        $project->delete();

        app(AuditService::class)->log('pm.project_deleted', "删除项目 {$code}");

        return redirect()->route('pm.index')->with('ok', "项目 {$code} 已删除");
    }

    /** 新建任务（看板内） */
    public function taskStore(Request $request, PmProject $project): RedirectResponse
    {
        $data = $this->validatedTask($request);

        $task = $this->service->createTask($project, $data, $request->user()->id);

        app(AuditService::class)->log('pm.task_created', "项目 {$project->code} 新建任务「{$task->title}」", $task);

        return back()->with('ok', "任务「{$task->title}」已创建");
    }

    /** 任务状态推进（看板） */
    public function taskMove(Request $request, PmTask $task): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'string']]);

        try {
            $this->service->moveTask($task, $data['status']);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        return back()->with('ok', "任务「{$task->title}」已移动到「" . PmTask::statusLabel($task->status) . "」");
    }

    /** 任务分派 / 改期 */
    public function taskUpdate(Request $request, PmTask $task): RedirectResponse
    {
        $data = $this->validatedTask($request, true);
        $this->service->updateTask($task, $data);

        return back()->with('ok', "任务「{$task->title}」已更新");
    }

    public function taskDestroy(PmTask $task): RedirectResponse
    {
        $project = $task->project;
        $title = $task->title;
        $task->delete();

        if ($project) {
            $this->service->recalcProgress($project);
        }

        app(AuditService::class)->log('pm.task_deleted', "删除任务「{$title}」");

        return back()->with('ok', "任务「{$title}」已删除");
    }

    /** 工时填报 */
    public function timeStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'task_id' => ['required', 'exists:pm_tasks,id'],
            'work_date' => ['required', 'date'],
            'hours' => ['required', 'numeric', 'min:0.5', 'max:24'],
            'content' => ['required', 'string', 'max:500'],
        ]);

        $task = PmTask::findOrFail($data['task_id']);

        try {
            $this->service->logTime($task, $request->user(), (float) $data['hours'], $data['work_date'], $data['content']);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('pm.time_logged', "任务「{$task->title}」填报 {$data['hours']} 小时", $task);

        return back()->with('ok', "已填报 {$data['hours']} 小时");
    }

    public function timeDestroy(PmTimesheet $timesheet): RedirectResponse
    {
        $this->service->deleteTimesheet($timesheet);

        return back()->with('ok', '工时记录已删除');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'owner_id' => ['nullable', 'exists:users,id'],
            'priority' => ['required', 'in:low,normal,high'],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'budget' => ['nullable', 'numeric', 'min:0'],
            'remark' => ['nullable', 'string', 'max:500'],
        ]);
    }

    private function validatedTask(Request $request, bool $partial = false): array
    {
        return $request->validate([
            'title' => [$partial ? 'sometimes' : 'required', 'string', 'max:160'],
            'assignee_id' => ['nullable', 'exists:users,id'],
            'priority' => [$partial ? 'sometimes' : 'required', 'in:low,normal,high'],
            'estimate_hours' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'due_date' => ['nullable', 'date'],
            'remark' => ['nullable', 'string', 'max:500'],
        ]);
    }
}
