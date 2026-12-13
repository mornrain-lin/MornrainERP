<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 总账余额表：科目 × 期间的借贷发生额与余额（月结后固化，支持试算平衡）
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gl_balances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('account_id')->index();
            $table->foreign('account_id')->references('id')->on('gl_accounts');
            $table->string('period', 7)->comment('期间 YYYY-MM');
            $table->decimal('debit_amount', 16, 2)->default(0)->comment('本期借方发生');
            $table->decimal('credit_amount', 16, 2)->default(0)->comment('本期贷方发生');
            $table->decimal('begin_balance', 16, 2)->default(0)->comment('期初余额（按方向折算）');
            $table->decimal('end_balance', 16, 2)->default(0)->comment('期末余额');
            $table->boolean('closed')->default(false)->comment('是否已结账');
            $table->timestamps();
            $table->unique(['account_id', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gl_balances');
    }
};
