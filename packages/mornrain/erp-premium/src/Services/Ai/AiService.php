<?php

namespace Mornrain\ErpPremium\Services\Ai;

use App\Enums\OrderStatus;
use Mornrain\ErpPremium\Models\HrSalary;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\SaleOrder;
use App\Models\Setting;
use App\Services\Inventory\StockService;
use App\Support\ProfitCalculator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * AI 经营助手（规则式，纯本地、无外部 LLM 依赖）
 *
 * 汇聚既有业务数据，输出经营洞察卡片与可执行建议：
 *  - 低库存预警（复用 StockService）
 *  - 热销 / 滞销
 *  - 利润异常（毛利率低于阈值或负利润）
 *  - 应付逾期（采购单到期未入库）
 *  - 应收逾期（销售单到期未回款）
 *  - 综合建议（由上述信号推导）
 */
class AiService
{
    public function __construct(private StockService $stock) {}

    /** 低库存预警（阈值回退系统参数） */
    public function lowStock(): Collection
    {
        return $this->stock->lowStockProducts();
    }

    /** 近 N 天各 SKU 销量（仅统计有效订单状态） */
    private function salesBySku(int $days): Collection
    {
        $valid = [OrderStatus::Paid->value, OrderStatus::Shipped->value, OrderStatus::Completed->value];

        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.created_at', '>=', now()->subDays($days))
            ->whereIn('orders.status', $valid)
            ->groupBy('order_items.sku')
            ->selectRaw('order_items.sku as sku, SUM(order_items.quantity) as qty')
            ->pluck('qty', 'sku');
    }

    /** 热销商品 Top */
    public function topSellers(int $days = 30, int $limit = 10): Collection
    {
        $sales = $this->salesBySku($days);

        return Product::where('is_active', true)
            ->whereIn('sku', $sales->keys())
            ->get()
            ->map(fn (Product $p) => ['product' => $p, 'sold' => (int) ($sales[$p->sku] ?? 0)])
            ->sortByDesc('sold')
            ->take($limit)
            ->values();
    }

    /** 滞销商品（近 N 天零销量且库存 > 0） */
    public function slowMovers(int $days = 30, int $limit = 10): Collection
    {
        $sales = $this->salesBySku($days);

        return Product::where('is_active', true)
            ->where('stock', '>', 0)
            ->whereNotIn('sku', $sales->keys())
            ->orderByDesc('stock')
            ->limit($limit)
            ->get();
    }

    /** 利润异常订单（毛利率低于阈值或负利润） */
    public function profitAnomalies(float $threshold = 5.0, int $limit = 20): Collection
    {
        $valid = [OrderStatus::Paid->value, OrderStatus::Shipped->value, OrderStatus::Completed->value];

        return Order::with('items')->whereIn('status', $valid)
            ->get()
            ->map(function (Order $o) {
                $r = ProfitCalculator::fromOrder($o);
                $r['order'] = $o;

                return $r;
            })
            ->filter(fn (array $r) => $r['profit'] < 0 || $r['margin'] < $threshold)
            ->sortBy('margin')
            ->take($limit)
            ->values();
    }

    /** 应付逾期（采购单到期未入库） */
    public function overduePayables(): Collection
    {
        return PurchaseOrder::with('supplier')
            ->whereIn('status', ['draft', 'ordered'])
            ->whereNotNull('expected_at')
            ->where('expected_at', '<', now()->toDateString())
            ->orderBy('expected_at')
            ->get();
    }

    /** 应收逾期（销售单到期未全额回款） */
    public function overdueReceivables(): Collection
    {
        return SaleOrder::with('customer')
            ->whereIn('status', [SaleOrder::STATUS_CONFIRMED, SaleOrder::STATUS_SHIPPED])
            ->whereRaw('paid_amount < total_amount')
            ->whereNotNull('expected_at')
            ->where('expected_at', '<', now()->toDateString())
            ->orderBy('expected_at')
            ->get();
    }

