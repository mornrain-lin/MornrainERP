<?php

namespace App\Http\Controllers;

use App\Models\BatchLot;
use App\Services\Inventory\BatchService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * 批次追溯 / FEFO 发料（SAP MM 批次管理）
 */
class BatchController extends Controller
{
    public function __construct(private BatchService $service) {}

    public function index(Request $request): View
    {
        return view('batch.index', [
            'lots' => $this->service->lots($request->query('status', '')),
            'status' => $request->query('status', ''),
        ]);
    }

    public function create(): View
    {
        return view('batch.create', [
            'products' => \App\Models\Product::orderBy('name')->get(),
            'suppliers' => \App\Models\Supplier::orderBy('name')->get(),
            'purchaseOrders' => \App\Models\PurchaseOrder::orderByDesc('created_at')->limit(50)->get(),
            'warehouses' => \App\Models\Warehouse::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): \Illuminate\Http\RedirectResponse
    {
        $data = $request->validate([
            'batch_no' => ['required', 'string', 'max:64'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'purchase_order_id' => ['nullable', 'integer', 'exists:purchase_orders,id'],
            'warehouse_id' => ['nullable', 'integer', 'exists:warehouses,id'],
            'received_qty' => ['required', 'integer', 'min:1'],
            'production_date' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date', 'after_or_equal:production_date'],
            'remark' => ['nullable', 'string', 'max:500'],
        ]);

        $this->service->receive($data, $request->user()?->id);

        return redirect()->route('batches.index')->with('status', '批次已入库');
    }

    /** FEFO 发料 */
    public function issue(Request $request): \Illuminate\Http\RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'qty' => ['required', 'integer', 'min:1'],
            'warehouse_id' => ['nullable', 'integer', 'exists:warehouses,id'],
        ]);

        try {
            $this->service->issue(
                (int) $data['product_id'],
                (int) $data['qty'],
                null,
                $data['warehouse_id'] ?? null,
                $request->user()?->id,
            );
        } catch (\RuntimeException $e) {
            return back()->withErrors($e->getMessage());
        }

        return redirect()->route('batches.index')->with('status', 'FEFO 发料完成');
    }

    /** 批次追溯 */
    public function trace(BatchLot $batch): View
    {
        return view('batch.trace', $this->service->trace($batch));
    }

    /** 效期巡检 */
    public function expireScan(): \Illuminate\Http\RedirectResponse
    {
        $affected = $this->service->expireScan();

        return redirect()->route('batches.index')->with('status', "效期巡检完成，过期批次 {$affected} 个");
    }
}
