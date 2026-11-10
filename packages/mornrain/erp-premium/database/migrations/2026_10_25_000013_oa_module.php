<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * OA 办公（企业套件）
 *  - oa_announcements  公告（draft 草稿 / published 已发布，支持置顶；发布内容对全员广播）
 *  - oa_schedules      日程（meeting 会议 / visit 拜访 / deadline 截止 / other 其他）
 *  - oa_schedule_user  日程参与人（多对多）
 *
 * 管理动作走 OaService；公告发布后仪表盘全员可见（广播语义，不受权限门限制）。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('oa_announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title', 160)->comment('公告标题');
            $table->text('content')->comment('公告内容');
            $table->string('status', 20)->default('draft')->comment('draft/published');
            $table->boolean('is_pinned')->default(false)->comment('置顶');
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('oa_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('title', 160)->comment('日程标题');
            $table->string('type', 20)->default('meeting')->comment('meeting/visit/deadline/other');
            $table->dateTime('start_at')->comment('开始时间');
            $table->dateTime('end_at')->nullable()->comment('结束时间');
            $table->string('location', 120)->nullable()->comment('地点');
            $table->text('remark')->nullable();
            $table->foreignId('creator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('start_at');
        });

        Schema::create('oa_schedule_user', function (Blueprint $table) {
            $table->foreignId('schedule_id')->constrained('oa_schedules')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unique(['schedule_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('oa_schedule_user');
        Schema::dropIfExists('oa_schedules');
        Schema::dropIfExists('oa_announcements');
    }
};
