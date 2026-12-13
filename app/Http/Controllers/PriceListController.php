<?php

namespace App\Http\Controllers;

use App\Models\CustomerPriceItem;
use App\Services\Sales\PriceListService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * 客户价格清单（阶梯价）
 */
class PriceListController extends Controller
{
    public function __construct(private PriceListService $prices) {}

    public function index(Request $request): View
    {
        $customerId = $request->query('customer_id');
        $customers = \App\Models\Customer::where('is_active', true)->orderBy('name')->get();

        return view('price_list.index', [
            'customers' => $customers,
            'customer_id' => $customerId,
            'groups' => $customerId ? $this->prices->listForCustomer((int) $customerId) : collect(),
        ]);
    }

    /** 试算：数量 → 命中阶梯价 */
    public function resolve(Request $request): View
    {
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'product_id' => ['required', 'exists:products,id'],
            'qty' => ['required', 'numeric', 'min:0.01'],
        ]);
        $price = $this->prices->resolvePrice((float) $data['qty'], (int) $data['customer_id'], (int) $data['product_id']);

        return view('price_list.resolve', ['data' => $data, 'price' => $price]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'product_id' => ['required', 'exists:products,id'],
            'min_qty' => ['required', 'numeric', 'min:0'],
            'price' => ['required', 'numeric', 'min:0'],
            'valid_from' => ['nullable', 'date'],
            'valid_to' => ['nullable', 'date', 'after_or_equal:valid_from'],
        ]);
        $this->prices->upsertTier(
            (int) $data['customer_id'], (int) $data['product_id'],
            (float) $data['min_qty'], (float) $data['price'],
            ['valid_from' => $data['valid_from'] ?? null, 'valid_to' => $data['valid_to'] ?? null],
        );

        return back()->with('success', '阶梯价已保存');
    }

    public function toggle(CustomerPriceItem $tier): RedirectResponse
    {
        $tier->update(['is_active' => ! $tier->is_active]);

        return back()->with('success', $tier->is_active ? '阶梯价已启用' : '阶梯价已停用');
    }
}
