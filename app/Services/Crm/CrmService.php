<?php

namespace App\Services\Crm;

use App\Models\CrmFollowUp;
use App\Models\CrmLead;
use App\Models\CrmOpportunity;
use App\Models\Customer;
use Illuminate\Support\Facades\DB;

/**
 * CRM 服务（客户全生命周期）
 *
 *  - 线索：新建 → 接触 → 验证 → 转客户（customers）；或流失
 *  - 商机：初步接触 → 需求确认 → 方案报价 → 商务谈判 → 赢单 / 丢单
 *  - 赢单后转销售订单：预填客户，明细在标准销售订单表单完成
 *  - 跟进记录多态挂接（线索 / 商机 / 客户）
 */
class CrmService
{
    public function createLead(array $data, ?int $userId = null): CrmLead
    {
        $lead = CrmLead::create($data + [
            'status' => CrmLead::STATUS_NEW,
            'owner_id' => $data['owner_id'] ?? $userId,
        ]);
        $lead->update(['score' => app(MarketingService::class)->scoreLead($lead)]);

        return $lead->fresh();
    }

    public function updateLeadStatus(CrmLead $lead, string $status): CrmLead
    {
        $allowed = [
            CrmLead::STATUS_NEW, CrmLead::STATUS_CONTACTED, CrmLead::STATUS_QUALIFIED,
            CrmLead::STATUS_LOST,
        ];
        if (in_array($status, $allowed, true) && $lead->status !== CrmLead::STATUS_CONVERTED) {
            $lead->update(['status' => $status]);
            $lead->update(['score' => app(MarketingService::class)->scoreLead($lead)]);
        }

        return $lead;
    }

    /** 线索转客户（已验证状态）：写入 customers，线索标记已转化 */
    public function convertLead(CrmLead $lead): Customer
    {
        if ($lead->status === CrmLead::STATUS_CONVERTED && $lead->customer_id) {
            return $lead->customer;
        }

        return DB::transaction(function () use ($lead) {
            $customer = Customer::create([
                'name' => $lead->company ?: $lead->name,
                'contact' => $lead->name,
                'phone' => $lead->phone,
                'email' => $lead->email,
                'address' => null,
                'level' => 'normal',
                'remark' => '由线索转化' . ($lead->source ? "（来源：{$lead->source}）" : ''),
                'is_active' => true,
            ]);
            $lead->update([
                'status' => CrmLead::STATUS_CONVERTED,
                'customer_id' => $customer->id,
            ]);

            return $customer;
        });
    }

    public function createOpportunity(array $data, ?int $userId = null): CrmOpportunity
    {
        return CrmOpportunity::create($data + [
            'stage' => CrmOpportunity::STAGE_PROSPECT,
            'owner_id' => $data['owner_id'] ?? $userId,
        ]);
    }

    public function moveStage(CrmOpportunity $opp, string $stage): CrmOpportunity
    {
        if (array_key_exists($stage, CrmOpportunity::STAGES)) {
            $opp->update(['stage' => $stage]);
        }

        return $opp;
    }

    /** 记一条跟进记录；线索在「新线索」状态被跟及时自动推进为「已接触」 */
    public function logFollowUp($followable, string $type, string $content, ?string $nextAt = null, ?int $userId = null): CrmFollowUp
    {
        $followUp = CrmFollowUp::create([
            'followable_type' => $followable->getMorphClass(),
            'followable_id' => $followable->id,
            'type' => $type,
            'content' => $content,
            'next_at' => $nextAt,
            'user_id' => $userId,
        ]);

        if ($followable instanceof CrmLead && $followable->status === CrmLead::STATUS_NEW) {
            $this->updateLeadStatus($followable, CrmLead::STATUS_CONTACTED);
        }

        return $followUp;
    }
}
