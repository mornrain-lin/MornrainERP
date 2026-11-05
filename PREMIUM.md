# 晨雨ERP · 免费版 / 收费版 边界与交付说明

本文件说明在**源代码公开（GitHub 开源）**前提下，如何**明确划分免费版与收费版功能边界**，
并保障收费逻辑不被公开仓库暴露。

## 核心结论（先说真话）
> 只要收费逻辑也跑在用户机器上且源码公开，技术层面无法做到"绝对不可破解"。
> 本方案的关键不是"让代码不可读"，而是**让收费代码根本不进入公开仓库**——
> 这样"开源"与"暴露收费逻辑"这两个诉求就不再冲突。

## 架构：模型一（WordPress.org 模式）
- **公开仓库 `mornrain/mornrainerp`（MIT）** 只包含：
  - 免费核心：进销存、基础财务、订单、库存、基础报表等；
  - 授权门禁：`LicenseService` / `EnsurePlan` 中间件 / 激活码管理；
  - **锁定桩**：未安装私有包时，收费菜单项展示为"升级"入口（`premium.locked`），点击进入升级引导页，绝不包含任何收费业务逻辑。
- **收费私有包 `mornrain/erp-premium`（proprietary）** 单独私有仓库分发，含：
  - 14 个收费模块（CRM/PM/OA/ADM/MES/EHR/薪资/考勤/招聘/云售后/论坛/问卷/AI/商城）的
    控制器、服务、模型、视图、迁移；
  - 命名空间 `Mornrain\ErpPremium\`，由 `PremiumServiceProvider` 自动注册路由/视图/迁移。

> 因为收费代码在私有仓库、不在公开仓库，任何人 clone 公开仓库都只能得到免费核心。
> 公开仓库里哪怕被改掉 `EnsurePlan` 中间件，也只能解锁一个"什么都没有"的入口——
> 收费逻辑本身从未公开，破解无从谈起。

## 免费版 / 收费版 功能边界
| 维度 | 免费版（公开） | 收费版（私有包） |
|------|---------------|------------------|
| 核心 ERP | 进销存 / 财务 / 订单 / 库存 / 基础报表 | 含免费全部 |
| 组织 | 单组织 | 多组织核算（待开发） |
| 企业套件 | 仅"升级"入口 | CRM/PM/OA/ADM/MES/EHR/薪资/考勤/招聘/云售后/论坛/问卷 |
| 智能 / 商城 | — | AI 经营助手、完整商城 + 营销 |
| 运行依赖 | 纯本地、离线 | 需有效授权（远程验签）+ 私有包代码 |
| 交付 | GitHub 开源 | 购买授权后私有 Composer 仓库分发 |

## 授权与激活流程
1. 用户安装免费版：`composer install && php artisan migrate && php artisan key:generate`。
2. 菜单中收费项为"升级"态；未安装私有包时点击进入 `premium.locked` 引导页。
3. 付费后获私有仓库令牌，按下方"安装收费私有包"安装 `mornrain/erp-premium`。
4. 安装后在「系统 → 激活码管理」粘贴激活码：
   - 激活码格式 `MRERP1.{EDITION}.{EXPIRES}.{NONCE}.{CHECK}`；
   - 采用 Ed25519 签名，**签名私钥仅存于厂商授权服务器**，离线伪造不可行；
   - 激活后对应套餐（pro / enterprise）的路由门禁 `EnsurePlan` 通过，模块解锁。
5. 授权服务器支持吊销与心跳，异常票据可即时停用收费功能。

## 安装收费私有包（付费用户）
令牌**仅在运行时使用**，不要写入仓库或提交到任何公开位置。
```bash
# Linux / macOS
GITHUB_TOKEN=xxxx ./scripts/install-premium.sh

# Windows
set GITHUB_TOKEN=xxxx && scripts\install-premium.bat
```
脚本会：配置私有仓库源 → 用令牌拉取 `mornrain/erp-premium` → `composer require` → 执行迁移。
详见私有包内 `README.md`。

## 纵深防御（不依赖单一手段）
- **L1 远程授权服务器**：私钥不出服务器，JWT 短时效 + 可吊销（见 `config/license.php`、`app/Services/LicenseService.php`）。
- **L2 收费逻辑离岸**：核心代码在私有仓库，公开仓库无收费实现（本文件所述的模型一）。
- **L3 加密模块加载**（可选增强）：对必须在客户端运行的收费代码，可叠加 IonCube / SourceGuardian。
- **L4 完整性自校验**：`LicenseService` 为 fail-closed，异常统一回落免费。
- **L5 法律与商业**：免费版 MIT、收费版专有协议；EULA 明确禁止逆向与转售。

## 当前仓库状态提示
- 收费模块已从 `app/`（控制器/服务/模型）、`resources/views/`、`database/migrations/` **抽离**至
  `packages/mornrain/erp-premium/`（被 `.gitignore` 排除，**不会进入公开提交**）。
- 公开仓库 `routes/web.php` 已移除 14 个收费路由组，仅保留 `premium.locked` 桩。
- `app/Support/Premium.php::installed()` 用于判断私有包是否安装，从而切换菜单锁定态。
- 本文件与 `packages/mornrain/erp-premium/README.md` 需保持同步更新。
