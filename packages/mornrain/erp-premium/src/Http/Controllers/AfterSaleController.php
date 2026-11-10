<?php

namespace Mornrain\ErpPremium\Http\Controllers;

use Mornrain\ErpPremium\Models\AfterSaleTicket;
use App\Models\User;
use Mornrain\ErpPremium\Services\AfterSale\AfterSaleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * 云售后（aftersale.view）
 *
 * 售后工单登记 / 指派 / 处理进度 / 解决 / 关闭，处理记录全留痕。
 * 状态机由 AfterSaleService 统一推进。
 */
class AfterSaleController extends Controller
{
    public function __construct(private AfterSaleService $service) {}

    // ---------------- 看板与列表 ----------------
    public function index(Request $request)
    {
        $status = (string) $request->query('status', 'all');
        $type = (string) $request->query('type', 'all');

        $pending = AfterSaleTicket::where('status', AfterSaleTicket::STATUS_PENDING)->count();
        $processing = AfterSaleTicket::where('status', AfterSaleTicket::STATUS_PROCESSING)->count();
        $waiting = AfterSaleTicket::where('status', AfterSaleTicket::STATUS_WAITING)->count();
        $resolved = AfterSaleTicket::where('status', AfterSaleTicket::STATUS_RESOLVED)->count();
        $closed = AfterSaleTicket::where('status', AfterSaleTicket::STATUS_CLOSED)->count();
        $urgent = AfterSaleTicket::where('priority', AfterSaleTicket::PRIORITY_URGENT)
            ->whereNotIn('status', [AfterSaleTicket::STATUS_RESOLVED, AfterSaleTicket::STATUS_CLOSED])
            ->count();

        $list = AfterSaleTicket::with(['handler', 'customer'])
            ->when($status !== 'all', fn ($b) => $b->where('status', $status))
            ->when($type !== 'all', fn ($b) => $b->where('type', $type))
            ->orderByDesc('priority')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('after-sale.index', compact(
            'pending', 'processing', 'waiting', 'resolved', 'closed', 'urgent', 'list', 'status', 'type'
        ));
    }

    // ---------------- 新建 ----------------
    public function create()
    {
        $handlers = User::query()->orderBy('name')->get();

        return view('after-sale.form', compact('handlers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'order_no' => ['nullable', 'string', 'max:64'],
            'customer_name' => ['nullable', 'string', 'max:80'],
            'contact' => ['nullable', 'string', 'max:64'],
            'type' => ['required', 'in:return,exchange,repair,refund,complaint,consult'],
            'priority' => ['required', 'in:low,medium,high,urgent'],
            'subject' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string'],
            'handler_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $ticket = $this->service->createTicket($request->user(), $data);

        return redirect()->route('aftersale.show', $ticket)
            ->with('success', "工单 {$ticket->ticket_no} 已创建");
    }

    // ---------------- 详情 ----------------
    public function show(AfterSaleTicket $ticket)
    {
        $ticket->load(['logs.operator', 'handler', 'creator', 'customer', 'order']);

        $handlers = User::query()
            ->whereHas('roles', fn ($b) => $b->whereIn('name', ['admin', 'staff']))
            ->orWhere('id', $ticket->handler_id)
            ->orderBy('name')
            ->get();

        return view('after-sale.show', compact('ticket', 'handlers'));
    }

    // ---------------- 处理动作 ----------------
    public function assign(Request $request, AfterSaleTicket $ticket): RedirectResponse
    {
        $data = $request->validate([
            'handler_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $this->service->assignTicket($request->user(), $ticket, (int) $data['handler_id']);

        return back()->with('success', '已指派处理人');
    }

    public function progress(Request $request, AfterSaleTicket $ticket): RedirectResponse
    {
        $data = $request->validate([
            'content' => ['required', 'string', 'max:500'],
        ]);

        $this->service->updateProgress($request->user(), $ticket, $data['content']);

        return back()->with('success', '进度已记录');
    }

    public function resolve(Request $request, AfterSaleTicket $ticket): RedirectResponse
    {
        $data = $request->validate([
            'resolution' => ['required', 'string', 'max:500'],
        ]);

        $this->service->resolveTicket($request->user(), $ticket, $data['resolution']);

        return back()->with('success', '工单已标记为解决');
    }

    public function close(Request $request, AfterSaleTicket $ticket): RedirectResponse
    {
        $this->service->closeTicket($request->user(), $ticket);

        return back()->with('success', '工单已关闭');
    }

    public function reopen(Request $request, AfterSaleTicket $ticket): RedirectResponse
    {
        $this->service->reopenTicket($request->user(), $ticket);

        return back()->with('success', '工单已重新开启');
    }

    // ---------------- 辅助 ----------------
    public static function types(): array
    {
        return [
            AfterSaleTicket::TYPE_RETURN => AfterSaleTicket::typeLabel(AfterSaleTicket::TYPE_RETURN),
            AfterSaleTicket::TYPE_EXCHANGE => AfterSaleTicket::typeLabel(AfterSaleTicket::TYPE_EXCHANGE),
            AfterSaleTicket::TYPE_REPAIR => AfterSaleTicket::typeLabel(AfterSaleTicket::TYPE_REPAIR),
            AfterSaleTicket::TYPE_REFUND => AfterSaleTicket::typeLabel(AfterSaleTicket::TYPE_REFUND),
            AfterSaleTicket::TYPE_COMPLAINT => AfterSaleTicket::typeLabel(AfterSaleTicket::TYPE_COMPLAINT),
            AfterSaleTicket::TYPE_CONSULT => AfterSaleTicket::typeLabel(AfterSaleTicket::TYPE_CONSULT),
        ];
    }

    public static function priorities(): array
    {
        return [
            AfterSaleTicket::PRIORITY_LOW => AfterSaleTicket::priorityLabel(AfterSaleTicket::PRIORITY_LOW),
            AfterSaleTicket::PRIORITY_MEDIUM => AfterSaleTicket::priorityLabel(AfterSaleTicket::PRIORITY_MEDIUM),
            AfterSaleTicket::PRIORITY_HIGH => AfterSaleTicket::priorityLabel(AfterSaleTicket::PRIORITY_HIGH),
            AfterSaleTicket::PRIORITY_URGENT => AfterSaleTicket::priorityLabel(AfterSaleTicket::PRIORITY_URGENT),
        ];
    }
}
