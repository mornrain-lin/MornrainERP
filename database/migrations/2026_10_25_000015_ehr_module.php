<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hr_employees', function (Blueprint $table) {
            $table->id();
            $table->string('employee_no', 30)->unique();
            $table->string('name', 60);
            $table->string('department', 60)->nullable();
            $table->string('position', 60)->nullable();
            $table->string('gender', 10)->default('male');
            $table->string('phone', 30)->nullable();
            $table->string('email', 120)->nullable();
            $table->date('hire_date')->nullable();
            $table->date('leave_date')->nullable();
            $table->string('status', 20)->default('active'); // active / left
            $table->decimal('salary', 12, 2)->default(0);     // 月薪（CNY）
            $table->string('bank_account', 60)->nullable();
            $table->text('remark')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->timestamps();

            $table->foreign('created_by')->references('id')->on('users')->onDelete('restrict');
            $table->index('status');
        });

        Schema::create('hr_attendances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id');
            $table->date('date');
            $table->string('type', 20)->default('present'); // present/late/absent/leave/half
            $table->time('check_in')->nullable();
            $table->time('check_out')->nullable();
            $table->text('remark')->nullable();
            $table->timestamps();

            $table->foreign('employee_id')->references('id')->on('hr_employees')->onDelete('cascade');
            $table->unique(['employee_id', 'date']);
            $table->index('date');
        });

        Schema::create('hr_leaves', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id');
            $table->string('type', 20)->default('personal'); // annual/sick/personal/other
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('days', 5, 1)->default(0);
            $table->text('reason')->nullable();
            $table->string('status', 20)->default('pending'); // pending/approved/rejected/cancelled
            $table->unsignedBigInteger('workflow_instance_id')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->foreign('employee_id')->references('id')->on('hr_employees')->onDelete('cascade');
            $table->index('status');
        });

        Schema::create('hr_salaries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id');
            $table->string('period', 10); // YYYY-MM
            $table->decimal('base_salary', 12, 2)->default(0);
            $table->decimal('bonus', 12, 2)->default(0);
            $table->decimal('deductions', 12, 2)->default(0);
            $table->decimal('net_pay', 12, 2)->default(0);
            $table->string('status', 20)->default('draft'); // draft / paid
            $table->timestamp('paid_at')->nullable();
            $table->text('remark')->nullable();
            $table->timestamps();

            $table->foreign('employee_id')->references('id')->on('hr_employees')->onDelete('cascade');
            $table->unique(['employee_id', 'period']);
            $table->index('period');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_salaries');
        Schema::dropIfExists('hr_leaves');
        Schema::dropIfExists('hr_attendances');
        Schema::dropIfExists('hr_employees');
    }
};
