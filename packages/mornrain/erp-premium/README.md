# 晨雨ERP 收费版模块包（私有 · proprietary）

> 本包**不进入公开仓库**，仅向已购授权用户通过私有 Composer 仓库分发。
> 公开仓库 `mornrain/mornrainerp`（MIT）只含免费核心 + 授权门禁 + 锁定桩。

## 包含模块
CRM · PM · OA · ADM · MES · EHR（人力）· 薪资 · 多班次考勤 · 招聘 · 云售后 · 论坛 · 问卷 · AI 经营助手 · 商城（含优惠券 / 促销 / 评价）

## 授权与安装（付费用户）
1. 获取私有仓库访问令牌（对 `mornrain-lin/erp-premium` 有 read 权限）。
2. 在项目根目录执行安装脚本（令牌仅运行时使用，不会写入仓库）：
   - Linux/macOS：`GITHUB_TOKEN=xxxx ./scripts/install-premium.sh`
   - Windows：`set GITHUB_TOKEN=xxxx && scripts\install-premium.bat`
3. 执行迁移与激活：
   ```bash
   php artisan migrate --force
   php artisan license:generate --edition=pro     # 或向厂商获取激活码
   php artisan license:activate <激活码>
   ```
4. 在后台「系统 → 激活码管理」确认套餐为 pro / enterprise，对应模块即解锁。

## 命名空间
全部代码位于 `Mornrain\ErpPremium\` 下（控制器 / 服务 / 模型 / 路由 / 视图）。
收费模块依赖公开仓库的免费 `App\` 命名空间（共享模型、基础控制器、工具类等），
但不反向暴露任何免费用户不应获得的逻辑。

## 安全说明
- 源码交付即视为已授权部署；逆向、去除授权、转售均违反许可协议。
- 激活码采用 Ed25519 签名（私钥仅存于厂商授权服务器），离线伪造不可行。
- 请妥善保管私有仓库令牌，勿提交到任何公开位置。
