<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 密钥发行台账：批量生成的激活码及其售出状态
        Schema::create('license_keys', function (Blueprint $table) {
            $table->id();
            $table->string('code', 96)->unique()->comment('激活码全文');
            $table->string('plan', 16)->default('pro')->comment('套餐 pro/enterprise');
            $table->string('edition', 16)->default('pro')->comment('发行批次标识');
            $table->timestamp('expires_at')->nullable()->comment('批次统一到期日');
            $table->string('status', 16)->default('unused')->comment('unused/used/void');
            $table->timestamp('used_at')->nullable();
            $table->string('note', 255)->nullable()->comment('备注：客户名 / 订单号');
            $table->timestamps();
            $table->index(['status', 'plan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('license_keys');
    }
};
