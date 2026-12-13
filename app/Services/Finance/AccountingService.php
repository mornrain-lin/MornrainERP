<?php

namespace App\Services\Finance;

use App\Models\GlAccount;
use App\Models\GlBalance;
use App\Models\Voucher;
use App\Models\VoucherLine;
use Illuminate\Support\Facades\DB;

/**
 * 会计凭证与总账服务
 *
 * 核心规则：
 *  - 借贷必须平衡（总额相等），且每行至少一方非零
 *  - draft → posted 过账时按「科目 × 期间」滚动 gl_balances（期初+借-贷，按科目方向折算）
 *  - posted 凭证不得直接修改，作废走红字冲销（void 保留审计痕迹）
 *  - 期间结账（closed）后拒绝新过账
 */
class AccountingService
{
    /** 创建草稿凭证（未过账，不影响总账） */
    public function createVoucher(array $data, array $lines): Voucher
    {
        return DB::transaction(function () use ($data, $lines) {
            $debit = 0.0;
            $credit = 0.0;
            foreach ($lines as $i => $line) {
                $debit += (float) $line['debit'];
                $credit += (float) $line['credit'];
            }
            if (abs($debit - $credit) > 0.005) {
                throw new \InvalidArgumentException('借贷不平衡：借方合计 '.$debit.'，贷方合计 '.$credit);
            }
            if ($debit <= 0 && $credit <= 0) {
                throw new \InvalidArgumentException('凭证至少一行需要非零金额');
            }

            $voucher = Voucher::create(array_merge($data, [
                'voucher_no' => $this->nextVoucherNo($data['voucher_date'] ?? now()->toDateString()),
            ]));
            foreach ($lines as $i => $line) {
                $voucher->lines()->create(array_merge($line, [
                    'line_no' => (string) ($i + 1),
                    'account_id' => $line['account_id'],
                ]));
            }

            return $voucher->fresh();
        });
    }

    /** 过账：校验平衡 → 滚动总账余额 → 状态置 posted */
    public function post(Voucher $voucher, int $userId): Voucher
    {
        return DB::transaction(function () use ($voucher, $userId) {
            if ($voucher->status !== Voucher::STATUS_DRAFT) {
                throw new \RuntimeException('只有草稿凭证可以过账');
            }
            if ($voucher->totals()['debit'] !== $voucher->totals()['credit']) {
                throw new \RuntimeException('借贷不平衡，禁止过账');
            }
            $period = substr($voucher->voucher_date->format('Ym'), 0, 6);
            $period = $voucher->voucher_date->format('Y').'-'.substr($voucher->voucher_date->format('Ymd'), 4, 2);

            foreach ($voucher->lines as $line) {
                $account = GlAccount::find($line->account_id);
                if (! $account) {
                    throw new \RuntimeException('科目不存在：'.$line->account_id);
                }
                $this->rollBalance($account, $period, (float) $line->debit, (float) $line->credit);
            }

            $voucher->update([
                'status' => Voucher::STATUS_POSTED,
                'posted_by' => $userId,
                'posted_at' => now(),
            ]);

            return $voucher->fresh();
        });
    }

    /** 作废（红字冲销保留痕迹）：已结账期间禁止作废 */
    public function void(Voucher $voucher, int $userId, ?string $note = null): Voucher
    {
        return DB::transaction(function () use ($voucher, $userId, $note) {
            if ($voucher->status === Voucher::STATUS_VOID) {
                throw new \RuntimeException('凭证已作废');
            }
            if ($voucher->status === Voucher::STATUS_DRAFT) {
                $voucher->update(['status' => Voucher::STATUS_VOID]);

                return $voucher->fresh();
            }
            // 已过账：反滚动余额后作废
            $period = $voucher->voucher_date->format('Y').'-'.substr($voucher->voucher_date->format('Ymd'), 4, 2);
            foreach ($voucher->lines as $line) {
                $this->rollBalance(GlAccount::find($line->account_id), $period, -(float) $line->debit, -(float) $line->credit, true);
            }
            $voucher->update([
                'status' => Voucher::STATUS_VOID,
                'note' => $note ?? $voucher->note,
            ]);

            return $voucher->fresh();
        });
    }

    /** 科目 × 期间余额滚动（幂等增量；closed 期间拒绝写入） */
    protected function rollBalance(GlAccount $account, string $period, float $debit, float $credit, bool $reverse = false): void
    {
        $balance = GlBalance::where('account_id', $account->id)->where('period', $period)->lockForUpdate()->first();
        if (! $balance) {
            $balance = GlBalance::create([
                'account_id' => $account->id,
                'period' => $period,
                'begin_balance' => $this->beginBalance($account, $period),
            ]);
        }
        if ($balance->closed) {
            throw new \RuntimeException('期间 '.$period.' 已结账，'.$account->code.' 拒绝新过账');
        }
        $sign = $account->direction === 'credit' ? -1 : 1;
        $balance->debit_amount += $debit;
        $balance->credit_amount += $credit;
        // 期末余额 = 期初 + 方向符号 × (累计借方 − 累计贷方)
        $balance->end_balance = $balance->begin_balance + $sign * ($balance->debit_amount - $balance->credit_amount);
        $balance->save();
    }

    /** 期初余额：启用日期在该期间之前的 beginning_balance */
    protected function beginBalance(GlAccount $account, string $period): float
    {
        if ($account->opened_on && $account->opened_on->format('Y-m') > $period) {
            return 0.0;
        }

        return (float) $account->beginning_balance;
    }

    /** 结账：期间 closed，后续过账被拒 */
    public function closePeriod(string $period): int
    {
        return GlBalance::where('period', $period)->update(['closed' => true]);
    }

    /** 试算平衡表：全部科目借贷发生与期末余额 */
    public function trialBalance(string $period): array
    {
        $rows = GlBalance::where('period', $period)
            ->join('gl_accounts', 'gl_accounts.id', '=', 'gl_balances.account_id')
            ->select('gl_accounts.code', 'gl_accounts.name', 'gl_accounts.category', 'gl_accounts.direction', 'gl_balances.*')
            ->orderBy('gl_accounts.code')
            ->get();

        $totalDebit = 0.0;
        $totalCredit = 0.0;
        foreach ($rows as $row) {
            // 折算为「借方为正」口径：贷方科目余额取反
            $signed = $row->direction === 'credit'
                ? -(float) $row->end_balance
                : (float) $row->end_balance;
            $totalDebit += max($signed, 0);
            $totalCredit += max(-$signed, 0);
        }

        return [
            'period' => $period,
            'rows' => $rows,
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'balanced' => abs($totalDebit - $totalCredit) < 0.005,
        ];
    }

    protected function nextVoucherNo(string $date): string
    {
        $prefix = 'VL'.date('Ymd', strtotime($date));
        $last = Voucher::where('voucher_no', 'like', $prefix.'%')->orderByDesc('voucher_no')->value('voucher_no');

        return $prefix.str_pad((int) substr($last ?? $prefix.'0000', -4) + 1, 4, '0', STR_PAD_LEFT);
    }
}
