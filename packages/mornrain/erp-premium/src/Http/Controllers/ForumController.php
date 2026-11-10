<?php

namespace Mornrain\ErpPremium\Http\Controllers;

use Mornrain\ErpPremium\Models\ForumBoard;
use Mornrain\ErpPremium\Models\ForumThread;
use Mornrain\ErpPremium\Services\Forum\ForumService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * 论坛（forum.view）
 *
 * 版块列表 / 帖子列表 / 发帖 / 详情回帖 / 置顶·加精·锁定管理。
 */
class ForumController extends Controller
{
    public function __construct(private ForumService $service) {}

    // ---------------- 版块列表 ----------------
    public function index()
    {
        $boards = ForumBoard::query()
            ->withCount('threads')
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        $totalThreads = ForumThread::count();
        $totalPosts = ForumThread::sum('reply_count');
        $latestThreads = ForumThread::with(['board', 'author'])
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        return view('forum.index', compact('boards', 'totalThreads', 'totalPosts', 'latestThreads'));
    }

    // ---------------- 版块帖子列表 ----------------
    public function board(ForumBoard $board)
    {
        $threads = ForumThread::with(['author'])
            ->where('board_id', $board->id)
            ->orderByDesc('is_pinned')
            ->orderByDesc('is_featured')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('forum.board', compact('board', 'threads'));
    }

    // ---------------- 发帖 ----------------
    public function create()
    {
        $boards = ForumBoard::query()->where('is_active', true)->orderBy('sort')->orderBy('id')->get();

        return view('forum.create', compact('boards'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'board_id' => ['required', 'exists:forum_boards,id'],
            'title' => ['required', 'string', 'max:120'],
            'content' => ['required', 'string', 'max:5000'],
        ]);

        $board = ForumBoard::findOrFail((int) $data['board_id']);
        $thread = $this->service->createThread($request->user(), $board, $data);

        return redirect()->route('forum.show', $thread)->with('success', '帖子发布成功');
    }

    // ---------------- 详情与回帖 ----------------
    public function show(ForumThread $thread)
    {
        $thread->bumpView();

        $posts = $thread->posts()->with('author')->paginate(20);

        return view('forum.show', compact('thread', 'posts'));
    }

    public function reply(Request $request, ForumThread $thread): RedirectResponse
    {
        $data = $request->validate([
            'content' => ['required', 'string', 'max:5000'],
        ]);

        try {
            $this->service->replyPost($request->user(), $thread, $data['content']);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', '回复成功');
    }

    // ---------------- 管理动作 ----------------
    public function togglePin(Request $request, ForumThread $thread): RedirectResponse
    {
        $this->service->togglePinned($request->user(), $thread, ! $thread->isPinned());

        return back()->with('success', $thread->isPinned() ? '已置顶' : '已取消置顶');
    }

    public function toggleFeature(Request $request, ForumThread $thread): RedirectResponse
    {
        $this->service->toggleFeatured($request->user(), $thread, ! $thread->isFeatured());

        return back()->with('success', $thread->isFeatured() ? '已加精' : '已取消加精');
    }

    public function toggleLock(Request $request, ForumThread $thread): RedirectResponse
    {
        $this->service->toggleLocked($request->user(), $thread, ! $thread->isLocked());

        return back()->with('success', $thread->isLocked() ? '已锁定' : '已解锁');
    }
}
