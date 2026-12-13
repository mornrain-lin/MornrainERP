<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 营销自动化：营销活动 + 触达队列 + 线索评分/归因
 *
 *  - marketing_campaigns：活动定义（渠道/预算/期间/状态）
 *  - marketing_touches：触达队列（线索 → queued → sent → converted）
 *  - crm_leads 加 campaign_id（归因）与 score（评分）
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketing_campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->comment('活动名称');
            $table->string('channel', 20)->comment('email/sms/wechat/ad');
            $table->decimal('budget', 14, 2)->default(0)->comment('预算(CNY)');
            $table->timestamp('start_at')->nullable();
            $table->timestamp('end_at')->nullable();
            $table->string('status', 20)->default('draft')->comment('draft/active/paused/ended');
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('segment_rule')->nullable()->comment('分群规则 JSON：source/status/min_score');
            $table->text('remark')->nullable();
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('marketing_touches', function (Blueprint $table) {
            $table->id();
            $table->string('touch_no', 40)->unique()->comment('触达编号 MC+yyyyMMdd+seq');
            $table->foreignId('campaign_id')->constrained('marketing_campaigns')->cascadeOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained('crm_leads')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('channel', 20);
            $table->string('status', 20)->default('queued')->comment('queued/sent/opened/replied/converted');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['campaign_id', 'status']);
        });

        Schema::table('crm_leads', function (Blueprint $table) {
            $table->foreignId('campaign_id')->nullable()->after('source')
                ->constrained('marketing_campaigns')->nullOnDelete();
            $table->integer('score')->default(0)->after('campaign_id')->comment('线索评分 0-100');
            $table->index('score');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketing_touches');
        Schema::dropIfExists('marketing_campaigns');
        Schema::table('crm_leads', function (Blueprint $table) {
            $table->dropIndex('crm_leads_score_index');
            $table->dropColumn(['score', 'campaign_id']);
        });
    }
};