    /** 由上述信号推导的综合经营建议 */
    public function suggestions(array $ctx): array
    {
        $tips = [];

        if ($ctx['lowStock']->isNotEmpty()) {
            $tips[] = '有 ' . $ctx['lowStock']->count() . ' 个商品低于安全库存，建议优先补货（可走请购申请）。';
        }
        if ($ctx['slowMovers']->isNotEmpty()) {
            $tips[] = $ctx['slowMovers']->count() . ' 个商品近 30 天零销售且仍有库存，建议促销清仓或暂停备货。';
        }
        if ($ctx['profitAnomalies']->isNotEmpty()) {
            $tips[] = '存在 ' . $ctx['profitAnomalies']->count() . ' 笔低毛利 / 负利润订单，建议复盘定价与成本结构。';
        }
        if ($ctx['overduePayables']->isNotEmpty()) {
            $tips[] = $ctx['overduePayables']->count() . ' 笔采购单已到期但未入库，请跟进供应商交期。';
        }
        if ($ctx['overdueReceivables']->isNotEmpty()) {
            $tips[] = $ctx['overdueReceivables']->count() . ' 笔销售单已到期但未回款，建议催收回款。';
        }
        if ($ctx['topSellers']->isNotEmpty()) {
            $top = $ctx['topSellers']->first();
            $tips[] = '近 30 天销冠为「' . $top['product']->name . '」(' . $top['sold'] . ' 件)，可加大备货与推广。';
        }

        if ($tips === []) {
            $tips[] = '当前各项经营指标健康，未发现明显风险点。';
        }

        return $tips;
    }

    /** 有效订单（已支付/已发货/已完成） */
    private function validOrdersQuery(int $days)
    {
        $valid = [OrderStatus::Paid->value, OrderStatus::Shipped->value, OrderStatus::Completed->value];

        return Order::with('items')
            ->whereIn('status', $valid)
            ->where('created_at', '>=', now()->subDays($days))
            ->orderBy('created_at');
    }

    /**
     * 近 N 天销售趋势（逐日订单数 / 营收 / 毛利，营收按订单汇率换算 CNY）
     *
     * @return array{daily: Collection, total_revenue: float, total_profit: float, avg_revenue: float, growth: float|null}
     */
    public function trends(int $days = 30): array
    {
        $orders = $this->validOrdersQuery($days)->get();

        $daily = $orders->groupBy(fn (Order $o) => $o->created_at->toDateString())
            ->map(function (Collection $rows) {
                $revenue = $rows->sum(fn (Order $o) => ProfitCalculator::fromOrder($o)['revenue']);
                $profit = $rows->sum(fn (Order $o) => ProfitCalculator::fromOrder($o)['profit']);

                return [
                    'date' => $rows->first()->created_at->toDateString(),
                    'count' => $rows->count(),
                    'revenue' => round($revenue, 2),
                    'profit' => round($profit, 2),
                ];
            })
            ->sortBy('date')
            ->values();

        $totalRevenue = round($orders->sum(fn (Order $o) => ProfitCalculator::fromOrder($o)['revenue']), 2);
        $totalProfit = round($orders->sum(fn (Order $o) => ProfitCalculator::fromOrder($o)['profit']), 2);

        // 环比：后半段日均 / 前半段日均
        $growth = null;
        if ($daily->count() >= 4) {
            $half = (int) floor($daily->count() / 2);
            $first = $daily->take($half)->avg('revenue') ?: 0;
            $second = $daily->skip($half)->avg('revenue') ?: 0;
            $growth = $first > 0 ? round(($second - $first) / $first * 100, 2) : 0.0;
        }

        return [
            'daily' => $daily,
            'total_revenue' => $totalRevenue,
            'total_profit' => $totalProfit,
            'avg_revenue' => $daily->isEmpty() ? 0 : round($totalRevenue / $daily->count(), 2),
            'growth' => $growth,
        ];
    }

