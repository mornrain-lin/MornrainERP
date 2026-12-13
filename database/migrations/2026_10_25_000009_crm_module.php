<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CRM 客户关系管理（企业套件首个落地模块，人民币域）
 *  - crm_leads          线索（new/contacted/qualified/lost/converted）
 *  - crm_opportunities  商机（prospect/qualified/proposal/negotiation/won/lost）
 *  - crm_follow_ups     跟进记录（多态挂接：线索 / 商机 / 客户）
 *
 * 闭环：线索 qualified → 转客户（customers）；商机 won → 转销售订单（SalesService）
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_leads', function (Blueprint $table) {
            $table->id();
            $table->string('name', 96)->comment('联系人');
            $table->string('company', 96)->nullable()->comment('公司');
            $table->string('phone', 40)->nullable();
            $table->string('email', 96)->nullable();
            $table->string('source', 40)->nullable()->comment('来源：展会/官网/转介绍/广告/其他');
            $table->string('status', 20)->default('new')->comment('new/contacted/qualified/lost/converted');
            $table->string('industry', 60)->nullable();
            $table->timestamp('next_follow_at')->nullable()->comment('下次跟进提醒');
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('remark')->nullable();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete()->comment('转化后的客户');
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('crm_opportunities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->comment('商机名称');
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained('crm_leads')->nullOnDelete();
            $table->string('stage', 20)->default('prospect')->comment('prospect/qualified/proposal/negotiation/won/lost');
            $table->decimal('amount', 14, 2)->default(0)->comment('预计金额(CNY)');
            $table->integer('probability')->default(0)->comment('成交概率 %');
            $table->date('expected_close_at')->nullable();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('remark')->nullable();
            $table->timestamps();

            $table->index('stage');
        });

        Schema::create('crm_follow_ups', function (Blueprint $table) {
            $table->id();
            $table->morphs('followable'); // followable_type + followable_id
            $table->string('type', 20)->default('call')->comment('call/visit/wechat/email/other');
            $table->text('content')->comment('跟进内容');
            $table->timestamp('next_at')->nullable()->comment('下次跟进时间');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_follow_ups');
        Schema::dropIfExists('crm_opportunities');
        Schema::dropIfExists('crm_leads');
    }
};
