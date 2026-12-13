<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 预算管理 + 固资折旧：预算表（部门 × 期间 × 科目）、执行对比；
 * 固资折旧计提记录（月折旧额、累计折旧、净值）
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->string('period', 7)->comment('预算期间 YYYY-MM');
            $table->string('department', 64)->nullable()->comment('部门（空 = 全公司）');
            $table->unsignedBigInteger('account_id')->nullable()->comment('预算科目（空 = 全口径）');
            $table->decimal('budget_amount', 16, 2)->comment('预算金额');
            $table->decimal('actual_amount', 16, 2)->default(0)->comment('实际执行（由费用流水回写）');
            $table->timestamps();
            $table->unique(['period', 'department', 'account_id']);
        });

        Schema::create('asset_depreciations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('asset_id')->index();
            $table->foreign('asset_id')->references('id')->on('adm_assets')->cascadeOnDelete();
            $table->string('period', 7)->comment('计提期间 YYYY-MM');
            $table->decimal('monthly_amount', 14, 2)->comment('本月折旧额');
            $table->decimal('accumulated', 14, 2)->comment('累计折旧');
            $table->decimal('net_value', 14, 2)->comment('净值 = 原值 − 累计折旧');
            $table->timestamps();
            $table->unique(['asset_id', 'period']);
        });

        Schema::table('adm_assets', function (Blueprint $table) {
            $table->decimal('residual_rate', 6, 3)->default(5)->comment('残值率 %')->after('original_value');
            $table->unsignedInteger('useful_life_months')->default(36)->comment('使用寿命（月）')->after('residual_rate');
        });
    }

    public function down(): void
    {
        Schema::table('adm_assets', function (Blueprint $table) {
            $table->dropColumn(['residual_rate', 'useful_life_months']);
        });
        Schema::dropIfExists('asset_depreciations');
        Schema::dropIfExists('budgets');
    }
};
