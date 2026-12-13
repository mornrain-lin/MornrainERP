<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 商城商品：关联 ERP 商品（库存口径统一走 products.stock），承载商城售价与上下架
        Schema::create('mall_products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');          // 关联 ERP 商品
            $table->string('name', 120);                       // 商品名（冗余，便于展示）
            $table->string('sku', 60);                         // SKU（冗余）
            $table->decimal('price', 10, 2)->default(0);       // 商城售价（CNY）
            $table->decimal('original_price', 10, 2)->default(0); // 原价（促销划线用，0 表示无促销）
            $table->string('cover', 160)->nullable();          // 封面（emoji / 图片地址）
            $table->text('description')->nullable();
            $table->boolean('is_online')->default(false);      // 是否上架
            $table->integer('sales_count')->default(0);        // 累计销量
            $table->integer('sort')->default(0);               // 排序
            $table->timestamps();

            $table->foreign('product_id')->references('id')->on('products')->onDelete('restrict');
            $table->index('is_online');
        });

        // 购物车（按用户 + 商品去重）
        Schema::create('mall_carts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('mall_product_id');
            $table->integer('qty')->default(1);
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('mall_product_id')->references('id')->on('mall_products')->onDelete('cascade');
            $table->unique(['user_id', 'mall_product_id']);
        });

        // 商城订单（B2C，人民币口径）
        Schema::create('mall_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_no', 40)->unique();
            $table->unsignedBigInteger('user_id');
            $table->string('contact_name', 60);
            $table->string('contact_phone', 30);
            $table->string('address', 255)->nullable();
            $table->text('note')->nullable();
            $table->decimal('total_amount', 10, 2)->default(0);
            $table->string('status', 20)->default('pending'); // pending/paid/shipped/completed/cancelled/refunded
            $table->string('payment_method', 30)->nullable(); // wechat/alipay/bank/cash
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('restrict');
            $table->index('status');
            $table->index('user_id');
        });

        // 商城订单明细（落单时从商品快照，促销改价不影响历史订单）
        Schema::create('mall_order_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('mall_order_id');
            $table->unsignedBigInteger('mall_product_id')->nullable();
            $table->unsignedBigInteger('product_id')->nullable(); // ERP 商品（用于库存扣减 / 回补）
            $table->string('name', 120);
            $table->decimal('price', 10, 2)->default(0);
            $table->integer('qty')->default(0);
            $table->decimal('subtotal', 10, 2)->default(0);
            $table->timestamps();

            $table->foreign('mall_order_id')->references('id')->on('mall_orders')->onDelete('cascade');
            $table->index('mall_order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mall_order_items');
        Schema::dropIfExists('mall_orders');
        Schema::dropIfExists('mall_carts');
        Schema::dropIfExists('mall_products');
    }
};
