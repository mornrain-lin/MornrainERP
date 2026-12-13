<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 多币种：账户币种与折算汇率 + 汇率台账（fx_rates）
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('finance_accounts', function (Blueprint $table) {
            $table->string('currency', 3)->default('CNY')->after('type')->comment('账户币种');
            $table->decimal('fx_rate', 12, 6)->default(1)->after('currency')->comment('1 外币 = N 本位币');
        });

        Schema::create('fx_rates', function (Blueprint $table) {
            $table->id();
            $table->string('currency', 3)->comment('外币代码');
            $table->date('rate_date')->comment('汇率日期');
            $table->decimal('rate', 12, 6)->comment('1 外币 = N CNY');
            $table->string('source', 32)->default('manual')->comment('manual/ecb');
            $table->string('note', 128)->nullable();
            $table->timestamps();
            $table->unique(['currency', 'rate_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fx_rates');
        Schema::table('finance_accounts', function (Blueprint $table) {
            $table->dropColumn(['currency', 'fx_rate']);
        });
    }
};
