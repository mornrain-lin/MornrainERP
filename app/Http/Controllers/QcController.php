<?php

namespace App\Http\Controllers;

use App\Models\QcInspection;
use App\Services\Quality\QcService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * 独立质检（IQC 来料检 / OQC 出货检）
 */
class QcController extends Controller
{
    public function __construct(private QcService $qc) {}

    public function index(Request $request): View
    {
        $type = $request->query('type');
        $query = QcInspection::with(['product', 'supplier'])->latest();
        if (in_array($type, [QcInspection::TYPE_IQC, QcInspection::TYPE_OQC], true)) {
            $query->where('type', $type);
        }

        return view('qc.index', [
            'inspections' => $query->paginate(20)->withQueryString(),
            'passRate' => QcInspection::passRate(),
            'type' => $type,
        ]);
    }

    public function create(): View
    {
        return view('qc.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:iqc,oqc'],
            'product_id' => ['required', 'exists:products,id'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'purchase_order_id' => ['nullable', 'exists:purchase_orders,id'],
            'sale_order_id' => ['nullable', 'exists:sale_orders,id'],
            'sample_qty' => ['required', 'integer', 'min:1'],
            'inspector' => ['nullable', 'string', 'max:60'],
            'remark' => ['nullable', 'string'],
            'items' => ['nullable', 'array'],
            'items.*.item_name' => ['required', 'string', 'max:120'],
            'items.*.standard' => ['nullable', 'string', 'max:120'],
        ]);

        $inspection = $this->qc->createInspection($data, auth()->id());

        return redirect()->route('qc.show', $inspection)->with('success', '质检单已创建（待检）');
    }

    public function show(QcInspection $inspection): View
    {
        return view('qc.show', [
            'inspection' => $inspection->load(['items', 'product', 'supplier']),
        ]);
    }

    /** 录入判定 */
    public function judge(Request $request, QcInspection $inspection): RedirectResponse
    {
        $data = $request->validate([
            'pass_qty' => ['required', 'integer', 'min:0'],
            'fail_qty' => ['required', 'integer', 'min:0'],
            'result' => ['nullable', 'in:pass,fail,conditional'],
            'disposition' => ['nullable', 'in:release,return,conditional'],
            'inspector' => ['nullable', 'string', 'max:60'],
            'item_result' => ['nullable', 'array'],
        ]);

        $this->qc->judge($inspection, $data);

        return redirect()->route('qc.show', $inspection)->with('success', '判定已录入');
    }

    /** 改处置（fail 单禁 release 由服务层强约束） */
    public function disposition(Request $request, QcInspection $inspection): RedirectResponse
    {
        $data = $request->validate(['disposition' => ['required', 'in:release,return,conditional']]);
        $this->qc->setDisposition($inspection, $data['disposition']);

        return redirect()->route('qc.show', $inspection)->with('success', '处置已更新');
    }
}
