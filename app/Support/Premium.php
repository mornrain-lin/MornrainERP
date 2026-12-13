<?php

namespace App\Support;

/**
 * 收费模块可用性探针（统一仓库版）。
 *
 * 代码已内联至主仓库，installed() 始终返回 true。
 * 功能门禁由 LicenseService + EnsurePlan 中间件按激活码套餐等级控制。
 */
class Premium
{
    /**
     * 收费模块是否可用（代码已内联，始终为 true）。
     */
    public static function installed(): bool
    {
        return true;
    }

    /**
     * 收费模块清单（route/hub key -> 展示名），用于锁定页与文档。
     */
    public static function modules(): array
    {
        return [
            'crm' => 'CRM 客户关系',
            'pm' => 'PM 项目管理',
            'oa' => 'OA 办公',
            'adm' => 'ADM 行政',
            'mes' => 'MES 制造执行',
            'hr' => 'EHR 人力',
            'hr.salary' => '薪资管理',
            'hr.shifts' => '多班次考勤',
            'recruit' => '招聘管理',
            'aftersale' => '云售后',
            'forum' => '论坛',
            'survey' => '问卷',
            'ai' => 'AI 经营助手',
            'mall' => '商城',
        ];
    }
}
