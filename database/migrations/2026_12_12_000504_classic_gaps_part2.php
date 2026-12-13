<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 大厂 ERP 缺口补齐（第二批）：
 *  - payment_schedules：应付/应收排期（付款计划）
 *  - batch_lots：批次台账 + 出库批次登记（批次追溯）
 *  - mes_work_orders 加 planned_start（排产计划日，轻 APS）
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('schedule_no', 40)->unique()->comment('PS+yyyyMMdd+seq');
            $table->string('counterparty_type', 10)->comment('supplier 付款 / customer 收款');
            $table->foreignId('counterparty_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('reference_no', 40)->nullable()->comment('关联单号：采购单/销售单');
            $table->string('direction', 10)->comment('pay 付款 / collect 收款');
            $table->decimal('amount', 14, 2);
            $table->date('due_date');
            $table->string('status', 20)->default('planned')->comment('planned/paid/overdue/cancelled');
            $table->timestamp('settled_at')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('remark')->nullable();
            $table->timestamps();

            $table->index(['direction', 'status', 'due_date']);
        });

        Schema::create('batch_lots', function (Blueprint $table) {
            $table->id();
            $table->string('batch_no', 40)->comment('批次号（同商品可多批）');
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->foreignId('purchase_order_id')->nullable()->constrained('purchase_orders')->nullOnDelete();
            $table->integer('received_qty')->default(0)->comment('入库数量');
            $table->integer('remaining_qty')->default(0)->comment('结存量（出库扣减）');
            $table->date('production_date')->nullable()->comment('生产/到货日期');
            $table->date('expiry_date')->nullable()->comment('效期（FEFO 依据）');
            $table->string('status', 20)->default('active')->comment('active/depleted/expired');
            $table->text('remark')->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'batch_no']);
            $table->index('expiry_date');
        });

        Schema::create('batch_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('batch_lots')->cascadeOnDelete();
            $table->string('movement_type', 10)->comment('in 入库 / out 出库');
            $table->integer('quantity');
            $table->foreignId('order_id')->nullable()->constrained('sale_orders')->nullOnDelete();
            $table->foreignId('reference_id')->nullable()->comment('关联单号（销售单等）');
            $table->string('reference_type', 40)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('occurred_at')->nullable();
            $table->text('remark')->nullable();
            $table->timestamps();

            $table->index(['batch_id', 'movement_type']);
        });

        Schema::table('mes_work_orders', function (Blueprint $table) {
            $table->date('planned_start')->nullable()->after('due_at')->comment('排产计划开始日（轻 APS）');
            $table->index('planned_start');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batch_movements');
        Schema::dropIfExists('batch_lots');
        Schema::dropIfExists('payment_schedules');
        Schema::table('mes_work_orders', function (Blueprint $table) {
            $table->dropIndex('mes_work_order_planned_start_index');
            $table->dropColumn('planned_start');
        });
    }
};
