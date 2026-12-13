<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mes_work_orders', function (Blueprint $table) {
            $table->id();
            $table->string('work_no', 40)->unique();
            $table->unsignedBigInteger('product_id');       // 成品
            $table->integer('plan_qty')->default(0);
            $table->integer('produced_qty')->default(0);
            $table->string('status', 20)->default('draft'); // draft/pending/in_progress/completed/cancelled
            $table->string('priority', 20)->default('normal'); // normal/urgent
            $table->string('workshop', 80)->nullable();
            $table->date('start_at')->nullable();
            $table->date('due_at')->nullable();
            $table->text('remark')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->foreign('product_id')->references('id')->on('products')->onDelete('restrict');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('restrict');
            $table->index('status');
        });

        Schema::create('mes_operations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('work_order_id');
            $table->unsignedInteger('step_no')->default(1);
            $table->string('name', 120);
            $table->integer('planned_qty')->default(0);
            $table->integer('done_qty')->default(0);
            $table->string('worker', 60)->nullable();
            $table->string('status', 20)->default('pending'); // pending/doing/done
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->foreign('work_order_id')->references('id')->on('mes_work_orders')->onDelete('cascade');
            $table->index('work_order_id');
        });

        Schema::create('mes_material_issues', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('work_order_id');
            $table->unsignedBigInteger('product_id'); // 物料
            $table->string('type', 20);               // issue 领料 / return 退料
            $table->integer('quantity')->default(0);
            $table->unsignedBigInteger('operator_id');
            $table->text('remark')->nullable();
            $table->timestamps();

            $table->foreign('work_order_id')->references('id')->on('mes_work_orders')->onDelete('cascade');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('restrict');
            $table->foreign('operator_id')->references('id')->on('users')->onDelete('restrict');
            $table->index('work_order_id');
        });

        Schema::create('mes_qc_records', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('work_order_id');
            $table->integer('checked_qty')->default(0);
            $table->integer('pass_qty')->default(0);
            $table->integer('fail_qty')->default(0);
            $table->string('result', 20)->default('pass'); // pass / ng
            $table->string('inspector', 60)->nullable();
            $table->text('remark')->nullable();
            $table->timestamps();

            $table->foreign('work_order_id')->references('id')->on('mes_work_orders')->onDelete('cascade');
            $table->index('work_order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mes_qc_records');
        Schema::dropIfExists('mes_material_issues');
        Schema::dropIfExists('mes_operations');
        Schema::dropIfExists('mes_work_orders');
    }
};
