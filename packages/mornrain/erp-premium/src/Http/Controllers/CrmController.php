<?php

namespace Mornrain\ErpPremium\Http\Controllers;

use Mornrain\ErpPremium\Models\CrmFollowUp;
use Mornrain\ErpPremium\Models\CrmLead;
use Mornrain\ErpPremium\Models\CrmOpportunity;
use App\Models\Customer;
use App\Models\User;
use Mornrain\ErpPremium\Services\Crm\CrmService;
use Illuminate\Http\Request;

/**
 * CRM 客户关系（企业套件落地模块）
 *
 *  - 看板：线索漏斗 / 商机管道 / 跟进动态
 *  - 线索：新建 / 状态流转 / 转客户
 *  - 商机：新建 / 阶段推进 / 赢单转销售订单（预填客户）
 *  - 跟进：多态记录（线索 / 商机）
 */
class CrmController extends Controller
{
    public function __construct(private CrmService $crm) {}

    /** CRM 看板 */
    public function index()
    {
        $leadTotal = CrmLead::count();
        $leadFunnel = CrmLead::query()
            ->selectRaw('status, COUNT(*) AS cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status');

        $openStages = [
            CrmOpportunity::STAGE_PROSPECT, CrmOpportunity::STAGE_QUALIFIED,
            CrmOpportunity::STAGE_PROPOSAL, CrmOpportunity::STAGE_NEGOTIATION,
        ];
        $pipeline = CrmOpportunity::query()
            ->selectRaw('stage, COUNT(*) AS cnt, COALESCE(SUM(amount),0) AS amount')
            ->groupBy('stage')
            ->pluck('amount', 'stage');
        $pipelineCnt = CrmOpportunity::query()
            ->selectRaw('stage, COUNT(*) AS cnt')
            ->groupBy('stage')
            ->pluck('cnt', 'stage');

        $wonAmount = (float) CrmOpportunity::where('stage', CrmOpportunity::STAGE_WON)->sum('amount');
        $openAmount = (float) CrmOpportunity::whereIn('stage', $openStages)->sum('amount');
        $totalClosed = (int) CrmOpportunity::whereIn('stage', [CrmOpportunity::STAGE_WON, CrmOpportunity::STAGE_LOST])->count();
        $wonCount = (int) CrmOpportunity::where('stage', CrmOpportunity::STAGE_WON)->count();
        $winRate = $totalClosed > 0 ? round($wonCount / $totalClosed * 100, 1) : 0.0;

        $dueFollowUps = CrmFollowUp::whereNotNull('next_at')
            ->where('next_at', '<=', now()->addDay())
            ->with('followable', 'user')
            ->latest('next_at')
            ->limit(10)
            ->get();
        $recentFollowUps = CrmFollowUp::with('followable', 'user')->latest()->limit(10)->get();

        return view('crm.index', compact(
            'leadTotal', 'leadFunnel', 'pipeline', 'pipelineCnt',
            'wonAmount', 'openAmount', 'winRate', 'dueFollowUps', 'recentFollowUps'
        ));
    }

    /** 线索列表 */
    public function leads(Request $request)
    {
        $status = $request->query('status');
        $query = CrmLead::with('owner', 'customer')->latest();
        $valid = [
            CrmLead::STATUS_NEW, CrmLead::STATUS_CONTACTED, CrmLead::STATUS_QUALIFIED,
            CrmLead::STATUS_LOST, CrmLead::STATUS_CONVERTED,
        ];
        if (in_array($status, $valid, true)) {
            $query->where('status', $status);
        }
        $list = $query->paginate(20)->withQueryString();

        return view('crm.leads', compact('list', 'status'));
    }

    public function leadCreate()
    {
        $owners = User::orderBy('name')->get();

        return view('crm.lead-form', compact('owners'));
    }

