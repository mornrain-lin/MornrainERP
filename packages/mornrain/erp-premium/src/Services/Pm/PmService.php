<?php

namespace Mornrain\ErpPremium\Services\Pm;

use Mornrain\ErpPremium\Models\PmProject;
use Mornrain\ErpPremium\Models\PmTask;
use Mornrain\ErpPremium\Models\PmTimesheet;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * PM 项目管理服务
 *
 *  - 项目：立项 → 进行 / 暂停 / 完成 / 归档；进度由任务完成度自动推导
 *  - 任务：新建 → 分派 → 状态推进（todo/doing/done/blocked）
 *  - 工时：按任务填报，累加 task.spent_hours（唯一入口，禁止直接改字段）
 */
class PmService
{
    public function createProject(User $user, array $data): PmProject
    {
        return PmProject::create($data + [
            'code' => PmProject::nextCode(),
            'status' => PmProject::STATUS_ACTIVE,
            'progress' => 0,
            'created_by' => $user->id,
        ]);
    }

    public function updateProject(PmProject $project, array $data): PmProject
    {
        $project->update($data);

        return $project;
    }

    /** 项目状态推进（完成 / 暂停 / 归档 / 恢复） */
    public function moveProjectStatus(PmProject $project, string $status): PmProject
    {
        if (! array_key_exists($status, PmProject::statusLabels())) {
            throw new RuntimeException('未知项目状态');
        }
        if ($status === $project->status) {
            return $project;
        }

        // 完成时把进度拉满，恢复进行时重新推导
        if ($status === PmProject::STATUS_COMPLETED) {
            $project->update(['status' => $status, 'progress' => 100]);
        } else {
            $project->update(['status' => $status]);
            $this->recalcProgress($project);
        }

        return $project;
    }

    public function createTask(PmProject $project, array $data, ?int $userId = null): PmTask
    {
        $task = $project->tasks()->create($data + [
            'status' => PmTask::STATUS_TODO,
            'spent_hours' => 0,
            'created_by' => $userId,
        ]);

        $this->recalcProgress($project);

        return $task;
    }

    public function updateTask(PmTask $task, array $data): PmTask
    {
        $task->update($data);

        return $task;
    }

    /** 任务状态推进（看板列间移动） */
    public function moveTask(PmTask $task, string $status): PmTask
    {
        if (! array_key_exists($status, PmTask::statusLabels())) {
            throw new RuntimeException('未知任务状态');
        }

        $task->update(['status' => $status]);
        $this->recalcProgress($task->project);

        return $task;
    }

    /** 填报工时：写流水并累加任务累计工时（同事务） */
    public function logTime(PmTask $task, User $user, float $hours, string $workDate, string $content): PmTimesheet
    {
        if ($hours <= 0) {
            throw new RuntimeException('工时必须大于 0');
        }

        return DB::transaction(function () use ($task, $user, $hours, $workDate, $content) {
            $sheet = PmTimesheet::create([
                'task_id' => $task->id,
                'user_id' => $user->id,
                'work_date' => $workDate,
                'hours' => $hours,
                'content' => $content,
            ]);

            $task->increment('spent_hours', $hours);

            return $sheet;
        });
    }

    public function deleteTimesheet(PmTimesheet $sheet): void
    {
        DB::transaction(function () use ($sheet) {
            $task = $sheet->task;
            $sheet->delete();
            if ($task) {
                $task->decrement('spent_hours', (float) $sheet->hours);
                // 防止浮点累计出现负值
                if ((float) $task->fresh()->spent_hours < 0) {
                    $task->update(['spent_hours' => 0]);
                }
            }
        });
    }

    /** 进度推导：已完成任务数 / 总任务数 */
    public function recalcProgress(PmProject $project): PmProject
    {
        $total = $project->tasks()->count();
        $done = $project->tasks()->where('status', PmTask::STATUS_DONE)->count();
        $progress = $total > 0 ? (int) round($done / $total * 100) : 0;

        if ($project->status !== PmProject::STATUS_COMPLETED) {
            $project->update(['progress' => $progress]);
        }

        return $project;
    }
}
