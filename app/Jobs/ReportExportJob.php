<?php

namespace App\Jobs;

use App\Models\Order;
use App\Support\ProfitCalculator;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

/**
 * 大促量级订单利润明细 CSV 异步导出
 *
 * 订单量超过阈值（config/report.php async_export_threshold）时由
 * ReportController::export 派发到队列，生成文件落 storage/app/exports，
 * 完成后通过系统通知 / 下载链接取回，避免长请求阻塞 Web 进程。
 */
class ReportExportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 300;

    public function __construct(
        public readonly string $from,
        public readonly string $to,
        public readonly int $userId,
    ) {
    }

    public function handle(): string
    {
        $orders = Order::query()
            ->with(['platform', 'shop'])
            ->withSum('items as product_cost', 'line_cost')
            ->whereBetween('created_at', [
                Carbon::parse($this->from)->startOfDay(),
                Carbon::parse($this->to)->endOfDay(),
            ])
            ->orderBy('created_at')
            ->get();

        $filename = 'profit-'.now()->format('Ymd-His').'.csv';
        $disk = Storage::disk('exports');

        $disk->put($filename, $this->csv($orders));

        return $filename;
    }

    private function csv($orders): string
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM

        fputcsv($handle, [
            '订单号', '下单时间', '平台', '店铺', '状态',
            '营收(CNY)', '商品成本(CNY)', '物流(CNY)', '广告(CNY)', '其他(CNY)', '毛利(CNY)', '毛利率(%)',
        ]);

        foreach ($orders as $order) {
            $p = ProfitCalculator::fromOrder($order, (float) $order->product_cost);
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

        rewind($handle);

        return stream_get_contents($handle);
    }
}
