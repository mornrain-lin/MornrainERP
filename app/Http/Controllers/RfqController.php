<?php

namespace App\Http\Controllers;

use App\Models\SupplierRfq;
use App\Services\Purchasing\RfqService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * 询价比价（供应商 RFQ → 比价 → 定标）
 */
class RfqController extends Controller
{
    public function __construct(private RfqService $rfq) {}

    public function index(): View
    {
        return view('rfq.index', [
            'rfqs' => SupplierRfq::with(['supplier', 'items.product'])
                ->whereIn('status', [SupplierRfq::STATUS_OPEN, SupplierRfq::STATUS_COMPARED])
                ->orderByDesc('id')->limit(50)->get(),
            'all' => SupplierRfq::with('supplier')->orderByDesc('id')->limit(50)->get(),
        ]);
    }

    public function create(): View
    {
        return view('rfq.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'title' => ['required', 'string', 'max:120'],
            'expected_total' => ['nullable', 'numeric', 'min:0'],
            'remark' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.qty' => ['required', 'numeric', 'min:0.01'],
            'items.*.quoted_price' => ['required', 'numeric', 'min:0'],
            'items.*.delivery_days' => ['nullable', 'string', 'max:10'],
        ]);

        $rfq = $this->rfq->createRfq($data, auth()->id());

        return redirect()->route('rfq.show', $rfq)->with('success', '询价单已建立');
    }

    public function show(SupplierRfq $rfq): View
    {
        return view('rfq.show', [
            'rfq' => $rfq->load(['items.product', 'supplier']),
        ]);
    }

    /** 比价视图：同题各供应商报价对照 */
    public function compare(Request $request): View
    {
        $ids = $request->query('ids', '');
        $rfqs = collect();
        foreach (explode(',', $ids) as $id) {
            if ($id = trim($id)) {
                $rfqs->push(SupplierRfq::with(['items.product', 'supplier'])->find($id));
            }
        }
        $rows = $this->rfq->compare($rfqs->filter());

        return view('rfq.compare', ['rows' => $rows]);
    }

    /** 定标 */
    public function award(SupplierRfq $rfq): RedirectResponse
    {
        $this->rfq->award($rfq, auth()->id());

        return redirect()->route('rfq.show', $rfq)->with('success', '已定标：'.$rfq->supplier->name);
    }
}
