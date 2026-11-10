<?php

namespace Mornrain\ErpPremium\Http\Controllers;

use Mornrain\ErpPremium\Models\OaAnnouncement;
use Mornrain\ErpPremium\Models\OaSchedule;
use App\Models\User;
use App\Services\Audit\AuditService;
use Mornrain\ErpPremium\Services\Oa\OaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * OA 办公（oa.view）
 *
 * OA 首页：公告广播 + 我的近期日程；公告与日程的管理动作走 OaService。
 */
class OaController extends Controller
{
    public function __construct(private OaService $service) {}

    /** OA 首页：最新公告（置顶优先）+ 我的近期日程 + 我的草稿 */
    public function index(Request $request)
    {
        $announcements = OaAnnouncement::query()
            ->where('status', OaAnnouncement::STATUS_PUBLISHED)
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->limit(6)
            ->get();

        $schedules = $this->service->upcomingFor($request->user());

        $myDrafts = OaAnnouncement::where('status', OaAnnouncement::STATUS_DRAFT)
            ->where('created_by', $request->user()->id)
            ->latest()
            ->limit(5)
            ->get();

        return view('oa.index', compact('announcements', 'schedules', 'myDrafts'));
    }

    /** 公告管理（含草稿，可按状态筛选） */
    public function announcements(Request $request)
    {
        $status = (string) $request->query('status', 'all');

        $list = OaAnnouncement::with('creator')
            ->when($status !== 'all', fn ($b) => $b->where('status', $status))
            ->orderByDesc('is_pinned')
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('oa.announcements', compact('list', 'status'));
    }

    public function announcementCreate()
    {
        return view('oa.announcement-form', ['ann' => new OaAnnouncement(), 'editing' => false]);
    }

    public function announcementStore(Request $request): RedirectResponse
    {
        $data = $this->validatedAnnouncement($request);

        $ann = $this->service->createAnnouncement($request->user(), $data);

        app(AuditService::class)->log('oa.announcement_created', "新建公告「{$ann->title}」", $ann);

        return redirect()->route('oa.announcements')->with('ok', "公告「{$ann->title}」已保存为草稿");
    }

    public function announcementShow(OaAnnouncement $announcement)
    {
        return view('oa.announcement-show', ['ann' => $announcement->load('creator')]);
    }

    public function announcementEdit(OaAnnouncement $announcement)
    {
        return view('oa.announcement-form', ['ann' => $announcement, 'editing' => true]);
    }

    public function announcementUpdate(Request $request, OaAnnouncement $announcement): RedirectResponse
    {
        $data = $this->validatedAnnouncement($request);
        $this->service->updateAnnouncement($announcement, $data);

        app(AuditService::class)->log('oa.announcement_updated', "修改公告「{$announcement->title}」", $announcement);

        return redirect()->route('oa.announcements')->with('ok', "公告「{$announcement->title}」已保存");
    }

    /** 发布 */
    public function announcementPublish(OaAnnouncement $announcement): RedirectResponse
    {
        try {
            $this->service->publish($announcement);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('oa.announcement_published', "发布公告「{$announcement->title}」", $announcement);

        return back()->with('ok', "公告「{$announcement->title}」已发布，全员可见");
    }

    /** 撤回 */
    public function announcementUnpublish(OaAnnouncement $announcement): RedirectResponse
    {
        try {
            $this->service->unpublish($announcement);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('oa.announcement_unpublished', "撤回公告「{$announcement->title}」", $announcement);

        return back()->with('ok', "公告「{$announcement->title}」已撤回为草稿");
    }

    /** 置顶切换 */
    public function announcementPin(OaAnnouncement $announcement): RedirectResponse
    {
        $this->service->togglePin($announcement);

        return back()->with('ok', $announcement->is_pinned ? '已置顶' : '已取消置顶');
    }

    public function announcementDestroy(OaAnnouncement $announcement): RedirectResponse
    {
        $title = $announcement->title;
        $announcement->delete();

        app(AuditService::class)->log('oa.announcement_deleted', "删除公告「{$title}」");

        return redirect()->route('oa.announcements')->with('ok', "公告「{$title}」已删除");
    }

    /** 日程列表：我参与的 / 全部，近期 / 已过 */
    public function schedules(Request $request)
    {
        $scope = (string) $request->query('scope', 'mine');
        $range = (string) $request->query('range', 'upcoming');

        $list = OaSchedule::with(['creator', 'participants'])
            ->when($scope === 'mine', function ($q) use ($request) {
                $q->where(function ($w) use ($request) {
                    $w->where('creator_id', $request->user()->id)
                        ->orWhereHas('participants', fn ($p) => $p->where('users.id', $request->user()->id));
                });
            })
            ->when($range === 'upcoming', fn ($q) => $q->where('start_at', '>=', now()->subDay()))
            ->when($range === 'past', fn ($q) => $q->where('start_at', '<', now()->subDay()))
            ->orderBy('start_at', $range === 'past' ? 'desc' : 'asc')
            ->paginate(15)
            ->withQueryString();

        $users = User::orderBy('name')->get(['id', 'name']);

        return view('oa.schedules', compact('list', 'scope', 'range', 'users'));
    }

    public function scheduleCreate()
    {
        $users = User::orderBy('name')->get(['id', 'name']);

        return view('oa.schedule-form', ['schedule' => new OaSchedule(), 'users' => $users, 'editing' => false]);
    }

    public function scheduleStore(Request $request): RedirectResponse
    {
        $data = $this->validatedSchedule($request);

        $schedule = $this->service->createSchedule($request->user(), $data);

        app(AuditService::class)->log('oa.schedule_created', "新建日程「{$schedule->title}」", $schedule);

        return redirect()->route('oa.schedules')->with('ok', "日程「{$schedule->title}」已创建");
    }

    public function scheduleEdit(OaSchedule $schedule)
    {
        $schedule->load('participants');
        $users = User::orderBy('name')->get(['id', 'name']);

        return view('oa.schedule-form', [
            'schedule' => $schedule,
            'users' => $users,
            'editing' => true,
        ]);
    }

    public function scheduleUpdate(Request $request, OaSchedule $schedule): RedirectResponse
    {
        $data = $this->validatedSchedule($request);
        $this->service->updateSchedule($schedule, $data);

        app(AuditService::class)->log('oa.schedule_updated', "修改日程「{$schedule->title}」", $schedule);

        return redirect()->route('oa.schedules')->with('ok', "日程「{$schedule->title}」已保存");
    }

    public function scheduleDestroy(OaSchedule $schedule): RedirectResponse
    {
        $title = $schedule->title;
        $schedule->delete();

        app(AuditService::class)->log('oa.schedule_deleted', "删除日程「{$title}」");

        return redirect()->route('oa.schedules')->with('ok', "日程「{$title}」已删除");
    }

    private function validatedAnnouncement(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'content' => ['required', 'string', 'max:5000'],
            'is_pinned' => ['nullable', 'boolean'],
        ]);
    }

    private function validatedSchedule(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'type' => ['required', 'in:' . implode(',', array_keys(OaSchedule::typeLabels()))],
            'start_at' => ['required', 'date'],
            'end_at' => ['nullable', 'date', 'after_or_equal:start_at'],
            'location' => ['nullable', 'string', 'max:120'],
            'remark' => ['nullable', 'string', 'max:1000'],
            'participant_ids' => ['nullable', 'array'],
            'participant_ids.*' => ['exists:users,id'],
        ]);
    }
}
