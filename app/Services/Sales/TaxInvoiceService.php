<?php

namespace App\Services\Sales;

use App\Models\TaxInvoice;
use Illuminate\Support\Facades\DB;

/**
 * 税务发票服务：开具（自动算税额）/ 作废 / 汇总
 */
class TaxInvoiceService
{
    public function issue(array $data, int $issuedBy): TaxInvoice
    {
        $amount = (float) $data['amount'];
        $rate = (float) $data['tax_rate'];
        $tax = round($amount * $rate / 100, 2);

        return DB::transaction(function () use ($data, $issuedBy, $amount, $rate, $tax) {
            $invoice = TaxInvoice::create(array_merge($data, [
                'invoice_no' => $this->nextNo(),
                'tax_amount' => $tax,
                'total' => $amount + $tax,
                'status' => TaxInvoice::STATUS_ISSUED,
                'issued_by' => $issuedBy,
            ]));

            return $invoice;
        });
    }

    public function void(TaxInvoice $invoice, ?string $note = null): TaxInvoice
    {
        if ($invoice->status === TaxInvoice::STATUS_VOID) {
            throw new \RuntimeException('发票已作废');
        }
        $invoice->update(['status' => TaxInvoice::STATUS_VOID, 'note' => $note ?? $invoice->note]);

        return $invoice;
    }

    /** 税额合计（按月，供申报核对） */
    public function taxSummary(string $period): array
    {
        $rows = TaxInvoice::where('status', TaxInvoice::STATUS_ISSUED)
            ->whereRaw('strftime("%Y-%m", issue_date) = ?', [$period])
            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(amount),0) as amount, COALESCE(SUM(tax_amount),0) as tax, COALESCE(SUM(total),0) as total')
            ->first();

        return [
            'period' => $period,
            'count' => (int) $rows->cnt,
            'amount' => (float) $rows->amount,
            'tax' => (float) $rows->tax,
            'total' => (float) $rows->total,
        ];
    }

    protected function nextNo(): string
    {
        $last = TaxInvoice::orderByDesc('invoice_no')->value('invoice_no');

        return 'IN'.date('Ymd').str_pad((int) substr($last ?? 'IN'.date('Ymd').'0000', -4) + 1, 4, '0', STR_PAD_LEFT);
    }
}
