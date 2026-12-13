<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 税务发票：销项发票台账（开具 / 作废），税率与税额核算
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_no', 40)->unique()->comment('发票号 IN+年月日+序号');
            $table->string('invoice_type', 16)->default('output')->comment('output 销项 / input 进项');
            $table->string('invoice_category', 16)->default('vat_special')->comment('vat_special/vat_normal/electronic');
            $table->unsignedBigInteger('buyer_id')->nullable()->comment('客户（可空，个人散客）');
            $table->string('buyer_name', 160)->comment('购方名称');
            $table->string('buyer_tax_no', 32)->nullable()->comment('购方税号');
            $table->date('issue_date');
            $table->decimal('amount', 16, 2)->comment('不含税金额');
            $table->decimal('tax_rate', 6, 3)->comment('税率 %');
            $table->decimal('tax_amount', 16, 2)->comment('税额');
            $table->decimal('total', 16, 2)->comment('价税合计');
            $table->string('status', 16)->default('issued')->comment('issued/void');
            $table->unsignedBigInteger('related_order_id')->nullable()->comment('关联销售订单');
            $table->string('note', 255)->nullable();
            $table->unsignedBigInteger('issued_by');
            $table->timestamps();
            $table->index(['issue_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_invoices');
    }
};
