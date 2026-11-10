<?php

namespace Mornrain\ErpPremium\Http\Controllers;

use Mornrain\ErpPremium\Models\AdmAsset;
use App\Models\User;
use Mornrain\ErpPremium\Services\Adm\AdmService;
use App\Services\Audit\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * ADM 行政 · 资产管理（adm.view）
 *
 * 台账维护 + 领用 / 退库 / 送修 / 修复 / 报废，流转全部走 AdmService 并留痕。
 */
class AdmController extends Controller
{
    public function __construct(private AdmService $service) {}

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'all');
        $category = (string) $request->query('category', '');

        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';

        $assets = AdmAsset::with('custodian')
            ->when($q !== '', function ($b) use ($like) {
                $b->where(function ($w) use ($like) {
                    $w->where('asset_no', 'like', $like)
                        ->orWhere('name', 'like', $like)
                        ->orWhere('model', 'like', $like)
                        ->orWhere('location', 'like', $like);
                });
            })
            ->when($status !== 'all', fn ($b) => $b->where('status', $status))
            ->when($category !== '', fn ($b) => $b->where('category', $category))
            ->orderByRaw("CASE status WHEN 'in_use' THEN 1 WHEN 'idle' THEN 2 WHEN 'repairing' THEN 3 ELSE 4 END")
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('adm.index', compact('assets', 'q', 'status', 'category'));
    }

    public function create()
    {
        $users = User::orderBy('name')->get(['id', 'name']);

        return view('adm.form', ['asset' => new AdmAsset(), 'users' => $users, 'editing' => false]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $asset = $this->service->createAsset($request->user(), $data);

        app(AuditService::class)->log('adm.asset_created', "登记资产 {$asset->asset_no}（{$asset->name}）", $asset);

        return redirect()->route('adm.show', $asset)
            ->with('ok', "资产 {$asset->asset_no} 已登记");
    }

    public function show(AdmAsset $asset)
    {
        $asset->load(['custodian', 'logs.operator', 'logs.targetUser']);
        $users = User::orderBy('name')->get(['id', 'name']);

        return view('adm.show', compact('asset', 'users'));
    }

    public function edit(AdmAsset $asset)
    {
        $users = User::orderBy('name')->get(['id', 'name']);

        return view('adm.form', ['asset' => $asset, 'users' => $users, 'editing' => true]);
    }

    public function update(Request $request, AdmAsset $asset): RedirectResponse
    {
        $data = $this->validated($request, true);
        $this->service->updateAsset($asset, $data);

        app(AuditService::class)->log('adm.asset_updated', "修改资产 {$asset->asset_no}", $asset);

        return redirect()->route('adm.show', $asset)->with('ok', "资产 {$asset->asset_no} 已保存");
    }

    /** 领用（可指定领用人） */
    public function receive(Request $request, AdmAsset $asset): RedirectResponse
    {
        $data = $request->validate([
            'target_user_id' => ['required', 'exists:users,id'],
            'remark' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->service->receive($asset, $request->user(), (int) $data['target_user_id'], $data['remark'] ?? null);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('adm.asset_received', "资产 {$asset->asset_no} 领用", $asset);

        return back()->with('ok', "资产 {$asset->asset_no} 已领用");
    }

    /** 退库 */
    public function return(AdmAsset $asset): RedirectResponse
    {
        try {
            $this->service->return($asset, auth()->user());
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('adm.asset_returned', "资产 {$asset->asset_no} 退库", $asset);

        return back()->with('ok', "资产 {$asset->asset_no} 已退库");
    }

    /** 送修 */
    public function repair(Request $request, AdmAsset $asset): RedirectResponse
    {
        $data = $request->validate(['remark' => ['nullable', 'string', 'max:255']]);

        try {
            $this->service->repair($asset, $request->user(), $data['remark'] ?? null);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('adm.asset_repair', "资产 {$asset->asset_no} 送修", $asset);

        return back()->with('ok', "资产 {$asset->asset_no} 已送修");
    }

    /** 修复完成 */
    public function repairDone(Request $request, AdmAsset $asset): RedirectResponse
    {
        $data = $request->validate(['remark' => ['nullable', 'string', 'max:255']]);

        try {
            $this->service->repairDone($asset, $request->user(), $data['remark'] ?? null);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('adm.asset_repair_done', "资产 {$asset->asset_no} 修复完成", $asset);

        return back()->with('ok', "资产 {$asset->asset_no} 已修复归位");
    }

    /** 报废 */
    public function retire(Request $request, AdmAsset $asset): RedirectResponse
    {
        $data = $request->validate(['remark' => ['nullable', 'string', 'max:255']]);

        try {
            $this->service->retire($asset, $request->user(), $data['remark'] ?? null);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        app(AuditService::class)->log('adm.asset_retired', "资产 {$asset->asset_no} 报废", $asset);

        return back()->with('ok', "资产 {$asset->asset_no} 已报废");
    }

    public function destroy(AdmAsset $asset): RedirectResponse
    {
        if (! in_array($asset->status, [AdmAsset::STATUS_IDLE, AdmAsset::STATUS_RETIRED], true)) {
            return back()->with('err', '仅「闲置 / 已报废」资产可删除（在用或维修中的资产请先退库 / 修复）');
        }

        $no = $asset->asset_no;
        $asset->delete();

        app(AuditService::class)->log('adm.asset_deleted', "删除资产 {$no}");

        return redirect()->route('adm.index')->with('ok', "资产 {$no} 已删除");
    }

    private function validated(Request $request, bool $partial = false): array
    {
        return $request->validate([
            'name' => [$partial ? 'sometimes' : 'required', 'string', 'max:120'],
            'category' => [$partial ? 'sometimes' : 'required', 'in:' . implode(',', AdmAsset::CATEGORIES)],
            'model' => ['nullable', 'string', 'max:120'],
            'purchase_date' => ['nullable', 'date'],
            'original_value' => ['nullable', 'numeric', 'min:0'],
            'location' => ['nullable', 'string', 'max:120'],
            'custodian_id' => ['nullable', 'exists:users,id'],
            'remark' => ['nullable', 'string', 'max:500'],
        ]);
    }
}
