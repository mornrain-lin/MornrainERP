<?php

/*
|--------------------------------------------------------------------------
| 晨雨ERP · 套餐与额度配置
|--------------------------------------------------------------------------
| 双态模型：free（社区版，30 个核心模块免费）/ activated（激活版，
| 单一激活码买断，解锁全部 69 个模块）。企业定制版走商务合同，不在代码内体现。
|
| 免费版默认每月 400 单；超过后禁止新建 / 导入 / 拉单（已存在订单可继续维护）。
| 设为 0 表示不限量（激活版）。
|
| plans        套餐等级（数值越大等级越高），LicenseService::rank 据此判定。
| paid_modules 付费模块 → 所需最低套餐，是「路由门禁」与「菜单锁定」的单一真相。
*/
return [
    // free / activated
    'name' => env('ERP_PLAN', 'free'),

    // 每月订单额度；0 = 不限量
    'monthly_order_quota' => (int) env('ERP_FREE_QUOTA', 400),

    // 套餐等级（数值越大等级越高）；历史 pro/enterprise/permanent 一律视为 activated
    'plans' => [
        'free' => 0,
        'activated' => 1,
    ],

    // 付费模块 → 所需最低套餐（激活码解锁）
    'paid_modules' => [
        // 经营
        'roadmap' => 'activated',
        'orders.import' => 'activated',
        // 零售管理
        'retail.members' => 'activated',
        // 销售管理
        'price_lists' => 'activated',
        // 采购管理
        'rfqs' => 'activated',
        // 仓库管理
        'warehouses.assemblies' => 'activated',
        'batches' => 'activated',
        'qc' => 'activated',
        // 财务管理
        'finance.reconciliations' => 'activated',
        'payment_schedules' => 'activated',
        'intercompany' => 'activated',
        // 报表查询
        'reports.finance' => 'activated',
        'reports.business' => 'activated',
        'consolidation' => 'activated',
        'finance_gaps.aging' => 'activated',
        'finance_gaps.credit' => 'activated',
        'report-design' => 'activated',
        // 系统管理
        'sync' => 'activated',
        'audit' => 'activated',
        'menus' => 'activated',
        'organizations' => 'activated',
        // 企业套件
        'crm' => 'activated',
        'pm' => 'activated',
        'mes' => 'activated',
        'scheduling' => 'activated',
        'adm' => 'activated',
        'oa' => 'activated',
        'hr' => 'activated',
        'hr.shifts' => 'activated',
        'hr.salary' => 'activated',
        'recruit' => 'activated',
        'aftersale' => 'activated',
        'forum' => 'activated',
        'survey' => 'activated',
        'ai' => 'activated',
        'mall' => 'activated',
    ],
];
