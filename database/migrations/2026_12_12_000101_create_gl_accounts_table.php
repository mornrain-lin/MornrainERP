<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 会计科目表：总账科目主数据（资产/负债/权益/成本/损益五类）
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gl_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique()->comment('科目编码，如 1001 库存现金');
            $table->string('name', 64)->comment('科目名称');
            $table->string('category', 16)->comment('类别 asset/liability/equity/cost/profit_loss');
            $table->string('direction', 8)->default('debit')->comment('余额方向 debit/credit');
            $table->decimal('beginning_balance', 16, 2)->default(0)->comment('期初余额');
            $table->date('opened_on')->nullable()->comment('启用日期，期初余额生效起点');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gl_accounts');
    }
};
