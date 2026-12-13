<?php

namespace App\Http\Controllers;

use App\Models\PaymentSchedule;
use App\Services\Finance\PaymentPlanService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * 付款计划 / 现金流预测（SAP FI 资金管理）
 */
class PaymentScheduleController extends Controller
{
    public function __construct(private PaymentPlanService $service) {}

    public function index(Request $request): View
    {
        $status = $request->query('status', '');
        $schedules = PaymentSchedule::with(['supplier', 'customer'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderBy('due_date')
            ->paginate(30);

        return view('payment_schedule.index', [
            'schedules' => $schedules,
            'status' => $status,
            'forecast' => $this->service->forecast(30),
        ]);
    }

    public function create(): View
    {
        return view('payment_schedule.create', [
            'suppliers' => \App\Models\Supplier::orderBy('name')->get(),
            'customers' => \App\Models\Customer::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): \Illuminate\Http\RedirectResponse
    {
        $data = $request->validate([
            'counterparty_type' => ['required', 'in:supplier,customer'],
            'counterparty_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'reference_no' => ['nullable', 'string', 'max:64'],
            'direction' => ['required', 'in:pay,collect'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'due_date' => ['required', 'date'],
            'remark' => ['nullable', 'string', 'max:500'],
        ]);
        $data['counterparty_id'] = $data['counterparty_id'] ?? $data['customer_id'] ?? null;

        $this->service->createSchedule($data, $request->user()?->id);

        return redirect()->route('payment_schedules.index')->with('status', '排期已创建');
    }

    public function settle(PaymentSchedule $schedule): \Illuminate\Http\RedirectResponse
    {
        $this->service->settle($schedule);

        return redirect()->route('payment_schedules.index')->with('status', '已结清');
    }

    public function cancel(PaymentSchedule $schedule): \Illuminate\Http\RedirectResponse
    {
        $this->service->cancel($schedule);

        return redirect()->route('payment_schedules.index')->with('status', '已取消');
    }
}
