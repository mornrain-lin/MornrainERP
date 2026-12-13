<?php

namespace Tests\Feature;

use App\Models\TaxInvoice;
use App\Services\Sales\TaxInvoiceService;
use Tests\TestCase;

/**
 * 税务发票回归测试：税额计算、开具、作废、月度汇总
 */
class TaxInvoiceTest extends TestCase
{
    private TaxInvoiceService $invoices;

    protected function setUp(): void
    {
        parent::setUp();
        $this->invoices = app(TaxInvoiceService::class);
        TaxInvoice::query()->delete();
    }

    public function test_issue_computes_tax_and_total(): void
    {
        $invoice = $this->invoices->issue([
            'buyer_name' => '测试购方',
            'issue_date' => now()->toDateString(),
            'amount' => 1000,
            'tax_rate' => 13,
            'invoice_type' => 'output',
        ], 1);

        $this->assertEquals(130.0, (float) $invoice->tax_amount, '税额 = 1000 × 13%');
        $this->assertEquals(1130.0, (float) $invoice->total, '价税合计 = 1130');
        $this->assertSame(TaxInvoice::STATUS_ISSUED, $invoice->status);
        $this->assertStringStartsWith('IN', $invoice->invoice_no);
    }

    public function test_void_removes_from_tax_summary(): void
    {
        $invoice = $this->invoices->issue([
            'buyer_name' => '作废测试',
            'issue_date' => now()->toDateString(),
            'amount' => 500,
            'tax_rate' => 6,
            'invoice_type' => 'output',
        ], 1);
        $period = now()->format('Y-m');

        $this->assertEquals(30.0, (float) $this->invoices->taxSummary($period)['tax']);

        $this->invoices->void($invoice, '开具有误');

        $summary = $this->invoices->taxSummary($period);
        $this->assertEquals(0, $summary['count'], '作废发票不计入汇总');
        $this->assertEquals(0.0, $summary['tax']);
    }

    public function test_double_void_is_rejected(): void
    {
        $invoice = $this->invoices->issue([
            'buyer_name' => '重复作废',
            'issue_date' => now()->toDateString(),
            'amount' => 100,
            'tax_rate' => 13,
            'invoice_type' => 'output',
        ], 1);

        $this->invoices->void($invoice);

        $this->expectException(\RuntimeException::class);
        $this->invoices->void($invoice);
    }
}
