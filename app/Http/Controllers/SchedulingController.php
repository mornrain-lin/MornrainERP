<?php

namespace App\Http\Controllers;

use App\Services\Mes\SchedulingService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * 轻量 APS 排产（SAP PP/DS 简化）
 */
class SchedulingController extends Controller
{
    public function __construct(private SchedulingService $service) {}

    /** 车间负荷视图 */
    public function load(): View
    {
        return view('scheduling.load', ['rows' => $this->service->load()]);
    }

    /** 执行排产（只重排未开工工单） */
    public function plan(Request $request): \Illuminate\Http\RedirectResponse
    {
        $this->service->plan($request->query('workshop', ''));

        return redirect()->route('scheduling.load')->with('status', '排产完成');
    }
}
