<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 薪资模块完善：
     *  - hr_salary_rules   薪资规则（个税起征点 / 累进税率表 / 社保公积金比例 / 考勤扣款规则）
     *  - hr_salaries       扩展应发/社保/公积金/个税/考勤扣款/工资单明细
     */
    public function up(): void
    {
        Schema::create('hr_salary_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->default('默认薪资规则');
            $table->decimal('tax_threshold', 10, 2)->default(5000);   // 个税起征点（月）
            $table->decimal('pension_rate', 6, 4)->default(0.0800);   // 养老个人比例
            $table->decimal('medical_rate', 6, 4)->default(0.0200);   // 医疗个人比例
            $table->decimal('unemployment_rate', 6, 4)->default(0.0050); // 失业个人比例
            $table->decimal('housing_rate', 6, 4)->default(0.0700);   // 公积金个人比例
            $table->decimal('late_deduct', 10, 2)->default(50);       // 迟到单次扣款
            $table->decimal('deduct_per_day', 6, 2)->default(1.00);   // 缺勤单日扣款倍数（×日薪）
            $table->text('tax_brackets');                            // 月度累进税率表 JSON
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by');
            $table->timestamps();

            $table->foreign('created_by')->references('id')->on('users')->onDelete('restrict');
        });

        Schema::table('hr_salaries', function (Blueprint $table) {
            $table->decimal('gross_pay', 12, 2)->default(0)->after('bonus');        // 应发 = 基本 + 奖金
            $table->decimal('social_insurance', 12, 2)->default(0)->after('gross_pay'); // 社保个人
            $table->decimal('housing_fund', 12, 2)->default(0)->after('social_insurance'); // 公积金个人
            $table->decimal('income_tax', 12, 2)->default(0)->after('housing_fund'); // 个税
            $table->decimal('attendance_deduction', 12, 2)->default(0)->after('income_tax'); // 考勤扣款
            $table->text('payroll_detail')->nullable()->after('net_pay');           // 工资单明细快照 JSON
        });
    }

    public function down(): void
    {
        Schema::table('hr_salaries', function (Blueprint $table) {
            $table->dropColumn(['gross_pay', 'social_insurance', 'housing_fund', 'income_tax', 'attendance_deduction', 'payroll_detail']);
        });

        Schema::dropIfExists('hr_salary_rules');
    }
};
