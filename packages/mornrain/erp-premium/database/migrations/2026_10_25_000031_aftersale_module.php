<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 云售后工单
 *  - after_sale_tickets 售后工单：登记客户问题 → 指派处理 → 进度更新 → 解决/关闭
 *  - after_sale_logs    工单处理记录（时间线：创建/指派/进度/解决/关闭/重开）
 *  - 支持关联销售订单（order_id）与客户（customer_id），均允许空（线下登记场景）
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('after_sale_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_no', 32)->unique()->comment('工单号 ASyyMMdd-XXXX');
            $table->foreignId('order_id')->nullable()->constrained('sale_orders')->nullOnDelete();
            $table->string('order_no', 64)->nullable()->comment('订单号快照');
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('customer_name', 80)->nullable()->comment('客户名快照');
            $table->string('contact', 64)->nullable()->comment('联系方式');
            $table->string('type', 20)->default('consult')->comment('return/exchange/repair/refund/complaint/consult');
            $table->string('priority', 10)->default('medium')->comment('low/medium/high/urgent');
            $table->string('subject', 120);
            $table->text('description')->comment('问题描述');
            $table->string('status', 20)->default('pending')->comment('pending/processing/waiting/resolved/closed');
            $table->foreignId('handler_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('resolution')->nullable()->comment('处理结果说明');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('status');
            $table->index('type');
            $table->index('priority');
            $table->index('handler_id');
            $table->index('order_id');
        });

        Schema::create('after_sale_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('after_sale_tickets')->cascadeOnDelete();
            $table->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 20)->default('note')->comment('create/assign/progress/resolve/close/reopen/note');
            $table->text('content');
            $table->timestamps();

            $table->index('ticket_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('after_sale_logs');
        Schema::dropIfExists('after_sale_tickets');
    }
};
