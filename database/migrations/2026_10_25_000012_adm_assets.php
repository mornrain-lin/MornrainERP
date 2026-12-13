<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ADM 行政 · 资产管理（企业套件，人民币域）
 *  - adm_assets      资产台账（in_use 在用 / idle 闲置 / repairing 维修中 / retired 已报废）
 *  - adm_asset_logs  资产流转日志（领用 / 退库 / 送修 / 修复 / 报废）
 *
 * 状态流转只允许经 AdmService 的领用 / 退库 / 送修 / 修复 / 报废动作推进，并留痕。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('adm_assets', function (Blueprint $table) {
            $table->id();
            $table->string('asset_no', 32)->unique()->comment('资产编号 FA-');
            $table->string('name', 120)->comment('资产名称');
            $table->string('category', 40)->default('电子设备')->comment('电子设备/办公家具/车辆/其他');
            $table->string('model', 120)->nullable()->comment('规格型号');
            $table->date('purchase_date')->nullable()->comment('采购日期');
            $table->decimal('original_value', 14, 2)->default(0)->comment('资产原值(CNY)');
            $table->string('location', 120)->nullable()->comment('存放地点');
            $table->foreignId('custodian_id')->nullable()->constrained('users')->nullOnDelete()->comment('当前保管人');
            $table->string('status', 20)->default('idle')->comment('in_use/idle/repairing/retired');
            $table->text('remark')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('status');
            $table->index('category');
        });

        Schema::create('adm_asset_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('adm_assets')->cascadeOnDelete();
            $table->string('action', 20)->comment('receive/return/repair/repair_done/retire');
            $table->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete()->comment('操作人');
            $table->foreignId('target_user_id')->nullable()->constrained('users')->nullOnDelete()->comment('领用人/保管人');
            $table->string('remark', 255)->nullable();
            $table->timestamps();

            $table->index('asset_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adm_asset_logs');
        Schema::dropIfExists('adm_assets');
    }
};
