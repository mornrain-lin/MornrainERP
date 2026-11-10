<?php

namespace Mornrain\ErpPremium\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ForumBoard extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'description', 'icon', 'sort', 'is_active', 'created_by'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function threads(): HasMany
    {
        return $this->hasMany(ForumThread::class, 'board_id');
    }

    public function activeThreads(): HasMany
    {
        return $this->hasMany(ForumThread::class, 'board_id')
            ->where('is_locked', false);
    }

    public static function defaultBoards(): array
    {
        return [
            ['name' => '产品交流', 'slug' => 'product', 'description' => '产品使用心得、功能建议与需求讨论', 'icon' => '🧩'],
            ['name' => '问题求助', 'slug' => 'help', 'description' => '使用中遇到的问题，发起求助帖', 'icon' => '🆘'],
            ['name' => '公告通知', 'slug' => 'announce', 'description' => '系统公告与更新通知', 'icon' => '📢'],
        ];
    }
}