    public function leadStore(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:96',
            'company' => 'nullable|string|max:96',
            'phone' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:96',
            'source' => 'nullable|string|max:40',
            'industry' => 'nullable|string|max:60',
            'next_follow_at' => 'nullable|date',
            'owner_id' => 'nullable|exists:users,id',
            'remark' => 'nullable|string|max:255',
        ]);
        $lead = $this->crm->createLead($data, $request->user()->id);

        return redirect()->route('crm.leads.show', $lead)->with('ok', '线索已创建');
    }

    public function leadShow(CrmLead $lead)
    {
        $lead->load('owner', 'customer', 'followUps.user', 'opportunities');

        return view('crm.lead-show', compact('lead'));
    }

    public function leadStatus(Request $request, CrmLead $lead)
    {
        $data = $request->validate(['status' => 'required|in:new,contacted,qualified,lost']);
        $this->crm->updateLeadStatus($lead, $data['status']);

        return back()->with('ok', '线索状态已更新');
    }

    public function leadConvert(CrmLead $lead)
    {
        if ($lead->status !== CrmLead::STATUS_QUALIFIED) {
            return back()->with('err', '仅「已验证」状态的线索可转化为客户');
        }
        $customer = $this->crm->convertLead($lead);

        return redirect()->route('crm.leads.show', $lead)
            ->with('ok', "已转化为客户「{$customer->name}」，可到销售管理开单");
    }

    /** 商机列表 */
    public function opportunities(Request $request)
    {
        $stage = $request->query('stage');
        $query = CrmOpportunity::with('customer', 'lead', 'owner')->latest();
        if (array_key_exists($stage, CrmOpportunity::STAGES)) {
            $query->where('stage', $stage);
        }
        $list = $query->paginate(20)->withQueryString();

        return view('crm.opportunities', compact('list', 'stage'));
    }

    public function opportunityCreate(Request $request)
    {
        $customers = Customer::orderBy('name')->get();
        $leads = CrmLead::whereIn('status', [CrmLead::STATUS_QUALIFIED, CrmLead::STATUS_CONTACTED])->orderByDesc('id')->get();
        $owners = User::orderBy('name')->get();
        $presetLeadId = $request->query('lead_id');
        $presetCustomerId = $request->query('customer_id');

        return view('crm.opportunity-form', compact('customers', 'leads', 'owners', 'presetLeadId', 'presetCustomerId'));
    }

    public function opportunityStore(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'customer_id' => 'nullable|exists:customers,id',
            'lead_id' => 'nullable|exists:crm_leads,id',
            'amount' => 'nullable|numeric|min:0',
            'probability' => 'nullable|integer|min:0|max:100',
            'expected_close_at' => 'nullable|date',
            'owner_id' => 'nullable|exists:users,id',
            'remark' => 'nullable|string|max:255',
        ]);
        $opp = $this->crm->createOpportunity($data, $request->user()->id);

        return redirect()->route('crm.opportunities.show', $opp)->with('ok', '商机已创建');
    }

    public function opportunityShow(CrmOpportunity $opp)
    {
        $opp->load('customer', 'lead', 'owner', 'followUps.user');

        return view('crm.opportunity-show', compact('opp'));
    }

    public function opportunityStage(Request $request, CrmOpportunity $opp)
    {
        $data = $request->validate(['stage' => 'required|in:prospect,qualified,proposal,negotiation,won,lost']);
        $this->crm->moveStage($opp, $data['stage']);

        return back()->with('ok', '商机阶段已推进');
    }

    /** 跟进记录（线索 / 商机通用） */
    public function followUpStore(Request $request)
    {
        $data = $request->validate([
            'followable_type' => 'required|in:lead,opportunity',
            'followable_id' => 'required|integer',
            'type' => 'required|in:call,visit,wechat,email,other',
            'content' => 'required|string|max:1000',
            'next_at' => 'nullable|date',
        ]);
        $model = $data['followable_type'] === 'lead'
            ? CrmLead::class
            : CrmOpportunity::class;
        $subject = $model::findOrFail($data['followable_id']);

        $this->crm->logFollowUp(
            $subject, $data['type'], $data['content'],
            $data['next_at'] ?? null, $request->user()->id,
        );

        return back()->with('ok', '跟进已记录');
    }
}
