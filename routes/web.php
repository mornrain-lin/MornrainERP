<?php

use App\Http\Controllers\AccountingController;
use App\Http\Controllers\BatchController;
use App\Http\Controllers\FinanceGapController;
use App\Http\Controllers\PaymentScheduleController;
use App\Http\Controllers\PriceListController;
use App\Http\Controllers\QcController;
use App\Http\Controllers\RfqController;
use App\Http\Controllers\SchedulingController;
use App\Http\Controllers\AdmController;
use App\Http\Controllers\AfterSaleController;
use App\Http\Controllers\AiController;
use App\Http\Controllers\CrmController;
use App\Http\Controllers\MarketingController;
use App\Http\Controllers\ForumController;
use App\Http\Controllers\HrController;
use App\Http\Controllers\HrShiftController;
use App\Http\Controllers\MallController;
use App\Http\Controllers\MesController;
use App\Http\Controllers\OaController;
use App\Http\Controllers\PmController;
use App\Http\Controllers\RecruitController;
use App\Http\Controllers\SalaryController;
use App\Http\Controllers\SurveyController;
use App\Http\Controllers\TaxInvoiceController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\ConsolidationController;
use App\Http\Controllers\CostingController;
use App\Http\Controllers\CurrencyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IntercompanyController;
use App\Http\Controllers\InventoryUnrealizedController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\OrgSwitchController;
use App\Http\Controllers\PremiumStubController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\LicenseController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\RetailController;
use App\Http\Controllers\RoadmapController;
use App\Http\Controllers\WorkflowController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\QueryController;
use App\Http\Controllers\RequisitionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReportDesignController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SalesController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\SystemController;
use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\SyncController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 晨雨ERP 路由
|--------------------------------------------------------------------------
| 轻量级跨境电商 ERP
|  · /login 与 /logout 之外，全部路由需要登录
|  · 基础资料（店铺/商品/平台对接）与账号管理额外要求管理员角色
*/

// ---- 登录 / 登出 ----
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:10,1')
    ->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ---- 后台（需登录） ----
