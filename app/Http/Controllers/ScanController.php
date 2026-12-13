<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\Inventory\StockService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * 移动端扫码接口（手持终端 / PDA / 手机浏览器）
 *
 *  - GET  /api/scan/lookup/{sku}   扫码解析：SKU → 商品 + 库存
 *  - POST /api/scan/stock          扫码出入库：sku + 数量 + 方向，经 StockService 唯一入口
 *  - GET  /api/scan/movements      最近出入库流水（扫码复核）
 */
class ScanController extends Controller
{
    public function __construct(private StockService $stock) {}

    public function lookup(string $sku): JsonResponse
    {
        $product = Product::where('sku', $sku)->first();

        if (! $product) {
            return response()->json(['ok' => false, 'message' => 'SKU 不存在：'.$sku], 404);
        }

        return response()->json([
            'ok' => true,
            'product' => [
                'id' => $product->id,
                'sku' => $product->sku,
                'name' => $product->name,
                'stock' => (int) $product->stock,
                'safety_stock' => (int) $product->safety_stock,
            ],
        ]);
    }

    public function stock(Request $request): JsonResponse
    {
        $data = $request->validate([
            'sku' => 'required|string|max:64',
            'quantity' => 'required|integer|not_in:0',
            'direction' => 'required|in:in,out',
            'warehouse' => 'nullable|string|max:64',
            'remark' => 'nullable|string|max:255',
        ]);

        $product = Product::where('sku', $data['sku'])->first();
        if (! $product) {
            return response()->json(['ok' => false, 'message' => 'SKU 不存在'], 404);
        }
        if ($data['direction'] === 'out' && (int) $product->stock < abs((int) $data['quantity'])) {
            return response()->json([
                'ok' => false,
                'message' => '库存不足：当前 '.$product->stock.'，请求出库 '.abs((int) $data['quantity']),
            ], 422);
        }

        $movement = $this->stock->adjust(
            $product,
            $data['direction'] === 'in' ? (int) $data['quantity'] : -(int) $data['quantity'],
            $data['direction'] === 'in' ? 'scan_in' : 'scan_out',
            $request->string('remark'),
            null,
            $request->user()?->id,
        );

        return response()->json([
            'ok' => true,
            'movement_no' => $movement->id,
            'balance_after' => (int) $movement->balance_after,
            'message' => ($data['direction'] === 'in' ? '入库 ' : '出库 ').abs((int) $data['quantity']).'，余 '.$movement->balance_after,
        ]);
    }

    public function movements(): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'movements' => \App\Models\StockMovement::latest()->limit(30)->get()
                ->map(fn ($m) => [
                    'id' => $m->id,
                    'sku' => $m->product->sku,
                    'type' => $m->type,
                    'quantity' => (int) $m->quantity,
                    'balance_after' => (int) $m->balance_after,
                    'remark' => $m->remark,
                    'created_at' => $m->created_at?->toDateTimeString(),
                ]),
        ]);
    }
}
