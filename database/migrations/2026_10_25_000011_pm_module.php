<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PM 项目管理（企业套件，人民币域）
 *  - pm_projects    项目（active 进行中 / paused 已暂停 / completed 已完成 / archived 已归档）
 *  - pm_tasks       任务（todo 待处理 / doing 进行中 / done 已完成 / blocked 已阻塞）
 *  - pm_timesheets  工时填报（按任务累计，回写 task.spent_hours）
 *
 * 项目进度由任务完成度自动推导（done / 总数），不手工维护。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pm_projects', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique()->comment('项目编号 PJ-');
            $table->string('name', 120)->comment('项目名称');
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete()->comment('关联客户（可选）');
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete()->comment('负责人');
            $table->string('status', 20)->default('active')->comment('active/paused/completed/archived');
            $table->string('priority', 10)->default('normal')->comment('low/normal/high');
            $table->date('start_date')->nullable();
            $table->date('due_date')->nullable();
            $table->decimal('budget', 14, 2)->default(0)->comment('项目预算(CNY)');
            $table->integer('progress')->default(0)->comment('进度%（由任务推导）');
            $table->text('remark')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('pm_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('pm_projects')->cascadeOnDelete();
            $table->string('title', 160)->comment('任务标题');
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete()->comment('执行人');
            $table->string('status', 20)->default('todo')->comment('todo/doing/done/blocked');
            $table->string('priority', 10)->default('normal')->comment('low/normal/high');
            $table->decimal('estimate_hours', 8, 1)->nullable()->comment('预估工时');
            $table->decimal('spent_hours', 8, 1)->default(0)->comment('累计工时（工时填报累加）');
            $table->date('due_date')->nullable();
            $table->text('remark')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['project_id', 'status']);
        });

        Schema::create('pm_timesheets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('pm_tasks')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete()->comment('填报人');
            $table->date('work_date')->comment('工作日期');
            $table->decimal('hours', 8, 1)->comment('工时数');
            $table->text('content')->comment('工作内容');
            $table->timestamps();

            $table->index('task_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pm_timesheets');
        Schema::dropIfExists('pm_tasks');
        Schema::dropIfExists('pm_projects');
    }
};