Route::middleware(['auth', 'org.context'])->group(function () {

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // ---- 收费模块锁定桩（未安装私有包时展示升级页）----
    Route::get('premium/locked/{module}', [PremiumStubController::class, 'show'])->name('premium.locked');

    // ---- 组织切换（当前会话作用域）----
    Route::post('/org/switch', [OrgSwitchController::class, 'switch'])->name('org.switch');

    // ---- 组织架构管理（org.manage，激活版）----
    Route::prefix('organizations')->name('organizations.')->middleware(['permission:org.manage', 'plan:activated'])->group(function () {
        Route::get('/', [OrganizationController::class, 'index'])->name('index');
        Route::get('/create', [OrganizationController::class, 'create'])->name('create');
        Route::post('/', [OrganizationController::class, 'store'])->name('store');
        Route::get('/rebuild', [OrganizationController::class, 'rebuild'])->name('rebuild');
        Route::get('/{organization}/edit', [OrganizationController::class, 'edit'])->name('edit');
        Route::put('/{organization}', [OrganizationController::class, 'update'])->name('update');
        Route::delete('/{organization}', [OrganizationController::class, 'destroy'])->name('destroy');
    });

    // ---- 产品路线图 / 模块总览（激活版）----
    Route::get('/roadmap', [RoadmapController::class, 'index'])->middleware('plan:activated')->name('roadmap');

    // ---- 综合查询（全员可用；资金流水组仅管理员命中）----
    Route::get('/query', [QueryController::class, 'index'])->name('query.index');
    Route::get('/query/export', [QueryController::class, 'export'])->name('query.export');

    // ---- 订单管理 ----
    Route::prefix('orders')->name('orders.')->group(function () {
        Route::get('/', [OrderController::class, 'index'])->name('index');
        Route::get('/create', [OrderController::class, 'create'])->name('create');
        Route::post('/', [OrderController::class, 'store'])->name('store');
        Route::get('/import', [OrderController::class, 'importForm'])->middleware('plan:activated')->name('import.form');
        Route::post('/import', [OrderController::class, 'import'])->middleware('plan:activated')->name('import');
        Route::get('/export', [OrderController::class, 'export'])->name('export');
        Route::post('/batch-ship', [OrderController::class, 'batchShip'])->name('batch-ship');
        Route::get('/{order}', [OrderController::class, 'show'])->name('show');
        Route::get('/{order}/edit', [OrderController::class, 'edit'])->name('edit');
        Route::put('/{order}', [OrderController::class, 'update'])->name('update');
        Route::delete('/{order}', [OrderController::class, 'destroy'])->name('destroy');
        Route::post('/{order}/status', [OrderController::class, 'updateStatus'])->name('status');
        Route::post('/{order}/ship', [OrderController::class, 'ship'])->name('ship');
    });

    // ---- 库存与采购 ----
    Route::prefix('inventory')->name('inventory.')->group(function () {
        Route::get('/', [InventoryController::class, 'index'])->name('index');
        Route::post('/{product}/adjust', [InventoryController::class, 'adjust'])->name('adjust');
    });

    // ---- 采购管理（purchases.view） ----
    Route::prefix('purchases')->name('purchases.')->middleware('permission:purchases.view')->group(function () {
        Route::get('/', [PurchaseController::class, 'index'])->name('index');
        Route::get('/create', [PurchaseController::class, 'create'])->name('create');
        Route::post('/', [PurchaseController::class, 'store'])->name('store');
        Route::post('/from-suggestions', [PurchaseController::class, 'fromSuggestions'])->name('from-suggestions');
        Route::get('/{purchaseOrder}', [PurchaseController::class, 'show'])->name('show');
        Route::get('/{purchaseOrder}/edit', [PurchaseController::class, 'edit'])->name('edit');
        Route::put('/{purchaseOrder}', [PurchaseController::class, 'update'])->name('update');
        Route::delete('/{purchaseOrder}', [PurchaseController::class, 'destroy'])->name('destroy');
        Route::post('/{purchaseOrder}/receive', [PurchaseController::class, 'receive'])->name('receive');
        Route::post('/{purchaseOrder}/place', [PurchaseController::class, 'place'])->name('place');
        Route::post('/{purchaseOrder}/cancel', [PurchaseController::class, 'cancel'])->name('cancel');
    });

    // ---- 询价比价（purchases.view，激活版） ----
    Route::prefix('rfqs')->name('rfqs.')->middleware(['permission:purchases.view', 'plan:activated'])->group(function () {
        Route::get('/', [RfqController::class, 'index'])->name('index');
        Route::get('/create', [RfqController::class, 'create'])->name('create');
        Route::post('/', [RfqController::class, 'store'])->name('store');
        Route::get('/compare', [RfqController::class, 'compare'])->name('compare');
        Route::get('/{rfq}', [RfqController::class, 'show'])->name('show');
        Route::post('/{rfq}/award', [RfqController::class, 'award'])->name('award');
    });

    // ---- 质检（IQC 来料检 / OQC 出货检，inventory.view，激活版） ----
    Route::prefix('qc')->name('qc.')->middleware(['permission:inventory.view', 'plan:activated'])->group(function () {
        Route::get('/', [QcController::class, 'index'])->name('index');
        Route::get('/create', [QcController::class, 'create'])->name('create');
        Route::post('/', [QcController::class, 'store'])->name('store');
        Route::get('/{inspection}', [QcController::class, 'show'])->name('show');
        Route::post('/{inspection}/judge', [QcController::class, 'judge'])->name('judge');
        Route::post('/{inspection}/disposition', [QcController::class, 'disposition'])->name('disposition');
    });

    // ---- 客户价格清单（阶梯价，sales.view，激活版） ----
    Route::prefix('price-lists')->name('price_lists.')->middleware(['permission:sales.view', 'plan:activated'])->group(function () {
        Route::get('/', [PriceListController::class, 'index'])->name('index');
        Route::get('/resolve', [PriceListController::class, 'resolve'])->name('resolve');
        Route::post('/', [PriceListController::class, 'store'])->name('store');
        Route::post('/tiers/{tier}/toggle', [PriceListController::class, 'toggle'])->name('tiers.toggle');
    });

    // ---- 应收应付账龄 + 客户信用（reports.finance，激活版） ----
    Route::prefix('finance-gaps')->name('finance_gaps.')->middleware(['permission:reports.finance', 'plan:activated'])->group(function () {
        Route::get('/aging', [FinanceGapController::class, 'aging'])->name('aging');
        Route::get('/credit', [FinanceGapController::class, 'credit'])->name('credit');
    });

    // ---- 付款计划 / 现金流预测（finance.flow，激活版） ----
    Route::prefix('payment-schedules')->name('payment_schedules.')->middleware(['permission:finance.flow', 'plan:activated'])->group(function () {
        Route::get('/', [PaymentScheduleController::class, 'index'])->name('index');
        Route::get('/create', [PaymentScheduleController::class, 'create'])->name('create');
        Route::post('/', [PaymentScheduleController::class, 'store'])->name('store');
        Route::post('/{schedule}/settle', [PaymentScheduleController::class, 'settle'])->name('settle');
        Route::post('/{schedule}/cancel', [PaymentScheduleController::class, 'cancel'])->name('cancel');
    });

    // ---- 批次追溯 / FEFO 发料（inventory.view，激活版） ----
    Route::prefix('batches')->name('batches.')->middleware(['permission:inventory.view', 'plan:activated'])->group(function () {
        Route::get('/', [BatchController::class, 'index'])->name('index');
        Route::get('/create', [BatchController::class, 'create'])->name('create');
        Route::post('/', [BatchController::class, 'store'])->name('store');
        Route::post('/issue', [BatchController::class, 'issue'])->name('issue');
        Route::post('/expire-scan', [BatchController::class, 'expireScan'])->name('expire');
        Route::get('/{batch}', [BatchController::class, 'trace'])->name('trace');
    });

    // ---- 轻量 APS 排产（mes.view，激活版） ----
    Route::prefix('scheduling')->name('scheduling.')->middleware(['permission:mes.view', 'plan:activated'])->group(function () {
        Route::get('/', [SchedulingController::class, 'load'])->name('load');
        Route::post('/plan', [SchedulingController::class, 'plan'])->name('plan');
    });

    // ---- 请购申请（purchases.view） ----
    Route::prefix('requisitions')->name('requisitions.')->middleware('permission:purchases.view')->group(function () {
        Route::get('/', [RequisitionController::class, 'index'])->name('index');
        Route::get('/create', [RequisitionController::class, 'create'])->name('create');
        Route::post('/', [RequisitionController::class, 'store'])->name('store');
        Route::get('/{requisition}', [RequisitionController::class, 'show'])->name('show');
        Route::get('/{requisition}/edit', [RequisitionController::class, 'edit'])->name('edit');
        Route::put('/{requisition}', [RequisitionController::class, 'update'])->name('update');
        Route::delete('/{requisition}', [RequisitionController::class, 'destroy'])->name('destroy');
        Route::post('/{requisition}/submit', [RequisitionController::class, 'submit'])->name('submit');
        Route::post('/{requisition}/cancel', [RequisitionController::class, 'cancel'])->name('cancel');
        Route::post('/{requisition}/convert', [RequisitionController::class, 'convert'])->name('convert');
    });

    // ---- 物流轨迹回写 ----
    Route::prefix('shipments')->name('shipments.')->group(function () {
        Route::post('/track-all', [ShipmentController::class, 'trackAll'])->name('track-all');
        Route::post('/{shipment}/track', [ShipmentController::class, 'track'])->name('track');
    });

    // ---- 平台对接（sync.manage，激活版） ----
    Route::prefix('sync')->name('sync.')->middleware(['permission:sync.manage', 'plan:activated'])->group(function () {
        Route::get('/', [SyncController::class, 'index'])->name('index');
        Route::put('/{shop}/config', [SyncController::class, 'saveConfig'])->name('config');
        Route::post('/{shop}/run', [SyncController::class, 'run'])->name('run');
        Route::post('/run-all', [SyncController::class, 'runAll'])->name('run-all');
    });

    // ---- 基础资料（管理员） ----
    Route::resource('shops', ShopController::class)->except(['show'])->middleware('admin');
    Route::resource('products', ProductController::class)->except(['show'])->middleware('admin');
    Route::resource('suppliers', SupplierController::class)->except(['show'])->middleware('admin');
    Route::post('suppliers/{supplier}/toggle', [SupplierController::class, 'toggle'])
        ->middleware('admin')
        ->name('suppliers.toggle');

    // ---- 报表 ----
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('profit', [ReportController::class, 'profit'])->name('profit');
        Route::get('export', [ReportController::class, 'export'])->name('export');
        // 财务报表与经营报表含资金 / 经营敏感数据，仅授权用户可用（激活版）
        Route::middleware(['permission:reports.finance', 'plan:activated'])->group(function () {
            Route::get('finance', [ReportController::class, 'finance'])->name('finance');
            Route::get('finance/export', [ReportController::class, 'financeExport'])->name('finance.export');
            Route::get('business', [ReportController::class, 'business'])->name('business');
        });
    });

    // ---- 跨组织合并核算（激活版）----
    // 合并报表只读汇总；内部往来登记会写一对镜像流水，是合并抵消的唯一依据。
    Route::prefix('consolidation')->name('consolidation.')
        ->middleware(['permission:consolidation.view', 'plan:activated'])->group(function () {
            Route::get('/', [ConsolidationController::class, 'index'])->name('index');
            Route::get('export', [ConsolidationController::class, 'export'])->name('export');
            Route::get('snapshots', [ConsolidationController::class, 'snapshots'])->name('snapshots');
            Route::post('snapshot', [ConsolidationController::class, 'snapshot'])->name('snapshot.store');
            Route::get('snapshot/{snapshot}', [ConsolidationController::class, 'showSnapshot'])->name('snapshot.show');
            Route::get('inventory-unrealized', [InventoryUnrealizedController::class, 'index'])->name('inventory');
            Route::post('inventory-unrealized', [InventoryUnrealizedController::class, 'store'])->name('inventory.store');
            Route::delete('inventory-unrealized/{inventory}', [InventoryUnrealizedController::class, 'destroy'])->name('inventory.destroy');
        });

    Route::prefix('intercompany')->name('intercompany.')
        ->middleware(['permission:intercompany.manage', 'plan:activated'])->group(function () {
            Route::get('/', [IntercompanyController::class, 'index'])->name('index');
            Route::post('/', [IntercompanyController::class, 'store'])->name('store');
            Route::post('{transaction}/cancel', [IntercompanyController::class, 'cancel'])->name('cancel');
        });

    // ---- 系统状态（管理员） ----
    Route::prefix('system')->name('system.')->middleware('admin')->group(function () {
        Route::get('status', [SystemController::class, 'status'])->name('status');
        Route::post('clear-cache', [SystemController::class, 'clearCache'])->name('clear-cache');
    });

    // ---- 账号与密码 ----
    Route::get('/password', [AuthController::class, 'passwordForm'])->name('password.form');
    Route::put('/password', [AuthController::class, 'updatePassword'])->name('password.update');

    Route::prefix('users')->name('users.')->middleware('permission:users.manage')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::post('/{user}/toggle', [UserController::class, 'toggle'])->name('toggle');
        Route::put('/{user}/password', [UserController::class, 'resetPassword'])->name('password');
        Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');
    });

    // ---- 操作审计（audit.view，激活版） ----
    Route::prefix('audit')->name('audit.')->middleware(['permission:audit.view', 'plan:activated'])->group(function () {
        Route::get('/', [AuditController::class, 'index'])->name('index');
    });

    // ---- 角色权限 / 系统参数（仅管理员） ----
    Route::prefix('roles')->name('roles.')->middleware('admin')->group(function () {
        Route::get('/', [RoleController::class, 'index'])->name('index');
        Route::post('/', [RoleController::class, 'store'])->name('store');
        Route::put('/{role}', [RoleController::class, 'update'])->name('update');
        Route::delete('/{role}', [RoleController::class, 'destroy'])->name('destroy');
        Route::post('/{role}/permissions', [RoleController::class, 'permissions'])->name('permissions');
        Route::post('/assign', [RoleController::class, 'assignUser'])->name('assign');
    });

    Route::prefix('settings')->name('settings.')->middleware('admin')->group(function () {
        Route::get('/', [SettingsController::class, 'index'])->name('index');
        Route::put('/', [SettingsController::class, 'update'])->name('update');
    });

    // ---- 菜单管理（仅管理员；激活版；config/modules.php 之上的覆盖式配置） ----
    Route::prefix('menus')->name('menus.')->middleware(['admin', 'plan:activated'])->group(function () {
        Route::get('/', [MenuController::class, 'index'])->name('index');
        Route::post('/', [MenuController::class, 'store'])->name('store');
        Route::post('/custom', [MenuController::class, 'customStore'])->name('custom.store');
        Route::post('/custom/{index}/remove', [MenuController::class, 'customRemove'])->name('custom.remove');
        Route::post('/reset', [MenuController::class, 'reset'])->name('reset');
    });

    // ---- 模块落地页（规划中模块说明页，避免侧边栏 404） ----
    Route::get('module/{key}', [ModuleController::class, 'hub'])->name('module.hub');

    // ---- 激活码 / 套餐管理（仅管理员；激活端点带 throttle:10,1 防爆破） ----
    Route::middleware(['auth', 'admin'])->group(function () {
        Route::get('/license', [LicenseController::class, 'index'])->name('license.index');
        Route::get('/license/keys', [LicenseController::class, 'keys'])->name('license.keys');
        Route::get('/license/status', [LicenseController::class, 'status'])->name('license.status');
        Route::post('/license/activate', [LicenseController::class, 'activate'])->name('license.activate')->middleware('throttle:10,1');
        Route::delete('/license', [LicenseController::class, 'destroy'])->name('license.destroy');
    });

    // ---- 电子审批流（50+ 电子流程） ----
    Route::prefix('workflows')->name('workflows.')->group(function () {
        Route::get('/', [WorkflowController::class, 'index'])->name('index');
        Route::get('/todo', [WorkflowController::class, 'todo'])->name('todo');
        Route::get('/my', [WorkflowController::class, 'my'])->name('my');
        Route::get('/create/{key}', [WorkflowController::class, 'create'])->name('create');
        Route::post('/', [WorkflowController::class, 'store'])->name('store');
        Route::get('/{instance}', [WorkflowController::class, 'show'])->name('show');
        Route::post('/{instance}/approve', [WorkflowController::class, 'approve'])->name('approve');
        Route::post('/{instance}/reject', [WorkflowController::class, 'reject'])->name('reject');
    });

    // ---- 仓库管理（inventory.view） ----
    Route::prefix('warehouses')->name('warehouses.')->middleware('permission:inventory.view')->group(function () {
        Route::get('/', [WarehouseController::class, 'index'])->name('index');
        Route::post('/', [WarehouseController::class, 'storeWarehouse'])->name('store');
        Route::post('/{warehouse}/default', [WarehouseController::class, 'setDefault'])->name('default');
        Route::delete('/{warehouse}', [WarehouseController::class, 'destroyWarehouse'])->name('destroy');
        Route::get('/transfers', [WarehouseController::class, 'transfers'])->name('transfers.index');
        Route::get('/transfers/create', [WarehouseController::class, 'transferCreate'])->name('transfers.create');
        Route::post('/transfers', [WarehouseController::class, 'transferStore'])->name('transfers.store');
        Route::get('/transfers/{transfer}', [WarehouseController::class, 'transferShow'])->name('transfers.show');
        Route::post('/transfers/{transfer}/complete', [WarehouseController::class, 'transferComplete'])->name('transfers.complete');
        Route::post('/transfers/{transfer}/cancel', [WarehouseController::class, 'transferCancel'])->name('transfers.cancel');
        // 组装拆卸（激活版）
        Route::get('/assemblies', [WarehouseController::class, 'assemblies'])->middleware('plan:activated')->name('assemblies.index');
        Route::get('/assemblies/create', [WarehouseController::class, 'assemblyCreate'])->middleware('plan:activated')->name('assemblies.create');
        Route::post('/assemblies', [WarehouseController::class, 'assemblyStore'])->middleware('plan:activated')->name('assemblies.store');
        Route::get('/assemblies/{assembly}', [WarehouseController::class, 'assemblyShow'])->middleware('plan:activated')->name('assemblies.show');
        Route::post('/assemblies/{assembly}/complete', [WarehouseController::class, 'assemblyComplete'])->middleware('plan:activated')->name('assemblies.complete');
        Route::post('/assemblies/{assembly}/cancel', [WarehouseController::class, 'assemblyCancel'])->middleware('plan:activated')->name('assemblies.cancel');
        Route::get('/other', [WarehouseController::class, 'otherForm'])->name('other.form');
        Route::post('/other', [WarehouseController::class, 'otherStore'])->name('other.store');
        Route::get('/stocktake', [WarehouseController::class, 'stocktakeForm'])->name('stocktake.form');
        Route::post('/stocktake', [WarehouseController::class, 'stocktakeStore'])->name('stocktake.store');
    });

    // ---- 财务管理（finance.view，写操作按细粒度权限）----
    Route::prefix('finance')->name('finance.')->middleware('permission:finance.view')->group(function () {
        Route::get('/', [FinanceController::class, 'index'])->name('index');
        // 资金账户
        Route::get('/accounts', [FinanceController::class, 'accounts'])->name('accounts');
        Route::middleware('permission:finance.account')->group(function () {
            Route::post('/accounts', [FinanceController::class, 'accountStore'])->name('accounts.store');
            Route::post('/accounts/{account}/toggle', [FinanceController::class, 'accountToggle'])->name('accounts.toggle');
            Route::delete('/accounts/{account}', [FinanceController::class, 'accountDestroy'])->name('accounts.destroy');
        });
        // 收支流水
        Route::get('/flows', [FinanceController::class, 'flows'])->name('flows');
        Route::middleware('permission:finance.flow')->group(function () {
            Route::post('/flows', [FinanceController::class, 'flowStore'])->name('flows.store');
            Route::delete('/flows/{flow}', [FinanceController::class, 'flowDestroy'])->name('flows.destroy');
        });
        // 账务台账
        Route::get('/ledger', [FinanceController::class, 'ledger'])->name('ledger');
        Route::get('/ledger/export', [FinanceController::class, 'ledgerExport'])->name('ledger.export');
        // 预付款 / 预收款
        Route::get('/prepayments', [FinanceController::class, 'prepayments'])->name('prepayments');
        Route::middleware('permission:finance.prepay')->group(function () {
            Route::post('/prepayments', [FinanceController::class, 'prepayStore'])->name('prepayments.store');
            Route::post('/prepayments/{prepay}/apply', [FinanceController::class, 'prepayApply'])->name('prepayments.apply');
            Route::post('/prepayments/{prepay}/cancel', [FinanceController::class, 'prepayCancel'])->name('prepayments.cancel');
        });
        // 对账（激活版）
        Route::get('/reconciliations', [FinanceController::class, 'reconciliations'])->middleware('plan:activated')->name('reconciliations');
        Route::middleware(['permission:finance.reconcile', 'plan:activated'])->group(function () {
            Route::post('/reconciliations', [FinanceController::class, 'reconcileStore'])->name('reconciliations.store');
        });
    });

    // ---- 多币种（currency.view，汇率登记需 currency.rate）----
    Route::prefix('currencies')->name('currencies.')->middleware('permission:currency.view')->group(function () {
        Route::get('/', [CurrencyController::class, 'index'])->name('index');
        Route::middleware('permission:currency.rate')->group(function () {
            Route::post('/rates', [CurrencyController::class, 'rateStore'])->name('rates.store');
        });
    });

    // ---- 预算与固资折旧（budget.view，计提需 budget.depreciate）----
    Route::prefix('budgets')->name('budgets.')->middleware('permission:budget.view')->group(function () {
        Route::get('/', [BudgetController::class, 'index'])->name('index');
        Route::post('/', [BudgetController::class, 'budgetStore'])->name('store');
        Route::post('/assets/{asset}/depreciate', [BudgetController::class, 'depreciate'])
            ->middleware('permission:budget.depreciate')->name('depreciate');
    });

    // ---- 税务发票（invoice.view，开具/作废需 invoice.issue）----
    Route::prefix('tax-invoices')->name('tax_invoices.')->middleware('permission:invoice.view')->group(function () {
        Route::get('/', [TaxInvoiceController::class, 'index'])->name('index');
        Route::middleware('permission:invoice.issue')->group(function () {
            Route::post('/', [TaxInvoiceController::class, 'store'])->name('store');
            Route::post('/{invoice}/void', [TaxInvoiceController::class, 'void'])->name('void');
        });
    });

    // ---- 标准成本与 MRP（costing.view，MRP 运算需 costing.mrp）----
    Route::prefix('costing')->name('costing.')->middleware('permission:costing.view')->group(function () {
        Route::get('/', [CostingController::class, 'index'])->name('index');
        Route::post('/boms', [CostingController::class, 'bomStore'])->name('bom.store');
        Route::middleware('permission:costing.mrp')->group(function () {
            Route::post('/mrp/run', [CostingController::class, 'mrpRun'])->name('mrp.run');
        });
    });

    // ---- 总账会计（accounting.view，写操作按细粒度权限）----
    Route::prefix('accounting')->name('accounting.')->middleware('permission:accounting.view')->group(function () {
        Route::get('/', [AccountingController::class, 'index'])->name('index');
        Route::get('/accounts', [AccountingController::class, 'accounts'])->name('accounts');
        Route::middleware('permission:accounting.account')->group(function () {
            Route::post('/accounts', [AccountingController::class, 'accountStore'])->name('accounts.store');
        });
        Route::post('/vouchers', [AccountingController::class, 'voucherCreate'])->name('voucher.store');
        Route::post('/vouchers/{voucher}/post', [AccountingController::class, 'voucherPost'])->name('voucher.post');
        Route::post('/vouchers/{voucher}/void', [AccountingController::class, 'voucherVoid'])->name('voucher.void');
        Route::post('/close', [AccountingController::class, 'closePeriod'])->name('close');
    });

    // ---- 销售管理（sales.view）----
    Route::prefix('sales')->name('sales.')->middleware('permission:sales.view')->group(function () {
        // 客户
        Route::get('/customers', [SalesController::class, 'customers'])->name('customers');
        Route::post('/customers', [SalesController::class, 'customerStore'])->name('customers.store');
        Route::post('/customers/{customer}/toggle', [SalesController::class, 'customerToggle'])->name('customers.toggle');
        Route::delete('/customers/{customer}', [SalesController::class, 'customerDestroy'])->name('customers.destroy');
        // 销售订单
        Route::get('/orders', [SalesController::class, 'orders'])->name('orders');
        Route::get('/orders/create', [SalesController::class, 'orderCreate'])->name('orders.create');
        Route::post('/orders', [SalesController::class, 'orderStore'])->name('orders.store');
        Route::get('/orders/{order}', [SalesController::class, 'orderShow'])->name('orders.show');
        Route::post('/orders/{order}/confirm', [SalesController::class, 'orderConfirm'])->name('orders.confirm');
        Route::post('/orders/{order}/ship', [SalesController::class, 'orderShip'])->name('orders.ship');
        Route::post('/orders/{order}/complete', [SalesController::class, 'orderComplete'])->name('orders.complete');
        Route::post('/orders/{order}/cancel', [SalesController::class, 'orderCancel'])->name('orders.cancel');
        Route::post('/orders/{order}/pay', [SalesController::class, 'orderPay'])->name('orders.pay');
        // 报价单
        Route::get('/quotes', [SalesController::class, 'quotes'])->name('quotes');
        Route::get('/quotes/create', [SalesController::class, 'quoteCreate'])->name('quotes.create');
        Route::post('/quotes', [SalesController::class, 'quoteStore'])->name('quotes.store');
        Route::get('/quotes/{quote}', [SalesController::class, 'quoteShow'])->name('quotes.show');
        Route::post('/quotes/{quote}/status', [SalesController::class, 'quoteStatus'])->name('quotes.status');
        Route::post('/quotes/{quote}/convert', [SalesController::class, 'quoteConvert'])->name('quotes.convert');
        // 销售退货
        Route::get('/returns', [SalesController::class, 'returns'])->name('returns');
        Route::get('/returns/select', [SalesController::class, 'returnSelect'])->name('returns.select');
        Route::get('/returns/create/{order}', [SalesController::class, 'returnCreate'])->name('returns.create');
        Route::post('/returns/{order}', [SalesController::class, 'returnStore'])->name('returns.store');
        Route::get('/returns/{return}', [SalesController::class, 'returnShow'])->name('returns.show');
        Route::post('/returns/{return}/stock', [SalesController::class, 'returnStock'])->name('returns.stock');
        Route::post('/returns/{return}/refund', [SalesController::class, 'returnRefund'])->name('returns.refund');
        Route::post('/returns/{return}/cancel', [SalesController::class, 'returnCancel'])->name('returns.cancel');
    });

    // ---- 零售管理（retail.view；会员为激活版）----
    Route::prefix('retail')->name('retail.')->middleware('permission:retail.view')->group(function () {
        // 会员（激活版）
        Route::get('/members', [RetailController::class, 'members'])->middleware('plan:activated')->name('members');
        Route::post('/members', [RetailController::class, 'memberStore'])->middleware('plan:activated')->name('members.store');
        Route::post('/members/{member}/topup', [RetailController::class, 'memberTopUp'])->middleware('plan:activated')->name('members.topup');
        Route::post('/members/{member}/toggle', [RetailController::class, 'memberToggle'])->middleware('plan:activated')->name('members.toggle');
        // 门店开单
        Route::get('/pos', [RetailController::class, 'pos'])->name('pos');
        Route::post('/pos', [RetailController::class, 'posStore'])->name('pos.store');
        // 零售单 / 退货
        Route::get('/sales', [RetailController::class, 'sales'])->name('sales');
        Route::get('/sales/{sale}', [RetailController::class, 'saleShow'])->name('sales.show');
        Route::post('/sales/{sale}/refund', [RetailController::class, 'saleRefund'])->name('sales.refund');
        Route::get('/returns', [RetailController::class, 'returns'])->name('returns');
    });

    // ================================================================
    // 企业套件（激活版，激活码门禁控制）
    // 代码已内联至主仓库；功能可用性由 LicenseService + EnsurePlan 中间件控制。
    // ================================================================

    // ---- CRM 客户关系（crm.view）----
    Route::prefix('crm')->name('crm.')->middleware(['permission:crm.view', 'plan:activated'])->group(function () {
        Route::get('/', [CrmController::class, 'index'])->name('index');
        Route::get('/leads', [CrmController::class, 'leads'])->name('leads');
        Route::get('/leads/create', [CrmController::class, 'leadCreate'])->name('leads.create');
        Route::post('/leads', [CrmController::class, 'leadStore'])->name('leads.store');
        Route::get('/leads/{lead}', [CrmController::class, 'leadShow'])->name('leads.show');
        Route::post('/leads/{lead}/status', [CrmController::class, 'leadStatus'])->name('leads.status');
        Route::post('/leads/{lead}/convert', [CrmController::class, 'leadConvert'])->name('leads.convert');
        Route::get('/opportunities', [CrmController::class, 'opportunities'])->name('opportunities');
        Route::get('/opportunities/create', [CrmController::class, 'opportunityCreate'])->name('opportunities.create');
        Route::post('/opportunities', [CrmController::class, 'opportunityStore'])->name('opportunities.store');
        Route::get('/opportunities/{opp}', [CrmController::class, 'opportunityShow'])->name('opportunities.show');
        Route::post('/opportunities/{opp}/stage', [CrmController::class, 'opportunityStage'])->name('opportunities.stage');
        Route::post('/followups', [CrmController::class, 'followUpStore'])->name('followups.store');

        // ---- 营销自动化（活动 / 分群触达 / 线索评分 / ROI）----
        Route::get('/marketing', [MarketingController::class, 'index'])->name('marketing');
        Route::get('/marketing/create', [MarketingController::class, 'create'])->name('marketing.create');
        Route::post('/marketing', [MarketingController::class, 'store'])->name('marketing.store');
        Route::get('/marketing/{campaign}', [MarketingController::class, 'show'])->name('marketing.show');
        Route::post('/marketing/{campaign}/start', [MarketingController::class, 'start'])->name('marketing.start');
        Route::post('/marketing/{campaign}/pause', [MarketingController::class, 'pause'])->name('marketing.pause');
        Route::post('/marketing/{campaign}/end', [MarketingController::class, 'end'])->name('marketing.end');
        Route::post('/marketing/rescore', [MarketingController::class, 'rescore'])->name('marketing.rescore');
    });

    // ---- PM 项目管理（pm.view）----
    Route::prefix('pm')->name('pm.')->middleware(['permission:pm.view', 'plan:activated'])->group(function () {
        Route::get('/', [PmController::class, 'index'])->name('index');
        Route::get('/create', [PmController::class, 'create'])->name('create');
        Route::post('/', [PmController::class, 'store'])->name('store');
        Route::get('/{project}', [PmController::class, 'show'])->name('show');
        Route::get('/{project}/edit', [PmController::class, 'edit'])->name('edit');
        Route::put('/{project}', [PmController::class, 'update'])->name('update');
        Route::delete('/{project}', [PmController::class, 'destroy'])->name('destroy');
        Route::post('/{project}/move-status', [PmController::class, 'moveStatus'])->name('move-status');
        Route::post('/{project}/tasks', [PmController::class, 'taskStore'])->name('tasks.store');
        Route::post('/tasks/{task}/move', [PmController::class, 'taskMove'])->name('tasks.move');
        Route::put('/tasks/{task}', [PmController::class, 'taskUpdate'])->name('tasks.update');
        Route::delete('/tasks/{task}', [PmController::class, 'taskDestroy'])->name('tasks.destroy');
        Route::post('/times', [PmController::class, 'timeStore'])->name('times.store');
        Route::delete('/times/{timesheet}', [PmController::class, 'timeDestroy'])->name('times.destroy');
    });

    // ---- OA 办公（oa.view）----
    Route::prefix('oa')->name('oa.')->middleware(['permission:oa.view', 'plan:activated'])->group(function () {
        Route::get('/', [OaController::class, 'index'])->name('index');
        Route::get('/announcements', [OaController::class, 'announcements'])->name('announcements');
        Route::get('/announcements/create', [OaController::class, 'announcementCreate'])->name('announcements.create');
        Route::post('/announcements', [OaController::class, 'announcementStore'])->name('announcements.store');
        Route::get('/announcements/{announcement}', [OaController::class, 'announcementShow'])->name('announcements.show');
        Route::get('/announcements/{announcement}/edit', [OaController::class, 'announcementEdit'])->name('announcements.edit');
        Route::put('/announcements/{announcement}', [OaController::class, 'announcementUpdate'])->name('announcements.update');
        Route::post('/announcements/{announcement}/publish', [OaController::class, 'announcementPublish'])->name('announcements.publish');
        Route::post('/announcements/{announcement}/unpublish', [OaController::class, 'announcementUnpublish'])->name('announcements.unpublish');
        Route::post('/announcements/{announcement}/pin', [OaController::class, 'announcementPin'])->name('announcements.pin');
        Route::delete('/announcements/{announcement}', [OaController::class, 'announcementDestroy'])->name('announcements.destroy');
        Route::get('/schedules', [OaController::class, 'schedules'])->name('schedules');
        Route::get('/schedules/create', [OaController::class, 'scheduleCreate'])->name('schedules.create');
        Route::post('/schedules', [OaController::class, 'scheduleStore'])->name('schedules.store');
        Route::get('/schedules/{schedule}/edit', [OaController::class, 'scheduleEdit'])->name('schedules.edit');
        Route::put('/schedules/{schedule}', [OaController::class, 'scheduleUpdate'])->name('schedules.update');
        Route::delete('/schedules/{schedule}', [OaController::class, 'scheduleDestroy'])->name('schedules.destroy');
    });

    // ---- ADM 行政 · 资产管理（adm.view）----
    Route::prefix('adm')->name('adm.')->middleware(['permission:adm.view', 'plan:activated'])->group(function () {
        Route::get('/', [AdmController::class, 'index'])->name('index');
        Route::get('/create', [AdmController::class, 'create'])->name('create');
        Route::post('/', [AdmController::class, 'store'])->name('store');
        Route::get('/{asset}', [AdmController::class, 'show'])->name('show');
        Route::get('/{asset}/edit', [AdmController::class, 'edit'])->name('edit');
        Route::put('/{asset}', [AdmController::class, 'update'])->name('update');
        Route::delete('/{asset}', [AdmController::class, 'destroy'])->name('destroy');
        Route::post('/{asset}/receive', [AdmController::class, 'receive'])->name('receive');
        Route::post('/{asset}/return', [AdmController::class, 'returnAsset'])->name('return');
        Route::post('/{asset}/repair', [AdmController::class, 'repair'])->name('repair');
        Route::post('/{asset}/repair-done', [AdmController::class, 'repairDone'])->name('repair-done');
        Route::post('/{asset}/retire', [AdmController::class, 'retire'])->name('retire');
    });

    // ---- MES 制造执行（mes.view）----
    Route::prefix('mes')->name('mes.')->middleware(['permission:mes.view', 'plan:activated'])->group(function () {
        Route::get('/', [MesController::class, 'index'])->name('index');
        Route::get('/create', [MesController::class, 'create'])->name('create');
        Route::post('/', [MesController::class, 'store'])->name('store');
        Route::get('/{workOrder}', [MesController::class, 'show'])->name('show');
        Route::get('/{workOrder}/edit', [MesController::class, 'edit'])->name('edit');
        Route::put('/{workOrder}', [MesController::class, 'update'])->name('update');
        Route::post('/{workOrder}/submit', [MesController::class, 'submit'])->name('submit');
        Route::post('/{workOrder}/start', [MesController::class, 'start'])->name('start');
        Route::post('/{workOrder}/complete', [MesController::class, 'complete'])->name('complete');
        Route::post('/{workOrder}/reopen', [MesController::class, 'reopen'])->name('reopen');
        Route::post('/{workOrder}/cancel', [MesController::class, 'cancel'])->name('cancel');
        Route::delete('/{workOrder}', [MesController::class, 'destroy'])->name('destroy');
        Route::post('/{workOrder}/operation', [MesController::class, 'reportOperation'])->name('operation.report');
        Route::post('/{workOrder}/issue', [MesController::class, 'issueMaterial'])->name('issue');
        Route::post('/{workOrder}/return', [MesController::class, 'returnMaterial'])->name('return');
        Route::post('/{workOrder}/qc', [MesController::class, 'recordQc'])->name('qc');
    });

    // ---- 人力资源（hr.view）----
    Route::prefix('hr')->name('hr.')->middleware(['permission:hr.view', 'plan:activated'])->group(function () {
        Route::get('/', [HrController::class, 'index'])->name('index');
        Route::get('/employees/create', [HrController::class, 'employeeCreate'])->name('employees.create');
        Route::post('/employees', [HrController::class, 'employeeStore'])->name('employees.store');
        Route::get('/employees/{employee}', [HrController::class, 'employeeShow'])->name('employees.show');
        Route::get('/employees/{employee}/edit', [HrController::class, 'employeeEdit'])->name('employees.edit');
        Route::put('/employees/{employee}', [HrController::class, 'employeeUpdate'])->name('employees.update');
        Route::delete('/employees/{employee}', [HrController::class, 'employeeDestroy'])->name('employees.destroy');
        Route::post('/employees/{employee}/leave', [HrController::class, 'employeeLeave'])->name('employees.leave');
        Route::get('/attendances', [HrController::class, 'attendances'])->name('attendances');
        Route::post('/attendances', [HrController::class, 'attendanceStore'])->name('attendances.store');
        Route::get('/leaves', [HrController::class, 'leaves'])->name('leaves');
        Route::get('/leaves/create', [HrController::class, 'leaveCreate'])->name('leaves.create');
        Route::post('/leaves', [HrController::class, 'leaveStore'])->name('leaves.store');
        Route::get('/leaves/{leave}', [HrController::class, 'leaveShow'])->name('leaves.show');
        Route::post('/leaves/{leave}/cancel', [HrController::class, 'leaveCancel'])->name('leaves.cancel');
    });

    // ---- 薪资管理（hr.salary.view）----
    Route::prefix('hr/salary')->name('hr.salary.')->middleware(['permission:hr.salary.view', 'plan:activated'])->group(function () {
        Route::get('/', [SalaryController::class, 'index'])->name('index');
        Route::get('/create', [SalaryController::class, 'create'])->name('create');
        Route::post('/', [SalaryController::class, 'store'])->name('store');
        Route::post('/generate-month', [SalaryController::class, 'generateMonth'])->name('generate-month');
        Route::get('/rules', [SalaryController::class, 'rules'])->name('rules');
        Route::put('/rules', [SalaryController::class, 'rulesUpdate'])->name('rules.update');
        Route::get('/{salary}', [SalaryController::class, 'show'])->name('show');
        Route::post('/{salary}/pay', [SalaryController::class, 'pay'])->name('pay');
    });

    // ---- 多班次考勤（hr.shift.view）----
    Route::prefix('hr/shifts')->name('hr.shifts.')->middleware(['permission:hr.shift.view', 'plan:activated'])->group(function () {
        Route::get('/', [HrShiftController::class, 'shifts'])->name('index');
        Route::get('/create', [HrShiftController::class, 'shiftCreate'])->name('create');
        Route::post('/', [HrShiftController::class, 'shiftStore'])->name('store');
        Route::get('/{shift}/edit', [HrShiftController::class, 'shiftEdit'])->name('edit');
        Route::put('/{shift}', [HrShiftController::class, 'shiftUpdate'])->name('update');
        Route::post('/{shift}/toggle', [HrShiftController::class, 'shiftToggle'])->name('toggle');
        Route::delete('/{shift}', [HrShiftController::class, 'shiftDestroy'])->name('destroy');
        Route::get('/schedules', [HrShiftController::class, 'schedules'])->name('schedules');
        Route::post('/schedules/batch', [HrShiftController::class, 'schedulesBatch'])->name('schedules.batch');
        Route::delete('/schedules/{schedule}', [HrShiftController::class, 'scheduleDestroy'])->name('schedules.destroy');
        Route::get('/clock', [HrShiftController::class, 'clock'])->name('clock');
        Route::get('/stats', [HrShiftController::class, 'stats'])->name('stats');
        Route::post('/clock', [HrShiftController::class, 'clockStore'])->name('clock.store');
    });

    // ---- 招聘管理（hr.recruit.view）----
    Route::prefix('recruit')->name('recruit.')->middleware(['permission:hr.recruit.view', 'plan:activated'])->group(function () {
        Route::get('/', [RecruitController::class, 'index'])->name('index');
        Route::get('/jobs', [RecruitController::class, 'jobs'])->name('jobs');
        Route::get('/jobs/create', [RecruitController::class, 'jobCreate'])->name('jobs.create');
        Route::post('/jobs', [RecruitController::class, 'jobStore'])->name('jobs.store');
        Route::get('/jobs/{job}/edit', [RecruitController::class, 'jobEdit'])->name('jobs.edit');
        Route::put('/jobs/{job}', [RecruitController::class, 'jobUpdate'])->name('jobs.update');
        Route::post('/jobs/{job}/toggle', [RecruitController::class, 'jobToggle'])->name('jobs.toggle');
        Route::delete('/jobs/{job}', [RecruitController::class, 'jobDestroy'])->name('jobs.destroy');
        Route::get('/candidates', [RecruitController::class, 'candidates'])->name('candidates');
        Route::get('/candidates/create', [RecruitController::class, 'candidateCreate'])->name('candidates.create');
        Route::post('/candidates', [RecruitController::class, 'candidateStore'])->name('candidates.store');
        Route::get('/candidates/{candidate}', [RecruitController::class, 'candidateShow'])->name('candidates.show');
        Route::get('/candidates/{candidate}/edit', [RecruitController::class, 'candidateEdit'])->name('candidates.edit');
        Route::put('/candidates/{candidate}', [RecruitController::class, 'candidateUpdate'])->name('candidates.update');
        Route::post('/candidates/{candidate}/hire', [RecruitController::class, 'candidateHire'])->name('candidates.hire');
        Route::post('/candidates/{candidate}/interviews', [RecruitController::class, 'interviewStore'])->name('interviews.store');
        Route::put('/interviews/{interview}', [RecruitController::class, 'interviewUpdate'])->name('interviews.update');
    });

    // ---- 云售后（aftersale.view）----
    Route::prefix('aftersale')->name('aftersale.')->middleware(['permission:aftersale.view', 'plan:activated'])->group(function () {
        Route::get('/', [AfterSaleController::class, 'index'])->name('index');
        Route::get('/create', [AfterSaleController::class, 'create'])->name('create');
        Route::post('/', [AfterSaleController::class, 'store'])->name('store');
        Route::get('/{ticket}', [AfterSaleController::class, 'show'])->name('show');
        Route::post('/{ticket}/assign', [AfterSaleController::class, 'assign'])->name('assign');
        Route::post('/{ticket}/progress', [AfterSaleController::class, 'progress'])->name('progress');
        Route::post('/{ticket}/resolve', [AfterSaleController::class, 'resolve'])->name('resolve');
        Route::post('/{ticket}/close', [AfterSaleController::class, 'close'])->name('close');
        Route::post('/{ticket}/reopen', [AfterSaleController::class, 'reopen'])->name('reopen');
    });

    // ---- 论坛（forum.view）----
    Route::prefix('forum')->name('forum.')->middleware(['permission:forum.view', 'plan:activated'])->group(function () {
        Route::get('/', [ForumController::class, 'index'])->name('index');
        Route::get('/board/{board}', [ForumController::class, 'board'])->name('board');
        Route::get('/create', [ForumController::class, 'create'])->name('create');
        Route::post('/', [ForumController::class, 'store'])->name('store');
        Route::get('/thread/{thread}', [ForumController::class, 'show'])->name('show');
        Route::post('/thread/{thread}/reply', [ForumController::class, 'reply'])->name('reply');
        Route::post('/thread/{thread}/pin', [ForumController::class, 'togglePin'])->name('togglePin');
        Route::post('/thread/{thread}/feature', [ForumController::class, 'toggleFeature'])->name('toggleFeature');
        Route::post('/thread/{thread}/lock', [ForumController::class, 'toggleLock'])->name('toggleLock');
    });

    // ---- 问卷（survey.view）----
    Route::prefix('survey')->name('survey.')->middleware(['permission:survey.view', 'plan:activated'])->group(function () {
        Route::get('/', [SurveyController::class, 'index'])->name('index');
        Route::get('/create', [SurveyController::class, 'create'])->name('create');
        Route::post('/', [SurveyController::class, 'store'])->name('store');
        Route::get('/{survey}', [SurveyController::class, 'show'])->name('show');
        Route::get('/{survey}/edit', [SurveyController::class, 'edit'])->name('edit');
        Route::put('/{survey}', [SurveyController::class, 'update'])->name('update');
        Route::post('/{survey}/publish', [SurveyController::class, 'publish'])->name('publish');
        Route::post('/{survey}/close', [SurveyController::class, 'close'])->name('close');
        Route::get('/{survey}/results', [SurveyController::class, 'results'])->name('results');
        Route::delete('/{survey}', [SurveyController::class, 'destroy'])->name('destroy');
    });
    Route::prefix('survey')->name('survey.')->middleware('auth')->group(function () {
        Route::get('/respond/{survey}', [SurveyController::class, 'respond'])->name('respond');
        Route::post('/respond/{survey}', [SurveyController::class, 'submit'])->name('submit');
    });

    // ---- 报表设计（report.design，激活版）----
    Route::prefix('report-design')->name('report-design.')->middleware(['permission:report.design', 'plan:activated'])->group(function () {
        Route::get('/', [ReportDesignController::class, 'index'])->name('index');
        Route::get('/create', [ReportDesignController::class, 'create'])->name('create');
        Route::post('/', [ReportDesignController::class, 'store'])->name('store');
        Route::get('/{template}', [ReportDesignController::class, 'show'])->name('show');
        Route::get('/{template}/edit', [ReportDesignController::class, 'edit'])->name('edit');
        Route::put('/{template}', [ReportDesignController::class, 'update'])->name('update');
        Route::get('/{template}/export', [ReportDesignController::class, 'export'])->name('export');
        Route::post('/{template}/toggle', [ReportDesignController::class, 'toggle'])->name('toggle');
        Route::delete('/{template}', [ReportDesignController::class, 'destroy'])->name('destroy');
    });

    // ---- AI 经营助手（ai.view，enterprise）----
    Route::prefix('ai')->name('ai.')->middleware(['permission:ai.view', 'plan:activated'])->group(function () {
        Route::get('/', [AiController::class, 'index'])->name('index');
        Route::post('/ask', [AiController::class, 'ask'])->name('ask');
    });

    // ---- 商城（mall.view，enterprise）----
    Route::prefix('mall')->name('mall.')->middleware(['permission:mall.view', 'plan:activated'])->group(function () {
        Route::get('/', [MallController::class, 'products'])->name('products.index');
        Route::get('/create', [MallController::class, 'productCreate'])->name('products.create');
        Route::post('/', [MallController::class, 'productStore'])->name('products.store');
        Route::get('/store', [MallController::class, 'store'])->name('store');
        Route::get('/store/{product}', [MallController::class, 'storeShow'])->name('store.show');
        Route::get('/cart', [MallController::class, 'cart'])->name('cart');
        Route::post('/cart/add', [MallController::class, 'cartAdd'])->name('cart.add');
        Route::post('/cart/update', [MallController::class, 'cartUpdate'])->name('cart.update');
        Route::post('/cart/remove', [MallController::class, 'cartRemove'])->name('cart.remove');
        Route::get('/orders', [MallController::class, 'orders'])->name('orders');
        Route::get('/orders/create', [MallController::class, 'checkoutForm'])->name('orders.create');
        Route::post('/orders', [MallController::class, 'checkout'])->name('orders.store');
        Route::get('/orders/{order}', [MallController::class, 'orderShow'])->name('orders.show');
        Route::post('/orders/{order}/pay', [MallController::class, 'pay'])->name('orders.pay');
        Route::post('/orders/{order}/ship', [MallController::class, 'ship'])->name('orders.ship');
        Route::post('/orders/{order}/complete', [MallController::class, 'complete'])->name('orders.complete');
        Route::post('/orders/{order}/cancel', [MallController::class, 'cancel'])->name('orders.cancel');
        Route::post('/orders/{order}/refund', [MallController::class, 'refund'])->name('orders.refund');
        Route::get('/coupons', [MallController::class, 'coupons'])->name('coupons.index');
        Route::post('/coupons', [MallController::class, 'couponStore'])->name('coupons.store');
        Route::post('/coupons/{coupon}/claim', [MallController::class, 'couponClaim'])->name('coupons.claim');
        Route::delete('/coupons/{coupon}', [MallController::class, 'couponDestroy'])->name('coupons.destroy');
        Route::get('/promotions', [MallController::class, 'promotions'])->name('promotions.index');
        Route::post('/promotions', [MallController::class, 'promotionStore'])->name('promotions.store');
        Route::post('/promotions/{promotion}/toggle', [MallController::class, 'promotionToggle'])->name('promotions.toggle');
        Route::delete('/promotions/{promotion}', [MallController::class, 'promotionDestroy'])->name('promotions.destroy');
        Route::get('/reviews', [MallController::class, 'reviews'])->name('reviews.index');
        Route::post('/orders/{order}/reviews', [MallController::class, 'reviewStore'])->name('reviews.store');
        Route::post('/reviews/{review}/toggle', [MallController::class, 'reviewToggle'])->name('reviews.toggle');
        Route::get('/{product}', [MallController::class, 'productShow'])->name('products.show');
        Route::get('/{product}/edit', [MallController::class, 'productEdit'])->name('products.edit');
        Route::put('/{product}', [MallController::class, 'productUpdate'])->name('products.update');
        Route::delete('/{product}', [MallController::class, 'productDestroy'])->name('products.destroy');
        Route::post('/{product}/toggle', [MallController::class, 'productToggle'])->name('products.toggle');
    });

});
