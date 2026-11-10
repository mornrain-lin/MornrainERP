<?php

namespace Mornrain\ErpPremium\Services\Oa;

use Mornrain\ErpPremium\Models\OaAnnouncement;
use Mornrain\ErpPremium\Models\OaSchedule;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * OA 办公服务（公告 + 日程）
 *
 *  - 公告：草稿维护 → 发布（published_at 落库）→ 可撤回；置顶可随时切换
 *  - 日程：创建 / 修改 / 删除，参与人多对多；开始时间必填
 */
class OaService
{
    public function createAnnouncement(User $user, array $data): OaAnnouncement
    {
        return OaAnnouncement::create($data + [
            'status' => OaAnnouncement::STATUS_DRAFT,
            'is_pinned' => $data['is_pinned'] ?? false,
            'created_by' => $user->id,
        ]);
    }

    public function updateAnnouncement(OaAnnouncement $ann, array $data): OaAnnouncement
    {
        $ann->update($data);

        return $ann;
    }

    /** 发布：草稿 → 已发布 */
    public function publish(OaAnnouncement $ann): OaAnnouncement
    {
        if ($ann->status === OaAnnouncement::STATUS_PUBLISHED) {
            throw new RuntimeException('该公告已发布');
        }

        $ann->update([
            'status' => OaAnnouncement::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        return $ann;
    }

    /** 撤回：已发布 → 草稿 */
    public function unpublish(OaAnnouncement $ann): OaAnnouncement
    {
        if ($ann->status !== OaAnnouncement::STATUS_PUBLISHED) {
            throw new RuntimeException('仅已发布的公告可撤回');
        }

        $ann->update([
            'status' => OaAnnouncement::STATUS_DRAFT,
            'published_at' => null,
        ]);

        return $ann;
    }

    public function togglePin(OaAnnouncement $ann): OaAnnouncement
    {
        $ann->update(['is_pinned' => ! $ann->is_pinned]);

        return $ann;
    }

    public function createSchedule(User $user, array $data): OaSchedule
    {
        return DB::transaction(function () use ($user, $data) {
            $schedule = OaSchedule::create([
                'title' => $data['title'],
                'type' => $data['type'] ?? OaSchedule::TYPE_MEETING,
                'start_at' => $data['start_at'],
                'end_at' => $data['end_at'] ?? null,
                'location' => $data['location'] ?? null,
                'remark' => $data['remark'] ?? null,
                'creator_id' => $user->id,
            ]);

            $schedule->participants()->sync($data['participant_ids'] ?? []);

            return $schedule;
        });
    }

    public function updateSchedule(OaSchedule $schedule, array $data): OaSchedule
    {
        return DB::transaction(function () use ($schedule, $data) {
            $schedule->update([
                'title' => $data['title'],
                'type' => $data['type'] ?? $schedule->type,
                'start_at' => $data['start_at'],
                'end_at' => $data['end_at'] ?? null,
                'location' => $data['location'] ?? null,
                'remark' => $data['remark'] ?? null,
            ]);

            $schedule->participants()->sync($data['participant_ids'] ?? []);

            return $schedule;
        });
    }

    /** 我相关的近期日程（创建或参与），按开始时间正序 */
    public function upcomingFor(User $user, int $days = 14)
    {
        return OaSchedule::query()
            ->where(function ($q) use ($user) {
                $q->where('creator_id', $user->id)
                    ->orWhereHas('participants', fn ($p) => $p->where('users.id', $user->id));
            })
            ->where('start_at', '>=', now()->subDay())
            ->where('start_at', '<=', now()->addDays($days))
            ->orderBy('start_at')
            ->limit(10)
            ->get();
    }
}
