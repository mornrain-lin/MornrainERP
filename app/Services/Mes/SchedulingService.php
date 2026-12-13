<?php

namespace App\Services\Mes;

use App\Models\MesWorkOrder;
use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * 轻量 APS 排产（SAP PP/DS 简化口径）
 *
 *  - 按车间串行排程：加急优先 → 应清日早者优先
 *  - 每单工期 = ceil(plan_qty / daily_capacity)，从车间排产游标起顺推
 *  - 只排未开工工单（draft/pending）；排程结果写回 planned_start
 *  - 车间负荷视图：计划量 vs 产能
 */
class SchedulingService
{
    /** 默认日产能（件/天），可按车间在 Setting 覆盖 */
    public const DEFAULT_DAILY_CAPACITY = 1000;

    /** 排产：只重排未开工工单，返回排程明细 */
    public function plan(string $workshop = '', ?int $fromTs = null): array
    {
        return DB::transaction(function () use ($workshop, $fromTs) {
            $from = $fromTs ?? Carbon::today();
            $orders = MesWorkOrder::query()
                ->whereIn('status', [MesWorkOrder::STATUS_DRAFT, MesWorkOrder::STATUS_PENDING])
                ->when($workshop !== '', fn ($q) => $q->where('workshop', $workshop))
                ->orderByRaw("CASE priority WHEN 'urgent' THEN 0 ELSE 1 END")
                ->orderByRaw('due_at IS NULL')
                ->orderBy('due_at')
                ->orderBy('id')
                ->get();

            $cursor = [];
            $planned = [];
            foreach ($orders as $order) {
                $ws = $order->workshop ?: 'default';
                $day = $cursor[$ws] ?? $from;
                $capacity = $this->capacityFor($ws);
                $days = $order->plan_qty > 0 ? (int) ceil($order->plan_qty / $capacity) : 1;

                $plannedStart = $day->copy();
                $cursor[$ws] = $day->copy()->addDays($days);

                $order->planned_start = $plannedStart->toDateString();
                $order->save();

                $planned[] = [
                    'work_no' => $order->work_no,
                    'workshop' => $ws,
                    'plan_qty' => $order->plan_qty,
                    'planned_start' => $plannedStart->toDateString(),
                    'planned_end' => $cursor[$ws]->copy()->subDay()->toDateString(),
                    'days' => $days,
                ];
            }

            return $planned;
        });
    }

    /** 车间负荷视图：各车间计划量、工期、剩余产能 */
    public function load(): array
    {
        $rows = [];
        foreach (MesWorkOrder::whereIn('status', [
            MesWorkOrder::STATUS_DRAFT, MesWorkOrder::STATUS_PENDING, MesWorkOrder::STATUS_IN_PROGRESS,
        ])->get() as $order) {
            $ws = $order->workshop ?: 'default';
            if (! isset($rows[$ws])) {
                $rows[$ws] = [
                    'workshop' => $ws,
                    'orders' => 0,
                    'plan_qty' => 0,
                    'produced_qty' => 0,
                    'planned_start' => null,
                    'planned_end' => null,
                ];
            }
            $rows[$ws]['orders']++;
            $rows[$ws]['plan_qty'] += (int) $order->plan_qty;
            $rows[$ws]['produced_qty'] += (int) $order->produced_qty;
            if ($order->planned_start) {
                $rows[$ws]['planned_start'] = $rows[$ws]['planned_start']
                    ? min($rows[$ws]['planned_start'], $order->planned_start->toDateString())
                    : $order->planned_start->toDateString();
                $end = $order->planned_start->copy()->addDays((int) ceil(
                    max(1, $order->plan_qty) / $this->capacityFor($ws),
                ));
                $rows[$ws]['planned_end'] = $rows[$ws]['planned_end']
                    ? max($rows[$ws]['planned_end'], $end->toDateString())
                    : $end->toDateString();
            }
        }
        ksort($rows);

        return array_values(array_map(fn ($r) => [
            'workshop' => $r['workshop'],
            'orders' => $r['orders'],
            'plan_qty' => $r['plan_qty'],
            'produced_qty' => $r['produced_qty'],
            'utilization' => $this->capacityFor($r['workshop']) > 0
                ? round($r['plan_qty'] / $this->capacityFor($r['workshop']), 2)
                : 0.0,
            'planned_start' => $r['planned_start'],
            'planned_end' => $r['planned_end'],
        ], $rows));
    }

    protected function capacityFor(string $workshop): int
    {
        return (int) (Setting::get("aps_capacity.{$workshop}", self::DEFAULT_DAILY_CAPACITY));
    }
}
