<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 大厂 ERP 缺口补齐（第一批）：
 *  - qc_inspections / qc_inspection_items：独立质检（IQC 来料检 / OQC 出货检）
 *  - supplier_rfqs / supplier_rfq_items：询价比价定标
 *  - customer_price_items：客户价格清单（阶梯价）
 *  - customers.credit_limit：信用额度
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->decimal('credit_limit', 14, 2)->default(0)->after('level')->comment('信用额度 0=不限');
        });

        Schema::create('qc_inspections', function (Blueprint $table) {
            $table->id();
            $table->string('inspection_no', 40)->unique()->comment('QC+yyyyMMdd+seq');
            $table->string('type', 10)->comment('iqc 来料检 / oqc 出货检');
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->foreignId('purchase_order_id')->nullable()->constrained('purchase_orders')->nullOnDelete();
            $table->foreignId('sale_order_id')->nullable()->constrained('sale_orders')->nullOnDelete();
            $table->integer('sample_qty')->default(0)->comment('抽检数量');
            $table->integer('pass_qty')->default(0);
            $table->integer('fail_qty')->default(0);
            $table->string('result', 20)->default('pending')->comment('pending/pass/fail/conditional');
            $table->string('disposition', 20)->default('hold')->comment('处置：release 放行 / return 退货 / conditional 让步接收');
            $table->string('inspector', 60)->nullable();
            $table->timestamp('inspected_at')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('remark')->nullable();
            $table->timestamps();

            $table->index(['type', 'result']);
        });

        Schema::create('qc_inspection_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inspection_id')->constrained('qc_inspections')->cascadeOnDelete();
            $table->string('item_name', 120)->comment('检验项：外观/尺寸/功能…');
            $table->string('standard', 120)->nullable()->comment('判定标准');
            $table->string('result', 20)->default('pending')->comment('pending/pass/fail');
            $table->text('remark')->nullable();
            $table->timestamps();
        });

        Schema::create('supplier_rfqs', function (Blueprint $table) {
            $table->id();
            $table->string('rfq_no', 40)->unique()->comment('RFQ+yyyyMMdd+seq');
            $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnDelete();
            $table->string('title', 120);
            $table->decimal('expected_total', 14, 2)->default(0)->comment('比价基准：期望总价');
            $table->string('status', 20)->default('open')->comment('open/compared/awarded/cancelled');
            $table->foreignId('awarded_rfq_id')->nullable()->constrained('supplier_rfqs')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('remark')->nullable();
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('supplier_rfq_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rfq_id')->constrained('supplier_rfqs')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->decimal('qty', 14, 2)->default(0);
            $table->decimal('quoted_price', 14, 2)->default(0)->comment('报价单价');
            $table->string('delivery_days', 10)->nullable()->comment('承诺交期（天）');
            $table->text('remark')->nullable();
            $table->timestamps();
        });

        Schema::create('customer_price_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->decimal('min_qty', 14, 2)->default(0)->comment('阶梯起订量');
            $table->decimal('price', 14, 2)->default(0)->comment('该阶梯单价');
            $table->timestamp('valid_from')->nullable();
            $table->timestamp('valid_to')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['customer_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_price_items');
        Schema::dropIfExists('supplier_rfq_items');
        Schema::dropIfExists('supplier_rfqs');
        Schema::dropIfExists('qc_inspection_items');
        Schema::dropIfExists('qc_inspections');
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('credit_limit');
        });
    }
};
