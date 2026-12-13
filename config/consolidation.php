<?php

/*
|--------------------------------------------------------------------------
| 晨雨ERP · 跨组织合并核算口径
|--------------------------------------------------------------------------
| 本配置只定义「合并报表的计算口径」，不改变各组织独立账簿的记账方式。
| 各组织账簿仍以 organization_id 隔离，合并是只读的报表视角。
*/

return [

    /*
    | 记账本位币。finance_* 默认 CNY；账户/流水可持外币（finance_accounts.currency、
    | finance_flows.currency），报表与合并时按 fx_rates 台账折算为本位币。
    | rates 为无台账时的兜底汇率：'USD' => 7.20（1 外币 = N CNY）。
    */
    'base_currency' => 'CNY',
    'rates' => [
        // 'USD' => 7.20,
    ],

    // 内部往来镜像流水使用的收支分类（写入 finance_flows.category）
    'intercompany' => [
        'income_category' => 'intercompany_in',
        'expense_category' => 'intercompany_out',
    ],

    // 内部往来业务类型（仅用于登记时分类，不参与抵消判定）
    'categories' => [
        'transfer' => '资金划拨',
        'loan' => '内部借款',
        'management_fee' => '管理费分摊',
        'cost_sharing' => '成本分摊',
        'other' => '其他内部往来',
    ],

    // 单次报表允许的最大期间跨度（天），防止误查全历史拖垮数据库
    'max_period_days' => 366,

];
