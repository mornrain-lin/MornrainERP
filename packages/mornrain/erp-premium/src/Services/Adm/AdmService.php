<?php

namespace Mornrain\ErpPremium\Services\Adm;

use Mornrain\ErpPremium\Models\AdmAsset;
use Mornrain\ErpPremium\Models\AdmAssetLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * ADM 行政资产服务（资产全生命周期）
 *
 * 状态机（所有流转必须经本服务并留痕）：
 *   idle ─领用→ in_use ─退库→ idle
 *   idle / in_use ─送修→ repairing ─修复→ idle
 *   任意非 retired ─报废→ retired
 */
class AdmService
{
    public function createAsset(User $user, array $data): AdmAsset
    {
        return AdmAsset::create($data + [
            'asset_no' => AdmAsset::nextNo(),
            'status' => AdmAsset::STATUS_IDLE,
            'custodian_id' => $data['custodian_id'] ?? null,
            'created_by' => $user->id,
        ]);
    }

    public function updateAsset(AdmAsset $asset, array $data): AdmAsset
    {
        // 已报废资产只允许改备注类信息，主体字段锁定
        if ($asset->status === AdmAsset::STATUS_RETIRED) {
            $data = array_intersect_key($data, array_flip(['remark']));
        }

        $asset->update($data);

        return $asset;
    }

    /** 领用：闲置 → 在用，登记领用人 */
    public function receive(AdmAsset $asset, User $operator, ?int $targetUserId, ?string $remark = null): AdmAsset
    {
        if ($asset->status !== AdmAsset::STATUS_IDLE) {
            throw new RuntimeException('仅「闲置」状态的资产可领用');
        }

        return $this->transit($asset, AdmAssetLog::ACTION_RECEIVE, AdmAsset::STATUS_IN_USE, $operator, $targetUserId, $remark, true);
    }

    /** 退库：在用 → 闲置，清空保管人 */
    public function return(AdmAsset $asset, User $operator, ?string $remark = null): AdmAsset
    {
        if ($asset->status !== AdmAsset::STATUS_IN_USE) {
            throw new RuntimeException('仅「在用」状态的资产可退库');
        }

        return $this->transit($asset, AdmAssetLog::ACTION_RETURN, AdmAsset::STATUS_IDLE, $operator, null, $remark, false);
    }

    /** 送修：闲置 / 在用 → 维修中 */
    public function repair(AdmAsset $asset, User $operator, ?string $remark = null): AdmAsset
    {
        if (! in_array($asset->status, [AdmAsset::STATUS_IDLE, AdmAsset::STATUS_IN_USE], true)) {
            throw new RuntimeException('仅「闲置 / 在用」状态的资产可送修');
        }

        return $this->transit($asset, AdmAssetLog::ACTION_REPAIR, AdmAsset::STATUS_REPAIRING, $operator, null, $remark, false);
    }

    /** 修复：维修中 → 闲置 */
    public function repairDone(AdmAsset $asset, User $operator, ?string $remark = null): AdmAsset
    {
        if ($asset->status !== AdmAsset::STATUS_REPAIRING) {
            throw new RuntimeException('仅「维修中」状态的资产可确认修复');
        }

        return $this->transit($asset, AdmAssetLog::ACTION_REPAIR_DONE, AdmAsset::STATUS_IDLE, $operator, null, $remark, false);
    }

    /** 报废：任意非已报废 → 已报废，清空保管人 */
    public function retire(AdmAsset $asset, User $operator, ?string $remark = null): AdmAsset
    {
        if ($asset->status === AdmAsset::STATUS_RETIRED) {
            throw new RuntimeException('该资产已报废');
        }

        return $this->transit($asset, AdmAssetLog::ACTION_RETIRE, AdmAsset::STATUS_RETIRED, $operator, null, $remark, false);
    }

    /** 统一流转：写日志 + 改状态 + 维护保管人（同事务） */
    private function transit(
        AdmAsset $asset,
        string $action,
        string $toStatus,
        User $operator,
        ?int $targetUserId,
        ?string $remark,
        bool $setCustodian
    ): AdmAsset {
        return DB::transaction(function () use ($asset, $action, $toStatus, $operator, $targetUserId, $remark, $setCustodian) {
            $asset->logs()->create([
                'action' => $action,
                'operator_id' => $operator->id,
                'target_user_id' => $targetUserId,
                'remark' => $remark,
            ]);

            $asset->update([
                'status' => $toStatus,
                'custodian_id' => $setCustodian ? $targetUserId : null,
            ]);

            return $asset;
        });
    }
}