    /** 收入结构：按订单来源渠道汇总（营收 CNY） */
    public function revenueBreakdown(int $days = 30): Collection
    {
        $orders = $this->validOrdersQuery($days)->get();

        return $orders->groupBy(fn (Order $o) => $o->source ?: '未知')
            ->map(function (Collection $rows, string $source) {
                $revenue = $rows->sum(fn (Order $o) => ProfitCalculator::fromOrder($o)['revenue']);

                return [
                    'source' => $source,
                    'count' => $rows->count(),
                    'revenue' => round($revenue, 2),
                ];
            })
            ->sortByDesc('revenue')
            ->values();
    }

    /**
     * 滚动预测与库存资金视图
     *
     * @return array{daily_avg: float, next30: float, stock_capital: float, shortage: int, capital_ratio: float}
     */
    public function forecast(int $days = 30): array
    {
        $orders = $this->validOrdersQuery($days)->get();
        $revenue = $orders->sum(fn (Order $o) => ProfitCalculator::fromOrder($o)['revenue']);
        $dailyAvg = $days > 0 ? round($revenue / $days, 2) : 0;

        $products = Product::where('is_active', true)->get();
        $stockCapital = round($products->sum(fn (Product $p) => (float) $p->stock * (float) $p->cost_price), 2);
        $shortage = $products->sum(function (Product $p) {
            $safe = $p->safety_stock > 0 ? $p->safety_stock : (int) Setting::get('default_safety_stock', 0);

            return $safe > $p->stock ? $safe - $p->stock : 0;
        });

        return [
            'daily_avg' => $dailyAvg,
            'next30' => round($dailyAvg * 30, 2),
            'stock_capital' => $stockCapital,
            'shortage' => (int) $shortage,
            'capital_ratio' => $dailyAvg > 0 ? round($stockCapital / ($dailyAvg * 30) * 100, 1) : 0,
        ];
    }

    /** 人力成本：当月工资净额合计 / 在职人数 / 人均（与销售额占比） */
    public function laborCost(string $period = ''): array
    {
        $period = $period ?: now()->format('Y-m');
        $salaries = HrSalary::where('period', $period)->get();
        $paid = $salaries->where('status', HrSalary::STATUS_PAID)->sum('net_pay');
        $total = $salaries->sum('net_pay');
        $headcount = HrSalary::distinct('employee_id')->count('employee_id');

        $last30 = $this->validOrdersQuery(30)->get()->sum(fn (Order $o) => ProfitCalculator::fromOrder($o)['revenue']);

        return [
            'period' => $period,
            'paid' => round($paid, 2),
            'total' => round($total, 2),
            'headcount' => $headcount,
            'per_capita' => $headcount > 0 ? round($total / $headcount, 2) : 0,
            'revenue_ratio' => $last30 > 0 ? round($total / $last30 * 100, 1) : 0,
        ];
    }

