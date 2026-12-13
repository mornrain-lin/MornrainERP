<?php

namespace App\Http\Controllers;

use App\Models\GlAccount;
use App\Models\Voucher;
use App\Services\Finance\AccountingService;
use Illuminate\Http\Request;

/** 会计凭证与总账（凭证过账驱动科目余额，试算平衡校验） */
class AccountingController extends Controller
{
    public function __construct(private AccountingService $accounting) {}

    public function index(Request $request)
    {
        $period = $request->string('period', now()->format('Y-m'));
        $accounts = GlAccount::orderBy('code')->get();

        return view('accounting.index', [
            'trial' => $this->accounting->trialBalance($period),
            'accounts' => $accounts,
            'period' => $period,
            'vouchers' => Voucher::with('lines.account')->latest()->limit(20)->get(),
        ]);
    }

    public function accounts()
    {
        return view('accounting.accounts', ['accounts' => GlAccount::orderBy('code')->get()]);
    }

    public function accountStore(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|max:16|unique:gl_accounts,code',
            'name' => 'required|string|max:64',
            'category' => 'required|in:asset,liability,equity,cost,profit_loss',
            'direction' => 'required|in:debit,credit',
            'beginning_balance' => 'nullable|numeric|min:0',
            'opened_on' => 'nullable|date',
        ]);

        GlAccount::create($data);

        return back()->with('ok', '科目已创建');
    }

    public function voucherCreate(Request $request)
    {
        $data = $request->validate([
            'voucher_date' => 'required|date',
            'word' => 'required|in:记,收,付,转',
            'note' => 'nullable|string|max:255',
            'attachment_count' => 'nullable|string|max:8',
        ]);
        $lines = $request->validate([
            'lines' => 'required|array|min:2',
            'lines.*.account_id' => 'required|integer|exists:gl_accounts,id',
            'lines.*.debit' => 'required|numeric|gte:0',
            'lines.*.credit' => 'required|numeric|gte:0',
            'lines.*.summary' => 'required|string|max:255',
            'lines.*.auxiliary' => 'nullable|string|max:64',
        ]);

        $voucher = $this->accounting->createVoucher($data, $lines);

        return back()->with('ok', '草稿凭证 '.$voucher->voucher_no.' 已创建');
    }

    public function voucherPost(Request $request, Voucher $voucher)
    {
        $this->accounting->post($voucher, $request->user()?->id ?? 0);

        return back()->with('ok', $voucher->voucher_no.' 已过账');
    }

    public function voucherVoid(Request $request, Voucher $voucher)
    {
        $this->accounting->void($voucher, $request->user()?->id ?? 0, $request->string('note'));

        return back()->with('ok', $voucher->voucher_no.' 已作废');
    }

    public function closePeriod(Request $request)
    {
        $period = $request->validate(['period' => 'required|date_format:Y-m'])['period'];
        $n = $this->accounting->closePeriod($period);

        return back()->with('ok', "期间 {$period} 已结账（{$n} 个科目）");
    }
}
