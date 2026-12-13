<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 招聘职位：企业发布的在招岗位，维护编制与状态
        Schema::create('hr_recruit_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('job_title', 120);                  // 职位名称
            $table->string('department', 60)->nullable();      // 所属部门
            $table->string('position', 60)->nullable();        // 岗位层级
            $table->integer('headcount')->default(1);          // 招聘人数
            $table->string('salary_range', 60)->nullable();    // 薪资区间（如 8k-12k）
            $table->string('location', 100)->nullable();       // 工作地点
            $table->text('description')->nullable();           // 职位描述 / 任职要求
            $table->string('status', 20)->default('open');     // open 招聘中 / closed 已关闭
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('created_by')->references('id')->on('users')->onDelete('restrict');
            $table->index('status');
        });

        // 招聘候选人：投递 / 登记简历，状态流转至 hired 时联动创建员工档案（hr_employees）
        Schema::create('hr_recruit_candidates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('job_id');              // 应聘职位
            $table->string('name', 60);
            $table->string('phone', 30);
            $table->string('email', 120)->nullable();
            $table->string('gender', 10)->default('male');     // male / female
            $table->string('source', 20)->default('internal'); // internal 内推 / referral 内部推荐 / website 招聘网站 / other 其他
            $table->text('resume_text')->nullable();           // 简历摘要（文本）
            $table->decimal('salary_expect', 12, 2)->default(0); // 期望薪资（CNY）
            $table->string('status', 20)->default('new');      // new 新登记 / interviewing 面试中 / offered 已发Offer / hired 已入职 / rejected 已淘汰
            $table->unsignedBigInteger('employee_id')->nullable(); // 入职后联动员工档案
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('job_id')->references('id')->on('hr_recruit_jobs')->onDelete('restrict');
            $table->foreign('employee_id')->references('id')->on('hr_employees')->onDelete('set null');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('restrict');
            $table->index('status');
            $table->index('job_id');
        });

        // 面试记录：候选人可多轮面试，记录轮次 / 面试官 / 结果反馈
        Schema::create('hr_recruit_interviews', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('candidate_id');
            $table->integer('round')->default(1);              // 面试轮次
            $table->string('interviewer', 60)->nullable();     // 面试官
            $table->timestamp('scheduled_at')->nullable();     // 面试时间
            $table->string('mode', 20)->default('onsite');     // onsite 现场 / video 视频 / phone 电话
            $table->string('result', 20)->default('pending');  // pending 待定 / pass 通过 / fail 未通过
            $table->text('feedback')->nullable();              // 面试反馈
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('candidate_id')->references('id')->on('hr_recruit_candidates')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('restrict');
            $table->index('candidate_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_recruit_interviews');
        Schema::dropIfExists('hr_recruit_candidates');
        Schema::dropIfExists('hr_recruit_jobs');
    }
};
