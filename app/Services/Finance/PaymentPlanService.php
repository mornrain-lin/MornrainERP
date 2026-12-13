<?php

namespace App\Services\Finance;

use App\Models\PaymentSchedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * 付款计划 / 现金流预测（SAP FI 资金管理口径）
 *
 *  - 排期：按应清日聚合 planned 排期 → 未来 N 天现金流预测
 *  - 逾期：planned 且 due_date < today 自动视为逾期（视图层标记）
 *  - 结清：paid 落 settled_at；取消不可回改
 */
class PaymentPlanService
{
    public function createSchedule(array $data, ?int $userId = null): PaymentSchedule
    {
        return DB::transaction(function () use ($data, $userId) {
            $schedule = PaymentSchedule::create([
                'schedule_no' => $this->nextScheduleNo(),
                'counterparty_type' => $data['counterparty_type'],
                'counterparty_id' => $data['counterparty_type'] === 'supplier'
                    ? ($data['counterparty_id'] ?? null) : null,
                'customer_id' => $data['customer_id'] ?? null,
                'reference_no' => $data['reference_no'] ?? null,
                'direction' => $data['direction'],
                'amount' => $data['amount'],
                'due_date' => $data['due_date'],
                'status' => PaymentSchedule::STATUS_PLANNED,
                'user_id' => $userId,
                'remark' => $data['remark'] ?? null,
            ]);

            return $schedule->fresh(['supplier', 'customer']);
        });
    }

    /** 结清（付款/收款完成） */
    public function settle(PaymentSchedule $schedule): PaymentSchedule
    {
        if ($schedule->status === PaymentSchedule::STATUS_PAID) {
            return $schedule;
        }
        $schedule->update([
            'status' => PaymentSchedule::STATUS_PAID,
            'settled_at' => now(),
        ]);

        return $schedule->fresh(['supplier', 'customer']);
    }

    /** 取消排期 */
    public function cancel(PaymentSchedule $schedule): PaymentSchedule
    {
        if ($schedule->status === PaymentSchedule::STATUS_PAID) {
            throw new \RuntimeException('已结清排期不可取消');
        }
        $schedule->update(['status' => PaymentSchedule::STATUS_CANCELLED]);

        return $schedule->fresh(['supplier', 'customer']);
    }

    /**
     * 未来 N 天现金流预测：pay 为流出、collect 为流入，按应清日聚合
     *
     * @return array{from: string, to: string, inflow: float, outflow: float, net: float, by_day: array}
     */
    public function forecast(int $days = 30): array
    {
        $from = Carbon::today();
        $to = Carbon::today()->addDays($days);

        $schedules = PaymentSchedule::query()
            ->where('status', PaymentSchedule::STATUS_PLANNED)
            ->whereBetween('due_date', [$from, $to])
            ->get();

        $byDay = [];
        $inflow = 0.0;
        $outflow = 0.0;
        foreach ($schedules as $s) {
            $key = $s->due_date->toDateString();
            if (! isset($byDay[$key])) {
                $byDay[$key] = ['inflow' => 0.0, 'outflow' => 0.0];
            }
            if ($s->direction === PaymentSchedule::DIRECTION_COLLECT) {
                $byDay[$key]['inflow'] += (float) $s->amount;
                $inflow += (float) $s->amount;
            } else {
                $byDay[$key]['outflow'] += (float) $s->amount;
                $outflow += (float) $s->amount;
            }
        }
        ksort($byDay);

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'inflow' => round($inflow, 2),
            'outflow' => round($outflow, 2),
            'net' => round($inflow - $outflow, 2),
            'by_day' => $byDay,
        ];
    }

    /** 逾期清单（planned 且超期） */
    public function overdue()
    {
        return PaymentSchedule::where('status', PaymentSchedule::STATUS_PLANNED)
            ->where('due_date', '<', Carbon::today())
            ->orderBy('due_date')
            ->get()
            ->map(fn (PaymentSchedule $s) => $s->isOverdue() ? $s->fresh(['supplier', 'customer']) : null)
            ->filter()
            ->values();
    }

    protected function nextScheduleNo(): string
    {
        $last = PaymentSchedule::orderByDesc('schedule_no')->value('schedule_no');

        return 'PS'.date('Ymd').str_pad((int) substr($last ?? 'PS'.date('Ymd').'0000', -4) + 1, 4, '0', STR_PAD_LEFT);
    }
}
