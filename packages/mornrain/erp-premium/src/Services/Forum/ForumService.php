<?php

namespace Mornrain\ErpPremium\Services\Forum;

use Mornrain\ErpPremium\Models\ForumBoard;
use Mornrain\ErpPremium\Models\ForumPost;
use Mornrain\ErpPremium\Models\ForumThread;
use App\Models\User;
use App\Services\Audit\AuditService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * 论坛服务
 *
 *  - 发帖 / 回帖（回帖计数与最后回复时间联动）
 *  - 置顶 / 加精 / 锁定 / 解锁（管理动作）
 *  - 锁定后禁止回帖
 */
class ForumService
{
    public function __construct(private AuditService $audit) {}

    public function createThread(User $user, ForumBoard $board, array $data): ForumThread
    {
        return DB::transaction(function () use ($user, $board, $data) {
            $thread = ForumThread::create([
                'board_id' => $board->id,
                'user_id' => $user->id,
                'title' => $data['title'],
                'content' => $data['content'],
                'last_posted_at' => now(),
            ]);
            $this->audit->log('forum.thread.created', "在「{$board->name}」发布帖子「{$thread->title}」", $thread, $user->id);

            return $thread;
        });
    }

    public function replyPost(User $user, ForumThread $thread, string $content): ForumPost
    {
        if ($thread->isLocked()) {
            throw new RuntimeException('帖子已锁定，禁止回复');
        }

        return DB::transaction(function () use ($user, $thread, $content) {
            $post = ForumPost::create([
                'thread_id' => $thread->id,
                'user_id' => $user->id,
                'content' => $content,
            ]);
            $thread->update([
                'reply_count' => $thread->reply_count + 1,
                'last_posted_at' => now(),
            ]);
            $this->audit->log('forum.thread.replied', "回复帖子「{$thread->title}」", $thread, $user->id);

            return $post;
        });
    }

    public function togglePinned(User $user, ForumThread $thread, bool $pinned): ForumThread
    {
        return DB::transaction(function () use ($user, $thread, $pinned) {
            $thread->update(['is_pinned' => $pinned]);
            $this->audit->log('forum.thread.pinned', ($pinned ? '置顶' : '取消置顶')."帖子「{$thread->title}」", $thread, $user->id);

            return $thread;
        });
    }

    public function toggleFeatured(User $user, ForumThread $thread, bool $featured): ForumThread
    {
        return DB::transaction(function () use ($user, $thread, $featured) {
            $thread->update(['is_featured' => $featured]);
            $this->audit->log('forum.thread.featured', ($featured ? '加精' : '取消加精')."帖子「{$thread->title}」", $thread, $user->id);

            return $thread;
        });
    }

    public function toggleLocked(User $user, ForumThread $thread, bool $locked): ForumThread
    {
        return DB::transaction(function () use ($user, $thread, $locked) {
            $thread->update(['is_locked' => $locked]);
            $this->audit->log('forum.thread.locked', ($locked ? '锁定' : '解锁')."帖子「{$thread->title}」", $thread, $user->id);

            return $thread;
        });
    }
}
