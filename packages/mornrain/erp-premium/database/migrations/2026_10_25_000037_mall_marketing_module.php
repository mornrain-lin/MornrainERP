<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 优惠券模板（后台创建，前台领取）
        Schema::create('mall_coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();        // 券码（如 MORNRAIN88）
            $table->string('name', 80);
            $table->string('type', 20)->default('fixed'); // fixed=立减 / percent=折扣
            $table->decimal('value', 10, 2)->default(0);  // 立减金额或折扣百分比
            $table->decimal('min_amount', 10, 2)->default(0); // 满 X 可用
            $table->integer('total')->default(0);         // 发行量（0=不限）
            $table->integer('claimed_count')->default(0); // 已领取
            $table->integer('per_user_limit')->default(1);
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->string('status', 20)->default('active'); // active/disabled
            $table->timestamps();

            $table->index(['status', 'ends_at']);
        });

        // 用户领取的券
        Schema::create('mall_user_coupons', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('coupon_id');
            $table->unsignedBigInteger('order_id')->nullable(); // 核销订单
            $table->timestamp('claimed_at')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->string('status', 20)->default('available'); // available/used/expired
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('coupon_id')->references('id')->on('mall_coupons')->onDelete('cascade');
            $table->unique(['user_id', 'coupon_id']);
            $table->index('status');
        });

        // 促销活动（全场满减 / 折扣，时间窗内自动应用）
        Schema::create('mall_promotions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('type', 20)->default('full_cut'); // full_cut=满减 / percent_off=折扣
            $table->decimal('threshold', 10, 2)->default(0); // 满 X
            $table->decimal('value', 10, 2)->default(0);     // 减 Y / 折 X%（如 85=85 折）
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->string('status', 20)->default('active'); // active/disabled
            $table->string('description', 255)->nullable();
            $table->timestamps();

            $table->index(['status', 'ends_at']);
        });

        // 商品评价
        Schema::create('mall_reviews', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('mall_product_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('order_id');
            $table->unsignedTinyInteger('rating');           // 1-5 星
            $table->string('content', 1000)->nullable();
            $table->string('images', 500)->nullable();       // 逗号分隔图片地址
            $table->string('status', 20)->default('visible'); // visible/hidden
            $table->timestamps();

            $table->foreign('mall_product_id')->references('id')->on('mall_products')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('order_id')->references('id')->on('mall_orders')->onDelete('cascade');
            $table->unique(['order_id', 'mall_product_id']); // 一单一件商品只评一次
            $table->index('status');
        });

        // 订单营销字段：营销优惠（券 / 活动取最优，不叠加）
        Schema::table('mall_orders', function (Blueprint $table) {
            $table->decimal('discount_amount', 10, 2)->default(0)->after('total_amount');
            $table->unsignedBigInteger('coupon_id')->nullable()->after('discount_amount');
            $table->string('coupon_name', 80)->nullable()->after('coupon_id');
        });
    }

    public function down(): void
    {
        Schema::table('mall_orders', function (Blueprint $table) {
            $table->dropColumn(['discount_amount', 'coupon_id', 'coupon_name']);
        });
        Schema::dropIfExists('mall_reviews');
        Schema::dropIfExists('mall_promotions');
        Schema::dropIfExists('mall_user_coupons');
        Schema::dropIfExists('mall_coupons');
    }
};
