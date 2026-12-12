# 晨雨ERP · 社区版 / 激活版 功能边界与激活说明

本文件说明统一仓库架构下，如何通过**激活码**控制社区版与激活版功能边界。

## 架构：统一仓库 + 激活码门禁

- **统一开发主库 `mornrain-lin/MornrainERP`（MIT）**：免费核心与收费模块代码**全部内联**在主仓库中。
  公开社区版仓库 `mornrain-lin/MornrainERP-free` 分发同一份代码，付费模块由激活码门禁控制。
- **功能门禁**：由 `LicenseService` + `EnsurePlan` 中间件 + `config/plan.php` 驱动。
  未激活时，所有收费路由返回 403（附「激活码管理」解锁提示），收费菜单项展示为「升级」入口（`premium.locked`）；
  输入激活码（activated）后，路由门禁通过，菜单展示真实模块。

> 代码已内联意味着持有源码者可绕过门禁——这是开源 ERP 的固有取舍。
> 真正的商业防线是**服务端托管**（激活版官方托管）与**法律协议**（激活码许可协议禁止逆向与转售）。

## 社区版 / 激活版 功能边界

套餐等级与额度由 `config/plan.php` 驱动；模块 → 套餐映射见 `config/modules.php`。

| 维度 | 社区版 free | 激活版 activated |
|------|-------------|------------------|
| 订单额度 | 每月 **400 单**（超额阻断新建/导入/拉单，次月 1 日重置） | 不限量 |
| 核心 ERP | 进销存 / 财务 / 订单 / 库存 / 基础报表（30 个核心模块） | 含社区版全部 |
| 多组织核算 | **三级组织 + 数据隔离 + 合并报表**（社区版核心） | 含社区版全部 |
| 电子流程 | 35 个流程模板（社区版核心） | 含社区版全部 |
| 需激活模块 | — | 产品路线图 / 订单导入 / 会员 / 阶梯价 / 询价比价 / 组装拆卸 / 批次追溯（FEFO）/ 质检（IQC/OQC）/ 对账中心 / 付款计划·现金流预测 / 内部往来 / 财务报表 / 合并报表 / 账龄分析 / 信用台账 / 报表设计 / 平台对接 / 操作审计 / 菜单管理 / 组织架构 |
| 企业套件 | 仅「升级」入口 | CRM / PM / MES / ADM / OA / EHR / 多班次考勤 / 薪资 / 招聘 / 云售后 / 论坛 / 问卷 / AI / 商城（含优惠券 / 促销活动 / 商品评价） |
| 运行依赖 | 纯本地、离线 | 需有效激活码（本地校验 fail-closed，买断制永久有效） |

**模块 → 套餐映射（与 `config/modules.php` 一致）**
- `activated`：`roadmap` `orders.import` `retail.members` `price_lists` `rfqs` `warehouses.assemblies`
  `batches` `qc` `finance.reconciliations` `payment_schedules` `intercompany` `reports.finance`
  `reports.business` `consolidation` `finance_gaps.aging` `finance_gaps.credit` `report-design`
  `sync` `audit` `menus` `organizations` `crm` `pm` `mes` `scheduling.load` `adm` `oa` `hr`
  `hr.shifts` `hr.salary` `recruit` `aftersale` `forum` `survey` `ai` `mall`（含
  `mall.coupons` `mall.promotions` `mall.reviews`）
- 其余全部模块（经营 / 零售 / 销售 / 采购 / 仓库 / 财务 / 报表 / 系统 / 流程核心）为**社区版免费**，
  在模块注册表中无 `plan` 属性或为 `free`。

## 多组织核算（社区版核心）

多组织核算属于**社区版能力**，代码完全在仓库内。

**组织模型**：三级树 `集团(group) → 公司(company) → 部门(department)`，用物化路径
`path`（`1/3/7`，含自身 id）存储祖先链，O(1) 取祖先 / 子树。

**数据隔离**：
- 27 张业务表新增 `organization_id`，迁移把既有数据回填到 `ROOT`；
- `BelongsToOrganization` trait 注册全局作用域按当前组织过滤查询；
- `OrgContext` + `OrgContextMiddleware`：按「会话选择 > 用户归属 > 根组织」解析作用域；
- 顶栏提供组织切换器，切换只影响当前会话的数据可见范围。

**合并核算**：跨组织合并报表、内部往来抵消与集团汇总，采用「镜像流水 + 显式抵消登记」。
完整口径见 [CONSOLIDATION.md](CONSOLIDATION.md)。

## 授权与激活流程

1. 用户 clone 社区版仓库：`git clone https://github.com/mornrain-lin/MornrainERP-free.git`。
2. 部署：`composer install && php artisan migrate && php artisan key:generate`。
3. 菜单中收费项为「升级」态；点击进入 `premium.locked` 引导页。
4. 购买后在「系统 → 激活码管理」粘贴激活码：
   - 激活码格式 `MRERP1.ACT.PERP.{8 位随机段}.{8 位校验}`（买断制、永久有效）；
   - **本地校验（fail-closed）**：`CHECK` 是 `sha256(ACT|PERP|随机段|SECRET)` 的前 8 位，
     密钥取自 `LICENSE_SECRET`（必须配置，无默认回退）；
   - 激活后路由门禁 `EnsurePlan` 通过，全部 69 个模块解锁。
5. **密钥生成**：本地密钥工具（keygen）批量生成单一激活码；历史 pro / enterprise /
   permanent 套餐在等级判定中平滑映射为 activated，升级零迁移成本。

## 纵深防御

- **L1 完整性自校验**：`LicenseService` 为 fail-closed，异常统一回落社区版。
- **L2 商业模型**：社区版 MIT 开源；激活码买断解锁全部功能，官方托管（可选）提供
  稳定服务器、自动备份、专属客服与持续迭代——收入来自服务而非代码锁定。
- **L3 法律与商业**：激活码许可协议明确禁止逆向与转售；台账防一密多卖。

## 当前仓库状态

- 免费核心与收费模块代码**全部内联**在主仓库中，`packages/` 目录已移除。
- `routes/web.php` 包含全部免费 + 收费路由，收费路由组带 `plan:activated` 中间件。
- `app/Support/Premium.php::installed()` 始终返回 `true`（代码已内联）。
- `app/Support/MenuConfig.php` 按当前套餐等级决定收费菜单项展示为真实模块或「升级」入口。
