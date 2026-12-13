<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 标准成本核算：商品标准成本 + 成本差异表（价格差异 / 用量差异 / 数量差异）
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('standard_cost', 12, 2)->default(0)->comment('标准成本（CNY）')->after('cost_price');
        });

        Schema::create('cost_variances', function (Blueprint $table) {
            $table->id();
            $table->string('variance_no', 32)->unique();
            $table->string('source_type', 24)->comment('purchase/mes_issue');
            $table->unsignedBigInteger('source_id')->comment('采购单 / 领料记录');
            $table->unsignedBigInteger('product_id')->index();
            $table->foreign('product_id')->references('id')->on('products');
            $table->string('variance_type', 16)->comment('price/usage/qty');
            $table->decimal('standard_qty', 14, 2)->default(0);
            $table->decimal('actual_qty', 14, 2)->default(0);
            $table->decimal('standard_price', 14, 2)->default(0);
            $table->decimal('actual_price', 14, 2)->default(0);
            $table->decimal('variance_amount', 14, 2)->default(0)->comment('差异额（正 = 不利）');
            $table->string('note', 255)->nullable();
            $table->timestamps();
        });

        // BOM 物料清单（MRP 展开依据）
        Schema::create('boms', function (Blueprint $table) {
            $table->id();
            $table->string('bom_no', 32)->unique();
            $table->unsignedBigInteger('product_id')->index();
            $table->foreign('product_id')->references('id')->on('products');
            $table->string('version', 16)->default('v1');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('bom_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('bom_id')->index();
            $table->foreign('bom_id')->references('id')->on('boms')->cascadeOnDelete();
            $table->unsignedBigInteger('material_product_id');
            $table->foreign('material_product_id')->references('id')->on('products');
            $table->decimal('qty_per', 14, 4)->default(0)->comment('单耗');
            $table->decimal('scrap_rate', 6, 3)->default(0)->comment('损耗率 %');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bom_items');
        Schema::dropIfExists('boms');
        Schema::dropIfExists('cost_variances');
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('standard_cost');
        });
    }
};
