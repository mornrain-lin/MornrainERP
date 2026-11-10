<?php

namespace Mornrain\ErpPremium\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ForumThread extends Model
{
    use HasFactory;

    protected $fillable = [
        'board_id', 'user_id', 'title', 'content',
        'is_pinned', 'is_featured', 'is_locked',
        'view_count', 'reply_count', 'last_posted_at',
    ];

    protected $casts = [
        'is_pinned' => 'boolean',
        'is_featured' => 'boolean',
        'is_locked' => 'boolean',
        'last_posted_at' => 'datetime',
    ];

    public function board(): BelongsTo
    {
        return $this->belongsTo(ForumBoard::class, 'board_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function posts(): HasMany
    {
        return $this->hasMany(ForumPost::class, 'thread_id')->orderBy('id');
    }

    public function bumpView(): void
    {
        $this->timestamps = false;
        $this->increment('view_count');
        $this->timestamps = true;
    }

    public function isPinned(): bool
    {
        return (bool) $this->is_pinned;
    }

    public function isFeatured(): bool
    {
        return (bool) $this->is_featured;
    }

    public function isLocked(): bool
    {
        return (bool) $this->is_locked;
    }
}
