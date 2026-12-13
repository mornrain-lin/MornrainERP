<?php

namespace App\Services\Sales;

use App\Models\Customer;
use App\Models\SaleOrder;
use Illuminate\Support\Facades\DB;

/**
 * 客户信用控制（SAP SD/FI 集成口径）
 *
 *  - credit_limit = 0 视为不限
 *  - 已用额度 = 未收销售款（confirmed/shipped/completed 订单 total − paid）
 *  - 下单前校验：订单金额 + 已用 ≤ 额度
 */
class CreditService
{
    /** 客户当前已用信用（未收销售款口径） */
    public function usedCredit(Customer $customer): float
    {
        return (float) SaleOrder::where('customer_id', $customer->id)
            ->whereIn('status', [
                SaleOrder::STATUS_CONFIRMED, SaleOrder::STATUS_SHIPPED, SaleOrder::STATUS_COMPLETED,
            ])
            ->sum(DB::raw('total_amount - paid_amount'));
    }

    /** 剩余可用额度；0 额度返回 INF 表示不限 */
    public function availableCredit(Customer $customer): float
    {
        $limit = (float) $customer->credit_limit;
        if ($limit <= 0) {
            return INF;
        }

        return round(max(0.0, $limit - $this->usedCredit($customer)), 2);
    }

    /**
     * 下单前校验。返回 null 通过，否则返回拒绝原因。
     * $orderAmount 为订单总额。
     */
    public function check(Customer $customer, float $orderAmount): ?string
    {
        $limit = (float) $customer->credit_limit;
        if ($limit <= 0) {
            return null;
        }

        $used = $this->usedCredit($customer);
        if ($used + $orderAmount > $limit + 0.005) {
            return sprintf(
                '信用额度不足：已用 %.2f + 订单 %.2f > 额度 %.2f',
                $used,
                $orderAmount,
                $limit,
            );
        }

        return null;
    }

    /** 客户信用台账视图（按客户汇总） */
    public function creditReport(): array
    {
        $rows = [];
        foreach (Customer::where('is_active', true)->orderBy('name')->get() as $customer) {
            $limit = (float) $customer->credit_limit;
            $used = $this->usedCredit($customer);
            $rows[] = [
                'customer' => $customer,
                'limit' => $limit,
                'used' => $used,
                'available' => $limit <= 0 ? INF : round(max(0.0, $limit - $used), 2),
                'utilization' => $limit > 0 ? round($used / $limit * 100, 1) : 0.0,
            ];
        }

        return $rows;
    }
}
