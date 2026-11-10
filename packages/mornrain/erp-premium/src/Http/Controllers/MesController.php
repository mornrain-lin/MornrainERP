<?php

namespace Mornrain\ErpPremium\Http\Controllers;

use Mornrain\ErpPremium\Models\MesMaterialIssue;
use Mornrain\ErpPremium\Models\MesOperation;
use Mornrain\ErpPremium\Models\MesQcRecord;
use Mornrain\ErpPremium\Models\MesWorkOrder;
use App\Models\Product;
use App\Models\User;
use App\Services\Audit\AuditService;
use Mornrain\ErpPremium\Services\Mes\MesService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * MES 制造执行（mes.view）
 *
 * 生产工单全生命周期 + 工序报工 + 生产领退料 + 质检。
 */
class MesController extends Controller
{
    public function __construct(private MesService $service) {}

    /** MES 首页：状态看板 + 列表 */
    public function index(Request $request)
    {
        $status = (string) $request->query('status', 'all');

        $stats = [
            'pending' => MesWorkOrder::where('status', MesWorkOrder::STATUS_PENDING)->count(),
            'in_progress' => MesWorkOrder::where('status', MesWorkOrder::STATUS_IN_PROGRESS)->count(),
            'completed' => MesWorkOrder::where('status', MesWorkOrder::STATUS_COMPLETED)->count(),
        ];

        $list = MesWorkOrder::with(['product', 'creator'])
            ->when($status !== 'all', fn ($b) => $b->where('status', $status))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('mes.index', compact('list', 'status', 'stats'));
    }

