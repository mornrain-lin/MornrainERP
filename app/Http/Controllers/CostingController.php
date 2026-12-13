<?php

namespace App\Http\Controllers;

use App\Models\Bom;
use App\Models\CostVariance;
use App\Models\Product;
use App\Services\Finance\CostingService;
use App\Services\Inventory\MrpService;
use Illuminate\Http\Request;

/** 标准成本核算 + BOM + MRP */
class CostingController extends Controller
{
    public function __construct(
        private CostingService $costing,
        private MrpService $mrp,
    ) {}

    public function index()
    {
        return view('costing.index', [
            'variances' => CostVariance::latest()->limit(30)->get(),
            'boms' => Bom::with('items.material', 'product')->where('is_active', true)->get(),
        ]);
    }

    public function bomStore(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'items' => 'required|array|min:1',
            'items.*.material_product_id' => 'required|integer|exists:products,id',
            'items.*.qty_per' => 'required|numeric|gt:0',
            'items.*.scrap_rate' => 'nullable|numeric|gte:0',
        ]);

        $bom = Bom::create([
            'bom_no' => 'BOM'.date('Ymd').str_pad((int) (Bom::orderByDesc('bom_no')->value('bom_no') ?? 'BOM'.date('Ymd').'0000'), -4, '0', STR_PAD_LEFT) + 1, 4, '0', STR_PAD_LEFT),
            'product_id' => $data['product_id'],
        ]);
        foreach ($data['items'] as $item) {
            $bom->items()->create($item);
        }

        return back()->with('ok', 'BOM 已建立：'.$bom->bom_no);
    }

    public function mrpRun(Request $request)
    {
        $demands = $request->validate([
            'demands' => 'required|array|min:1',
            'demands.*.product_id' => 'required|integer|exists:products,id',
            'demands.*.qty' => 'required|numeric|gt:0',
        ])['demands'];

        $result = $this->mrp->run($demands, $request->user()?->id);

        return back()->with('ok', $result['requisition_id']
            ? 'MRP 运算完成，净需求已生成请购单 #'.$result['requisition_id']
            : 'MRP 运算完成，库存充足，无需采购');
    }
}
