<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 会计凭证：借贷分录凭证，附件支持，审核过账驱动总账余额
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('voucher_no', 32)->unique()->comment('凭证号 VL+年月日+序号');
            $table->string('word', 16)->default('记')->comment('记字/收字/付字/转字');
            $table->date('voucher_date')->comment('凭证日期');
            $table->string('attachment_count', 8)->default('0')->comment('附件张数');
            $table->string('status', 16)->default('draft')->comment('draft/posted/void');
            $table->unsignedBigInteger('posted_by')->nullable()->comment('过账人');
            $table->timestamp('posted_at')->nullable();
            $table->string('note', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('voucher_lines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('voucher_id')->index();
            $table->foreign('voucher_id')->references('id')->on('vouchers')->cascadeOnDelete();
            $table->string('line_no', 8)->comment('行次');
            $table->unsignedBigInteger('account_id')->comment('科目');
            $table->foreign('account_id')->references('id')->on('gl_accounts');
            $table->decimal('debit', 16, 2)->default(0)->comment('借方金额');
            $table->decimal('credit', 16, 2)->default(0)->comment('贷方金额');
            $table->string('auxiliary', 64)->nullable()->comment('辅助核算，如往来单位');
            $table->string('summary', 255)->comment('摘要');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voucher_lines');
        Schema::dropIfExists('vouchers');
    }
};