    public function create()
    {
        $products = Product::where('is_active', true)->orderBy('sku')->get(['id', 'sku', 'name', 'stock', 'cost_price']);

        return view('mes.form', ['wo' => new MesWorkOrder(), 'products' => $products, 'editing' => false]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $wo = $this->service->createWorkOrder($request->user(), $data);

        app(AuditService::class)->log('mes.work_order_created', "新建工单 {$wo->work_no}", $wo);

        return redirect()->route('mes.show', $wo)->with('ok', "工单 {$wo->work_no} 已创建");
    }

    public function show(MesWorkOrder $workOrder)
    {
        $workOrder->load(['product', 'creator', 'operations', 'materialIssues.product', 'materialIssues.operator', 'qcRecords']);

        $products = Product::where('is_active', true)->orderBy('sku')->get(['id', 'sku', 'name', 'stock']);

        return view('mes.show', compact('workOrder', 'products'));
    }

    public function edit(MesWorkOrder $workOrder)
    {
        if (! $workOrder->isEditable()) {
            return redirect()->route('mes.show', $workOrder)->with('err', '仅草稿 / 待开工状态可编辑');
        }

        $workOrder->load('operations');
        $products = Product::where('is_active', true)->orderBy('sku')->get(['id', 'sku', 'name', 'stock', 'cost_price']);

        return view('mes.form', ['wo' => $workOrder, 'products' => $products, 'editing' => true]);
    }

    public function update(Request $request, MesWorkOrder $workOrder): RedirectResponse
    {
        $data = $this->validated($request);

        try {
            $this->service->updateWorkOrder($workOrder, $data);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('mes.work_order_updated', "修改工单 {$workOrder->work_no}", $workOrder);

        return redirect()->route('mes.show', $workOrder)->with('ok', "工单 {$workOrder->work_no} 已保存");
    }

    public function submit(MesWorkOrder $workOrder): RedirectResponse
    {
        try {
            $this->service->submit($workOrder);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('mes.work_order_submitted', "提交开工 {$workOrder->work_no}", $workOrder);

        return back()->with('ok', "工单 {$workOrder->work_no} 已提交，待开工");
    }

    public function start(MesWorkOrder $workOrder): RedirectResponse
    {
        try {
            $this->service->start($workOrder);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('mes.work_order_started', "开工 {$workOrder->work_no}", $workOrder);

        return back()->with('ok', "工单 {$workOrder->work_no} 已开工");
    }

    public function complete(Request $request, MesWorkOrder $workOrder): RedirectResponse
    {
        $produced = (int) $request->input('produced_qty', 0);

        try {
            $this->service->complete($workOrder, $produced);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('mes.work_order_completed', "完工入库 {$workOrder->work_no} 数量 {$produced}", $workOrder);

        return back()->with('ok', "工单 {$workOrder->work_no} 已完工，入库 {$produced} 件");
    }

    public function reopen(MesWorkOrder $workOrder): RedirectResponse
    {
        try {
            $this->service->reopen($workOrder);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('mes.work_order_reopened', "撤回完工 {$workOrder->work_no}", $workOrder);

        return back()->with('ok', "工单 {$workOrder->work_no} 已撤回为生产中");
    }

    public function cancel(MesWorkOrder $workOrder): RedirectResponse
    {
        try {
            $this->service->cancel($workOrder);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('mes.work_order_cancelled', "取消工单 {$workOrder->work_no}", $workOrder);

        return back()->with('ok', "工单 {$workOrder->work_no} 已取消");
    }

    public function destroy(MesWorkOrder $workOrder): RedirectResponse
    {
        $no = $workOrder->work_no;
        $workOrder->delete();

        app(AuditService::class)->log('mes.work_order_deleted', "删除工单 {$no}");

        return redirect()->route('mes.index')->with('ok', "工单 {$no} 已删除");
    }

    /** 工序报工 */
    public function reportOperation(Request $request, MesWorkOrder $workOrder): RedirectResponse
    {
        $request->validate([
            'operation_id' => ['required', 'exists:mes_operations,id'],
            'done_qty' => ['required', 'integer', 'min:1'],
            'worker' => ['nullable', 'string', 'max:60'],
        ]);

        $op = MesOperation::where('work_order_id', $workOrder->id)->findOrFail($request->input('operation_id'));
        $worker = $request->input('worker');

        try {
            $this->service->reportOperation($op, (int) $request->input('done_qty'), $worker);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('mes.operation_reported', "工序报工 {$op->name} +{$request->input('done_qty')}", $op);

        return back()->with('ok', "工序「{$op->name}」报工成功");
    }

    /** 生产领料 */
    public function issueMaterial(Request $request, MesWorkOrder $workOrder): RedirectResponse
    {
        $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'remark' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->service->issueMaterial(
                $workOrder,
                (int) $request->input('product_id'),
                (int) $request->input('quantity'),
                $request->user(),
                $request->input('remark'),
            );
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('mes.material_issued', "领料 {$request->input('quantity')} 件", $workOrder);

        return back()->with('ok', '领料成功，库存已扣减');
    }

    /** 生产退料 */
    public function returnMaterial(Request $request, MesWorkOrder $workOrder): RedirectResponse
    {
        $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'remark' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->service->returnMaterial(
                $workOrder,
                (int) $request->input('product_id'),
                (int) $request->input('quantity'),
                $request->user(),
                $request->input('remark'),
            );
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('mes.material_returned', "退料 {$request->input('quantity')} 件", $workOrder);

        return back()->with('ok', '退料成功，库存已回补');
    }

    /** 质检记录 */
    public function recordQc(Request $request, MesWorkOrder $workOrder): RedirectResponse
    {
        $data = $request->validate([
            'checked_qty' => ['required', 'integer', 'min:1'],
            'pass_qty' => ['required', 'integer', 'min:0'],
            'fail_qty' => ['required', 'integer', 'min:0'],
            'result' => ['required', 'in:pass,ng'],
            'inspector' => ['nullable', 'string', 'max:60'],
            'remark' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->service->recordQc($workOrder, $data);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('mes.qc_recorded', "质检 {$data['result']}（抽检 {$data['checked_qty']}）", $workOrder);

        return back()->with('ok', '质检记录已保存');
    }

    private function validated(Request $request): array
    {
        $base = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'plan_qty' => ['required', 'integer', 'min:1'],
            'priority' => ['required', 'in:normal,urgent'],
            'workshop' => ['nullable', 'string', 'max:80'],
            'start_at' => ['nullable', 'date'],
            'due_at' => ['nullable', 'date', 'after_or_equal:start_at'],
            'remark' => ['nullable', 'string', 'max:1000'],
            'operations' => ['nullable', 'array'],
            'operations.*.name' => ['nullable', 'string', 'max:120'],
            'operations.*.planned_qty' => ['nullable', 'integer', 'min:0'],
        ]);

        return $base;
    }
}
