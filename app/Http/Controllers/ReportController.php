<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\POStatus;
use App\Models\Customer;
use App\Models\FinanceAccount;
use App\Models\FinanceFlow;
use App\Models\FinancePrepayment;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Platform;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\RetailMember;
use App\Models\RetailReturn;
use App\Models\RetailSale;
use App\Models\SaleOrder;
use App\Models\Shop;
use App\Models\Supplier;
use App\Models\User;
use App\Models\WarehouseStock;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * 利润报表：按平台 / 店铺 / 日期三个维度聚合营收、成本、毛利与毛利率
     */
    public function profit(Request $request)
    {
        $from = $request->input('date_from', Carbon::now()->startOfMonth()->toDateString());
        $to = $request->input('date_to', Carbon::today()->toDateString());

        // 利润口径与 ProfitCalculator 一致：
        //   营收 = (goods_amount + shipping_income - discount - commission - payment_fee - refund) × exchange_rate
        //   成本 = SUM(items.line_cost) + shipping_cost + ad_cost + other_cost
        // 聚合全部下推到 SQL（GROUP BY），避免逐单 hydrate + PHP 循环
        $netExpr = 'orders.goods_amount + orders.shipping_income - orders.discount_amount'
            .' - orders.platform_commission - orders.payment_fee - orders.refund_amount';
        $costExpr = 'COALESCE(order_items.line_cost_total, 0) + orders.shipping_cost'
            .' + orders.ad_cost + orders.other_cost';

        $base = fn () => Order::query()
            ->joinSub(
                OrderItem::query()->select('order_id', DB::raw('SUM(line_cost) as line_cost_total'))
                    ->groupBy('order_id'),
                'order_items',
                'order_items.order_id = orders.id',
                'inner'
            )
            ->whereIn('orders.status', \App\Enums\OrderStatus::revenueStatuses())
            ->whereBetween('orders.created_at', [Carbon::parse($from)->startOfDay(), Carbon::parse($to)->endOfDay()]);

        // 总览（全期）
        $totalRow = $base()
            ->selectRaw(
                'COUNT(*) as order_count,'
                ."ROUND(SUM(({$netExpr}) * orders.exchange_rate), 2) as revenue,"
                ."ROUND(SUM(({$netExpr}) * orders.exchange_rate - {$costExpr}), 2) as profit,"
                ."ROUND(SUM(COALESCE(order_items.line_cost_total, 0)), 2) as product_cost,"
                ."ROUND(SUM(orders.shipping_cost), 2) as shipping_cost,"
                ."ROUND(SUM(orders.ad_cost), 2) as ad_cost,"
                ."ROUND(SUM(orders.other_cost), 2) as other_cost"
            )
            ->first();

        $totalRevenue = (float) ($totalRow->revenue ?? 0);
        $totalCost = round(($totalRow->product_cost ?? 0) + ($totalRow->shipping_cost ?? 0)
            + ($totalRow->ad_cost ?? 0) + ($totalRow->other_cost ?? 0), 2);
        $totalProfit = (float) ($totalRow->profit ?? 0);
        $margin = $totalRevenue > 0 ? round($totalProfit / $totalRevenue * 100, 2) : 0;
        $costBreakdown = [
            '商品采购' => (float) ($totalRow->product_cost ?? 0),
            '物流' => (float) ($totalRow->shipping_cost ?? 0),
            '广告' => (float) ($totalRow->ad_cost ?? 0),
            '其他' => (float) ($totalRow->other_cost ?? 0),
        ];

        // 广告费汇总：广告费以人民币计，直接累加
        $totalAd = round($costBreakdown['广告'], 2);
        $adShare = $totalRevenue > 0 ? round($totalAd / $totalRevenue * 100, 2) : 0;
        // ROAS = 营收 / 广告费（广告费为零时返回 null，页面显示 —）
        $roas = $totalAd > 0 ? round($totalRevenue / $totalAd, 2) : null;

        // 按平台
        $platformNames = Platform::pluck('name', 'id');
        $platformColors = Platform::pluck('color', 'id');
        $byPlatform = $base()
            ->selectRaw(
                'orders.platform_id,'
                ."COUNT(*) as order_count,"
                ."ROUND(SUM(({$netExpr}) * orders.exchange_rate), 2) as revenue,"
                ."ROUND(SUM(({$netExpr}) * orders.exchange_rate - {$costExpr}), 2) as profit"
            )
            ->groupBy('orders.platform_id')
            ->orderBy('orders.platform_id')
            ->get()
            ->map(fn ($r) => [
                'name' => $platformNames[$r->platform_id] ?? '未知平台',
                'color' => $platformColors[$r->platform_id] ?? '#999',
                'orders' => (int) $r->order_count,
                'revenue' => (float) $r->revenue,
                'profit' => (float) $r->profit,
                'margin' => (float) $r->revenue > 0 ? round((float) $r->profit / (float) $r->revenue * 100, 1) : 0,
            ])->values();

        // 按店铺
        $shopNames = Shop::pluck('display_name', 'id');
        $byShop = $base()
            ->selectRaw(
                'orders.shop_id,'
                ."COUNT(*) as order_count,"
                ."ROUND(SUM(({$netExpr}) * orders.exchange_rate), 2) as revenue,"
                ."ROUND(SUM(({$netExpr}) * orders.exchange_rate - {$costExpr}), 2) as profit"
            )
            ->groupBy('orders.shop_id')
            ->orderBy('orders.shop_id')
            ->get()
            ->map(fn ($r) => [
                'name' => $shopNames[$r->shop_id] ?? '未知店铺',
                'orders' => (int) $r->order_count,
                'revenue' => (float) $r->revenue,
                'profit' => (float) $r->profit,
                'margin' => (float) $r->revenue > 0 ? round((float) $r->profit / (float) $r->revenue * 100, 1) : 0,
            ])->values();

        // 按日
        $byDay = $base()
            ->selectRaw(
                "DATE(orders.created_at) as day,"
                ."ROUND(SUM(({$netExpr}) * orders.exchange_rate), 2) as revenue,"
                ."ROUND(SUM(({$netExpr}) * orders.exchange_rate - {$costExpr}), 2) as profit"
            )
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->map(fn ($r) => [
                'date' => Carbon::parse($r->day)->format('m-d'),
                'revenue' => (float) $r->revenue,
                'profit' => (float) $r->profit,
            ])->values();

        // 亏损订单 Top（限量 8 条，只取必要列）
        $lossRows = $base()
            ->select('orders.id', 'orders.order_no', 'orders.buyer_name', 'orders.status',
                'orders.created_at',
                DB::raw("ROUND(({$netExpr}) * orders.exchange_rate, 2) as revenue"),
                DB::raw("ROUND((({$netExpr}) * orders.exchange_rate) - {$costExpr}, 2) as profit"))
            ->having('profit', '<', 0)
            ->orderBy('profit')
            ->limit(8)
            ->get();
        $lossOrderIds = $lossRows->pluck('id')->all();
        $lossOrders = Order::with(['platform', 'shop'])->findMany($lossOrderIds)
            ->map(function (Order $o, $i) use ($lossRows) {
                return [
                    'order' => $o,
                    'profit' => [
                        'revenue' => (float) $lossRows[$i]->revenue,
                        'profit' => (float) $lossRows[$i]->profit,
                    ],
                ];
            })
            ->values();

        // SKU 毛利贡献 Top：明细表 GROUP BY sku
        $skuTop = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', \App\Enums\OrderStatus::revenueStatuses())
            ->whereBetween('orders.created_at', [Carbon::parse($from)->startOfDay(), Carbon::parse($to)->endOfDay()])
            ->selectRaw(
                'order_items.sku, MAX(order_items.product_name) as name,'
                .'SUM(order_items.quantity) as qty,'
                ."ROUND(SUM(order_items.line_total * orders.exchange_rate), 2) as revenue,"
                .'SUM(order_items.line_cost) as cost'
            )
            ->groupBy('order_items.sku')
            ->orderByDesc(DB::raw('revenue - cost'))
            ->limit(10)
            ->get()
            ->map(function ($s) {
                $s->profit = round((float) $s->revenue - (float) $s->cost, 2);
                $s->margin = (float) $s->revenue > 0
                    ? round($s->profit / (float) $s->revenue * 100, 1) : 0;

                return $s;
            })
            ->toArray();

        return view('reports.profit', compact(
            'from', 'to', 'totalRevenue', 'totalCost', 'totalProfit', 'margin',
            'totalAd', 'adShare', 'roas',
            'costBreakdown', 'byPlatform', 'byShop', 'byDay', 'lossOrders', 'skuTop'
        ) + ['orderCount' => (int) ($totalRow->order_count ?? 0)]);
    }

    /**
     * 财务报表：收支流水按月份 / 分类聚合，账户余额与预付款概览
     *
     * 口径说明：财务模块一律人民币（CNY）；
     * 收支流水与账户余额一一对应（写流水即改余额），期内净额 = 收入 − 支出。
     */
    public function finance(Request $request)
    {
        $from = $request->input('date_from', Carbon::now()->startOfMonth()->toDateString());
        $to = $request->input('date_to', Carbon::today()->toDateString());

        $flows = FinanceFlow::query()
            ->with('account')
            ->whereBetween('occurred_on', [$from, $to])
            ->orderByDesc('occurred_on')
            ->orderByDesc('id')
            ->get();

        $incomeFlows = $flows->where('direction', FinanceFlow::DIRECTION_INCOME);
        $expenseFlows = $flows->where('direction', FinanceFlow::DIRECTION_EXPENSE);
        $totalIncome = round($incomeFlows->sum('amount'), 2);
        $totalExpense = round($expenseFlows->sum('amount'), 2);
        $net = round($totalIncome - $totalExpense, 2);

        // ---- 按月聚合 ----
        $byMonth = [];
        $cursor = Carbon::parse($from)->startOfMonth();
        $endMonth = Carbon::parse($to)->startOfMonth();
        while ($cursor->lte($endMonth)) {
            $key = $cursor->format('Y-m');
            $rows = $flows->filter(fn (FinanceFlow $f) => $f->occurred_on?->format('Y-m') === $key);
            $byMonth[] = [
                'month' => $cursor->format('y年m月'),
                'income' => round($rows->where('direction', FinanceFlow::DIRECTION_INCOME)->sum('amount'), 2),
                'expense' => round($rows->where('direction', FinanceFlow::DIRECTION_EXPENSE)->sum('amount'), 2),
            ];
            $cursor->addMonth();
        }

        // ---- 分类汇总（收入 / 支出两套分类） ----
        $incomeCats = $this->categoryBreakdown($incomeFlows, FinanceFlow::categories(FinanceFlow::DIRECTION_INCOME), $totalIncome);
        $expenseCats = $this->categoryBreakdown($expenseFlows, FinanceFlow::categories(FinanceFlow::DIRECTION_EXPENSE), $totalExpense);

        // ---- 账户余额概览 ----
        $accounts = FinanceAccount::orderByDesc('is_active')->orderBy('id')->get();
        $activeBalance = round($accounts->where('is_active', true)->sum('balance'), 2);

        // ---- 预付款 / 预收款未核销 ----
        $prepayPending = FinancePrepayment::query()
            ->with('account')
            ->whereIn('status', [FinancePrepayment::STATUS_PENDING, FinancePrepayment::STATUS_PARTIAL])
            ->orderBy('occurred_on')
            ->get();
        $prepayOut = round($prepayPending->where('direction', FinancePrepayment::DIRECTION_OUT)->sum(fn ($p) => $p->remaining), 2);
        $prepayIn = round($prepayPending->where('direction', FinancePrepayment::DIRECTION_IN)->sum(fn ($p) => $p->remaining), 2);

        // ---- 往来余额：销售应收 + 采购应付 ----
        $receivable = round((float) SaleOrder::query()
            ->where('status', '!=', SaleOrder::STATUS_CANCELED)
            ->selectRaw('COALESCE(SUM(total_amount - paid_amount), 0) as v')
            ->value('v'), 2);

        return view('reports.finance', compact(
            'from', 'to', 'totalIncome', 'totalExpense', 'net',
            'byMonth', 'incomeCats', 'expenseCats',
            'accounts', 'activeBalance', 'prepayPending', 'prepayOut', 'prepayIn',
            'receivable', 'flows'
        ));
    }

    /**
     * 分类汇总：把流水集合按分类键聚合成 [{label, amount, share}]
     *
     * @param  \Illuminate\Support\Collection<int, FinanceFlow>  $flows
     * @param  array<string, string>  $categories
     * @return list<array{label: string, amount: float, share: float}>
     */
    private function categoryBreakdown($flows, array $categories, float $total): array
    {
        $rows = [];
        foreach ($categories as $key => $label) {
            $amount = round((float) $flows->where('category', $key)->sum('amount'), 2);
            $rows[] = [
                'label' => $label,
                'amount' => $amount,
                'share' => $total > 0 ? round($amount / $total * 100, 1) : 0.0,
            ];
        }

        return $rows;
    }

    /**
     * 经营报表：销售 / 采购 / 库存 / 零售多维分析
     *
     * 口径：人民币（CNY）；销售订单与采购单均排除已取消。
     */
    public function business(Request $request)
    {
        $from = $request->input('date_from', Carbon::now()->startOfMonth()->toDateString());
        $to = $request->input('date_to', Carbon::today()->toDateString());

        // ---- 销售分析 ----
        $saleOrders = SaleOrder::query()
            ->with('customer')
            ->whereBetween('order_date', [$from, $to])
            ->where('status', '!=', SaleOrder::STATUS_CANCELED)
            ->get();
        $saleTotal = round($saleOrders->sum('total_amount'), 2);
        $salePaid = round($saleOrders->sum('paid_amount'), 2);
        $saleReceivable = round($saleTotal - $salePaid, 2);

        $byCustomer = $saleOrders
            ->groupBy('customer_id')
            ->map(function ($rows) {
                return [
                    'name' => $rows->first()->customer?->name ?? '（未关联客户）',
                    'orders' => $rows->count(),
                    'total' => round($rows->sum('total_amount'), 2),
                    'paid' => round($rows->sum('paid_amount'), 2),
                ];
            })
            ->sortByDesc('total')
            ->take(10)
            ->values();

        // ---- 采购分析 ----
        $purchaseOrders = PurchaseOrder::query()
            ->with('supplier')
            ->whereBetween('order_date', [$from, $to])
            ->where('status', '!=', POStatus::Cancelled->value)
            ->get();
        $purchaseTotal = round($purchaseOrders->sum('total_amount'), 2);

        $bySupplier = $purchaseOrders
            ->groupBy('supplier_id')
            ->map(function ($rows) {
                return [
                    'name' => $rows->first()->supplier?->name ?? '（未关联供应商）',
                    'orders' => $rows->count(),
                    'total' => round($rows->sum('total_amount'), 2),
                    'received' => $rows->where('status', POStatus::Received)->count(),
                ];
            })
            ->sortByDesc('total')
            ->take(10)
            ->values();

        // ---- 按月销售 / 采购趋势 ----
        $saleByMonth = $this->monthlyTrend($saleOrders, 'order_date', 'total_amount', $from, $to);
        $purchaseByMonth = $this->monthlyTrend($purchaseOrders, 'order_date', 'total_amount', $from, $to);

        // ---- 库存分析 ----
        // 口径：products.stock 是全局总库存（StockService 唯一入口维护），
        // warehouse_stocks 是分仓明细；总价值按主表算，避免未分仓数据被漏计。
        $warehouseStocks = WarehouseStock::with(['warehouse', 'product'])->get();
        $stockQty = (int) Product::sum('stock');
        $stockValue = round((float) Product::query()
            ->selectRaw('COALESCE(SUM(stock * cost_price), 0) as v')
            ->value('v'), 2);
        $defaultSafety = max(0, (int) \App\Models\Setting::get('default_safety_stock', 0));
        $threshold = 'COALESCE(NULLIF(safety_stock, 0), ' . $defaultSafety . ')';
        $lowStockCount = Product::query()
            ->whereRaw($threshold . ' > 0')
            ->whereColumn('stock', '<=', \Illuminate\Support\Facades\DB::raw($threshold))
            ->count();
        $byWarehouse = $warehouseStocks
            ->groupBy('warehouse_id')
            ->map(function ($rows) {
                $value = $rows->sum(fn ($ws) => (float) $ws->stock * (float) $ws->product?->cost_price);

                return [
                    'name' => $rows->first()->warehouse?->name ?? '未分仓',
                    'skus' => $rows->count(),
                    'qty' => (int) $rows->sum('stock'),
                    'value' => round($value, 2),
                ];
            })
            ->sortByDesc('value')
            ->values();

        // ---- 零售概览 ----
        $retailSales = RetailSale::query()
            ->whereBetween('sold_at', [Carbon::parse($from)->startOfDay(), Carbon::parse($to)->endOfDay()])
            ->where('status', RetailSale::STATUS_COMPLETED)
            ->get();
        $retailAmount = round($retailSales->sum('total'), 2);
        $retailReturns = RetailReturn::query()
            ->whereBetween('created_at', [Carbon::parse($from)->startOfDay(), Carbon::parse($to)->endOfDay()])
            ->get();
        $memberCount = RetailMember::count();

        // ---- 基础资料规模 ----
        $counts = [
            'customers' => Customer::count(),
            'suppliers' => Supplier::count(),
            'products' => Product::count(),
            'users' => User::count(),
        ];

        return view('reports.business', compact(
            'from', 'to',
            'saleOrders', 'saleTotal', 'salePaid', 'saleReceivable', 'byCustomer',
            'purchaseOrders', 'purchaseTotal', 'bySupplier',
            'saleByMonth', 'purchaseByMonth',
            'stockQty', 'stockValue', 'lowStockCount', 'byWarehouse',
            'retailSales', 'retailAmount', 'retailReturns', 'memberCount', 'counts'
        ));
    }

    /**
     * 按月聚合任意模型的金额趋势
     *
     * @param  \Illuminate\Support\Collection<int, \Illuminate\Database\Eloquent\Model>  $rows
     * @return list<array{month: string, amount: float}>
     */
    private function monthlyTrend($rows, string $dateField, string $amountField, string $from, string $to): array
    {
        $trend = [];
        $cursor = Carbon::parse($from)->startOfMonth();
        $endMonth = Carbon::parse($to)->startOfMonth();
        while ($cursor->lte($endMonth)) {
            $key = $cursor->format('Y-m');
            $amount = $rows
                ->filter(fn ($row) => $row->{$dateField}?->format('Y-m') === $key)
                ->sum(fn ($row) => (float) $row->{$amountField});
            $trend[] = ['month' => $cursor->format('y年m月'), 'amount' => round($amount, 2)];
            $cursor->addMonth();
        }

        return $trend;
    }

    /**
     * 导出收支流水 CSV（带 BOM，Excel 打开不乱码）
     */
    public function financeExport(Request $request): StreamedResponse
    {
        $from = $request->input('date_from', Carbon::now()->startOfMonth()->toDateString());
        $to = $request->input('date_to', Carbon::today()->toDateString());

        $flows = FinanceFlow::query()
            ->with('account')
            ->whereBetween('occurred_on', [$from, $to])
            ->orderBy('occurred_on')
            ->orderBy('id')
            ->get();

        $filename = "晨雨ERP-finance-{$from}-{$to}.csv";

        return response()->streamDownload(function () use ($flows) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM

            fputcsv($handle, ['流水号', '发生日期', '方向', '分类', '账户', '金额(CNY)', '备注']);

            foreach ($flows as $flow) {
                fputcsv($handle, [
                    $flow->flow_no,
                    $flow->occurred_on?->format('Y-m-d'),
                    FinanceFlow::directionLabel($flow->direction),
                    FinanceFlow::categoryLabel($flow->category),
                    $flow->account?->name,
                    $flow->amount,
                    $flow->remark,
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * 导出订单利润明细 CSV（带 BOM，Excel 打开不乱码）
     */
    public function export(Request $request): StreamedResponse|\Illuminate\Http\JsonResponse
    {
        $from = $request->input('date_from', Carbon::now()->startOfMonth()->toDateString());
        $to = $request->input('date_to', Carbon::today()->toDateString());

        $count = Order::query()
            ->whereBetween('created_at', [Carbon::parse($from)->startOfDay(), Carbon::parse($to)->endOfDay()])
            ->count();

        // 大数据量走异步队列：派发 Job 生成文件，避免长请求阻塞 Web 进程
        $threshold = (int) config('report.async_export_threshold', 5000);
        if ($count > $threshold) {
            $job = \App\Jobs\ReportExportJob::dispatch($from, $to, $request->user()?->id ?? 0);

            return response()->json([
                'message' => "区间内 {$count} 单，超过同步导出阈值（{$threshold}），已提交异步导出任务",
                'job_id' => $job->getJobId(),
                'downloadable_after' => '任务完成后在「报表 → 导出记录」下载',
            ], 202);
        }

        $orders = Order::query()
            ->with(['platform', 'shop'])
            ->withAggregates()
            ->whereBetween('created_at', [Carbon::parse($from)->startOfDay(), Carbon::parse($to)->endOfDay()])
            ->orderBy('created_at')
            ->get();

        $filename = "晨雨ERP-profit-{$from}-{$to}.csv";

        return response()->streamDownload(function () use ($orders) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM

            fputcsv($handle, [
                '订单号', '下单时间', '平台', '店铺', '状态',
                '营收(CNY)', '商品成本(CNY)', '物流(CNY)', '广告(CNY)', '其他(CNY)', '毛利(CNY)', '毛利率(%)',
            ]);

            foreach ($orders as $order) {
                $p = $order->profit();
                fputcsv($handle, [
                    $order->order_no,
                    $order->created_at?->format('Y-m-d H:i'),
                    $order->platform?->name,
                    $order->shop?->name,
                    $order->status->label(),
                    $p['revenue'],
                    $p['product_cost'],
                    (float) $order->shipping_cost,
                    (float) $order->ad_cost,
                    (float) $order->other_cost,
                    $p['profit'],
                    $p['margin'],
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