    /** 关键词问答（本地规则式智能分析） */
    public function ask(string $question, int $days = 30): array
    {
        $q = mb_strtolower($question);
        $rows = collect();

        $match = function (array $keywords) use ($q) {
            foreach ($keywords as $k) {
                if (mb_strpos($q, mb_strtolower($k)) !== false) {
                    return true;
                }
            }

            return false;
        };

        $answer = '';
        if ($match(['毛利', '利润', '盈利', '赚'])) {
            $t = $this->trends($days);
            $anomalies = $this->profitAnomalies(5.0);
            $answer = "近 {$days} 天营收 ¥" . number_format($t['total_revenue'], 2)
                . "，毛利 ¥" . number_format($t['total_profit'], 2)
                . "，毛利率 " . ($t['total_revenue'] > 0 ? round($t['total_profit'] / $t['total_revenue'] * 100, 2) : 0) . '%。'
                . ($anomalies->isNotEmpty() ? "另有 {$anomalies->count()} 笔低毛利/负利润订单需复盘。" : '未发现利润异常订单。');
            $rows = $anomalies->take(5)->map(fn ($r) => [$r['order']->order_no, '¥' . number_format($r['revenue'], 2), '¥' . number_format($r['profit'], 2), $r['margin'] . '%']);
        } elseif ($match(['库存', '补货', '缺货', '安全'])) {
            $low = $this->lowStock();
            $answer = $low->isNotEmpty()
                ? "当前有 {$low->count()} 个商品低于安全库存，建议优先补货（合计缺口 "
                    . $low->sum(fn ($p) => max(0, ($p->safety_stock > 0 ? $p->safety_stock : (int) Setting::get('default_safety_stock', 0)) - $p->stock)) . ' 件）。'
                : '当前库存均在安全线以上。';
            $rows = $low->take(5)->map(fn ($p) => [$p->sku, $p->name, $p->stock, $p->safety_stock]);
        } elseif ($match(['回款', '应收', '欠款', '客户欠'])) {
            $so = $this->overdueReceivables();
            $answer = $so->isNotEmpty()
                ? "有 {$so->count()} 笔销售单到期未全额回款，合计未收 ¥"
                    . number_format($so->sum(fn ($s) => $s->total_amount - $s->paid_amount), 2) . '，建议跟进催收。'
                : '暂无应收逾期。';
            $rows = $so->take(5)->map(fn ($s) => [$s->so_no, $s->customer?->name ?? '—', $s->expected_at?->format('Y-m-d'), '¥' . number_format($s->total_amount - $s->paid_amount, 2)]);
        } elseif ($match(['应付', '采购', '供应商', '到期'])) {
            $po = $this->overduePayables();
            $answer = $po->isNotEmpty()
                ? "有 {$po->count()} 笔采购单已到期未入库，合计 ¥" . number_format($po->sum('total_amount'), 2) . '，请跟进供应商交期。'
                : '暂无应付逾期。';
            $rows = $po->take(5)->map(fn ($p) => [$p->po_no, $p->supplier?->name ?? '—', $p->expected_at?->format('Y-m-d'), '¥' . number_format($p->total_amount, 2)]);
        } elseif ($match(['热销', '销冠', '卖得', 'top', '爆款'])) {
            $top = $this->topSellers($days);
            $answer = $top->isNotEmpty()
                ? "近 {$days} 天销冠为「{$top->first()['product']->name}」（{$top->first()['sold']} 件），Top5 见下表。"
                : '近期暂无销售数据。';
            $rows = $top->take(5)->map(fn ($r, $i) => [$i + 1, $r['product']->name, $r['product']->sku, $r['sold'] . ' 件']);
        } elseif ($match(['滞销', '清仓', '积压', '零销'])) {
            $slow = $this->slowMovers($days);
            $answer = $slow->isNotEmpty()
                ? "有 {$slow->count()} 个商品近 {$days} 天零销售且仍有库存，建议促销清仓或暂停备货。"
                : '暂无滞销商品。';
            $rows = $slow->take(5)->map(fn ($p) => [$p->sku, $p->name, $p->stock, $p->cost_price]);
        } elseif ($match(['趋势', '走势', '增长', '环比', '涨'])) {
            $t = $this->trends($days);
            $growth = $t['growth'] === null ? '样本不足' : round($t['growth'], 2) . '%';
            $answer = "近 {$days} 天日均营收 ¥" . number_format($t['avg_revenue'], 2)
                . "，后半段相对前半段 {$growth}，累计营收 ¥" . number_format($t['total_revenue'], 2) . '。';
            $rows = $t['daily']->take(7)->map(fn ($d) => [$d['date'], $d['count'] . ' 单', '¥' . number_format($d['revenue'], 2), '¥' . number_format($d['profit'], 2)]);
        } elseif ($match(['人力', '工资', '人力成本', '薪酬', '人员'])) {
            $lc = $this->laborCost();
            $answer = "{$lc['period']} 工资净额合计 ¥" . number_format($lc['total'], 2)
                . "（已发放 ¥" . number_format($lc['paid'], 2) . '），' . $lc['headcount'] . ' 人，人均 ¥' . number_format($lc['per_capita'], 2)
                . '，约占近 30 天营收 ' . $lc['revenue_ratio'] . '%。';
        } else {
            $answer = '暂未理解该问题。可尝试询问：毛利/利润、库存/补货、回款/应收、采购/应付、热销、滞销、趋势/增长、人力成本。';
        }

        return ['question' => $question, 'answer' => $answer, 'rows' => $rows];
    }
}
