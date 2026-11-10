<?php

namespace Mornrain\ErpPremium\Services\AfterSale;

use Mornrain\ErpPremium\Models\AfterSaleLog;
use Mornrain\ErpPremium\Models\AfterSaleTicket;
use App\Models\User;
use App\Services\Audit\AuditService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * 云售后工单服务
 *
 *  - 创建工单（自动生成工单号 ASyyMMdd-XXXX）
 *  - 指派处理人 / 记录处理进度 / 解决 / 关闭 / 重开
 *  - 每一步写 after_sale_logs 时间线并同步 AuditService 审计
 *  - 状态机：pending → processing ↔ waiting → resolved → closed
 */
class AfterSaleService
{
    public function __construct(private AuditService $audit) {}

    // ---------------- 工单 ----------------
    public function createTicket(User $user, array $data): AfterSaleTicket
    {
        return DB::transaction(function () use ($user, $data) {
            $ticket = AfterSaleTicket::create([
                'ticket_no' => $this->nextTicketNo(),
                'order_id' => $data['order_id'] ?? null,
                'order_no' => $data['order_no'] ?? null,
                'customer_id' => $data['customer_id'] ?? null,
                'customer_name' => $data['customer_name'] ?? null,
                'contact' => $data['contact'] ?? null,
                'type' => $data['type'] ?? AfterSaleTicket::TYPE_CONSULT,
                'priority' => $data['priority'] ?? AfterSaleTicket::PRIORITY_MEDIUM,
                'subject' => $data['subject'],
                'description' => $data['description'],
                'status' => AfterSaleTicket::STATUS_PENDING,
                'handler_id' => $data['handler_id'] ?? null,
                'created_by' => $user->id,
            ]);

            $this->appendLog($ticket, $user, AfterSaleLog::ACTION_CREATE, '创建工单：'.$ticket->subject);
            $this->audit->log('aftersale.ticket.created', "创建云售后工单 {$ticket->ticket_no}", $ticket, $user->id);

            return $ticket;
        });
    }

    public function assignTicket(User $user, AfterSaleTicket $ticket, int $handlerId): AfterSaleTicket
    {
        $handler = User::findOrFail($handlerId);

        return DB::transaction(function () use ($user, $ticket, $handler) {
            $ticket->update(['handler_id' => $handler->id]);
            $this->appendLog($ticket, $user, AfterSaleLog::ACTION_ASSIGN, "指派给 {$handler->name} 处理");
            $this->audit->log('aftersale.ticket.assigned', "云售后工单 {$ticket->ticket_no} 指派给 {$handler->name}", $ticket, $user->id);

            return $ticket;
        });
    }

    public function updateProgress(User $user, AfterSaleTicket $ticket, string $content): AfterSaleTicket
    {
        return DB::transaction(function () use ($user, $ticket, $content) {
            if ($ticket->status === AfterSaleTicket::STATUS_PENDING) {
                $ticket->update(['status' => AfterSaleTicket::STATUS_PROCESSING]);
            }
            $this->appendLog($ticket, $user, AfterSaleLog::ACTION_PROGRESS, $content);
            $this->audit->log('aftersale.ticket.progress', "云售后工单 {$ticket->ticket_no} 更新进度", $ticket, $user->id);

            return $ticket;
        });
    }

    public function resolveTicket(User $user, AfterSaleTicket $ticket, string $resolution): AfterSaleTicket
    {
        return DB::transaction(function () use ($user, $ticket, $resolution) {
            $ticket->update([
                'status' => AfterSaleTicket::STATUS_RESOLVED,
                'resolution' => $resolution,
                'resolved_at' => now(),
            ]);
            $this->appendLog($ticket, $user, AfterSaleLog::ACTION_RESOLVE, $resolution);
            $this->audit->log('aftersale.ticket.resolved', "云售后工单 {$ticket->ticket_no} 已解决", $ticket, $user->id);

            return $ticket;
        });
    }

    public function closeTicket(User $user, AfterSaleTicket $ticket): AfterSaleTicket
    {
        return DB::transaction(function () use ($user, $ticket) {
            $ticket->update([
                'status' => AfterSaleTicket::STATUS_CLOSED,
                'closed_at' => now(),
            ]);
            $this->appendLog($ticket, $user, AfterSaleLog::ACTION_CLOSE, '关闭工单');
            $this->audit->log('aftersale.ticket.closed', "云售后工单 {$ticket->ticket_no} 已关闭", $ticket, $user->id);

            return $ticket;
        });
    }

    public function reopenTicket(User $user, AfterSaleTicket $ticket): AfterSaleTicket
    {
        return DB::transaction(function () use ($user, $ticket) {
            $ticket->update([
                'status' => AfterSaleTicket::STATUS_PROCESSING,
                'closed_at' => null,
            ]);
            $this->appendLog($ticket, $user, AfterSaleLog::ACTION_REOPEN, '重新开启工单');
            $this->audit->log('aftersale.ticket.reopened', "云售后工单 {$ticket->ticket_no} 重新开启", $ticket, $user->id);

            return $ticket;
        });
    }

    // ---------------- 内部 ----------------
    private function appendLog(AfterSaleTicket $ticket, User $user, string $action, string $content): AfterSaleLog
    {
        return AfterSaleLog::create([
            'ticket_id' => $ticket->id,
            'operator_id' => $user->id,
            'action' => $action,
            'content' => $content,
        ]);
    }

    private function nextTicketNo(): string
    {
        $prefix = 'AS'.now()->format('ymd').'-';
        $last = AfterSaleTicket::where('ticket_no', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('ticket_no');

        $seq = $last ? ((int) substr($last, -4) + 1) : 1;
        if ($seq > 9999) {
            throw new RuntimeException('工单号已用尽，请明日再试');
        }

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}
