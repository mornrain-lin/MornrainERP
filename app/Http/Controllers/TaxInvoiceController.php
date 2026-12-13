<?php

namespace App\Http\Controllers;

use App\Models\TaxInvoice;
use App\Services\Sales\TaxInvoiceService;
use Illuminate\Http\Request;

/** 税务发票台账（销项开具 / 作废 / 月度税额汇总） */
class TaxInvoiceController extends Controller
{
    public function __construct(private TaxInvoiceService $invoices) {}

    public function index(Request $request)
    {
        $period = $request->string('period', now()->format('Y-m'));

        return view('tax_invoices.index', [
            'invoices' => TaxInvoice::latest()->limit(50)->get(),
            'summary' => $this->invoices->taxSummary($period),
            'period' => $period,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'buyer_name' => 'required|string|max:160',
            'buyer_tax_no' => 'nullable|string|max:32',
            'buyer_id' => 'nullable|integer|exists:customers,id',
            'issue_date' => 'required|date',
            'amount' => 'required|numeric|gt:0',
            'tax_rate' => 'required|numeric|gte:0',
            'invoice_type' => 'required|in:output,input',
            'invoice_category' => 'nullable|string|max:16',
            'related_order_id' => 'nullable|integer',
            'note' => 'nullable|string|max:255',
        ]);

        $invoice = $this->invoices->issue($data, $request->user()?->id ?? 0);

        return back()->with('ok', '发票已开具：'.$invoice->invoice_no.'（价税合计 '.$invoice->total.'）');
    }

    public function void(Request $request, TaxInvoice $invoice)
    {
        $this->invoices->void($invoice, $request->string('note'));

        return back()->with('ok', $invoice->invoice_no.' 已作废');
    }
}
