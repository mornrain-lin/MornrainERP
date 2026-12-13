<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Support\ProfitCalculator;
use Illuminate\Http\Request;

/** 订单只读接口（含利润核算，口径与 Web 端一致） */
class ApiOrderController extends Controller
{
    public function index(Request $request)
    {
        $perPage = min(max((int) $request->input('per_page', 20), 1), 100);

        $orders = Order::query()
            ->with(['platform', 'shop'])
            ->withSum('items as product_cost', 'line_cost')
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->orderByDesc('id')
            ->paginate($perPage);

        $items = $orders->getCollection()->map(function (Order $o) {
            $p = ProfitCalculator::fromOrder($o, (float) $o->product_cost);

            return [
                'id' => $o->id,
                'order_no' => $o->order_no,
                'status' => $o->status,
                'platform' => $o->platform?->name,
                'shop' => $o->shop?->display_name,
                'revenue' => $p['revenue'],
                'cost' => $p['cost'],
                'profit' => $p['profit'],
                'margin' => $p['margin'],
                'created_at' => $o->created_at?->toDateTimeString(),
            ];
        });

        return response()->json([
            'data' => $items->values(),
            'meta' => ['total' => $orders->total(), 'per_page' => $perPage],
        ]);
    }

    public function show(Order $order)
    {
        $order->load(['platform', 'shop', 'items.product']);
        $p = ProfitCalculator::fromOrder($order);

        return response()->json([
            'data' => [
                'id' => $order->id,
                'order_no' => $order->order_no,
                'status' => $order->status,
                'platform' => $order->platform?->name,
                'shop' => $order->shop?->display_name,
                'buyer' => $order->buyer_name,
                'currency' => $order->currency,
                'exchange_rate' => (float) $order->exchange_rate,
                'revenue' => $p['revenue'],
                'cost' => $p['cost'],
                'profit' => $p['profit'],
                'margin' => $p['margin'],
                'items' => $order->items->map(fn ($it) => [
                    'sku' => $it->sku,
                    'product_name' => $it->product_name,
                    'quantity' => $it->quantity,
                    'line_total' => (float) $it->line_total,
                    'line_cost' => (float) $it->line_cost,
                ])->values(),
                'created_at' => $order->created_at?->toDateTimeString(),
            ],
        ]);
    }
}
