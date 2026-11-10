<?php

use Illuminate\Support\Facades\Route;

/*
 * 收费版路由（由 mornrain/erp-premium 私有包提供）
 * 仅在私有包安装后生效；未安装时由公开仓库的 premium.locked 桩接管。
 */
Route::middleware('auth')->group(function () {
    // ---- CRM 客户关系（crm.view）----
    Route::prefix('crm')->name('crm.')->middleware(['permission:crm.view','plan:pro'])->group(function () {
        Route::get('/', [\Mornrain\ErpPremium\Http\Controllers\CrmController::class, 'index'])->name('index');
        // 线索
        Route::get('/leads', [\Mornrain\ErpPremium\Http\Controllers\CrmController::class, 'leads'])->name('leads');
        Route::get('/leads/create', [\Mornrain\ErpPremium\Http\Controllers\CrmController::class, 'leadCreate'])->name('leads.create');
        Route::post('/leads', [\Mornrain\ErpPremium\Http\Controllers\CrmController::class, 'leadStore'])->name('leads.store');
        Route::get('/leads/{lead}', [\Mornrain\ErpPremium\Http\Controllers\CrmController::class, 'leadShow'])->name('leads.show');
        Route::post('/leads/{lead}/status', [\Mornrain\ErpPremium\Http\Controllers\CrmController::class, 'leadStatus'])->name('leads.status');
        Route::post('/leads/{lead}/convert', [\Mornrain\ErpPremium\Http\Controllers\CrmController::class, 'leadConvert'])->name('leads.convert');
        // 商机
        Route::get('/opportunities', [\Mornrain\ErpPremium\Http\Controllers\CrmController::class, 'opportunities'])->name('opportunities');
        Route::get('/opportunities/create', [\Mornrain\ErpPremium\Http\Controllers\CrmController::class, 'opportunityCreate'])->name('opportunities.create');
        Route::post('/opportunities', [\Mornrain\ErpPremium\Http\Controllers\CrmController::class, 'opportunityStore'])->name('opportunities.store');
        Route::get('/opportunities/{opp}', [\Mornrain\ErpPremium\Http\Controllers\CrmController::class, 'opportunityShow'])->name('opportunities.show');
        Route::post('/opportunities/{opp}/stage', [\Mornrain\ErpPremium\Http\Controllers\CrmController::class, 'opportunityStage'])->name('opportunities.stage');
        // 跟进记录（线索 / 商机通用）
        Route::post('/followups', [\Mornrain\ErpPremium\Http\Controllers\CrmController::class, 'followUpStore'])->name('followups.store');
    });

    // ---- PM 项目管理（pm.view） ----
    Route::prefix('pm')->name('pm.')->middleware(['permission:pm.view','plan:pro'])->group(function () {
        Route::get('/', [\Mornrain\ErpPremium\Http\Controllers\PmController::class, 'index'])->name('index');
        Route::get('/create', [\Mornrain\ErpPremium\Http\Controllers\PmController::class, 'create'])->name('create');
        Route::post('/', [\Mornrain\ErpPremium\Http\Controllers\PmController::class, 'store'])->name('store');
        Route::get('/{project}', [\Mornrain\ErpPremium\Http\Controllers\PmController::class, 'show'])->name('show');
        Route::get('/{project}/edit', [\Mornrain\ErpPremium\Http\Controllers\PmController::class, 'edit'])->name('edit');
        Route::put('/{project}', [\Mornrain\ErpPremium\Http\Controllers\PmController::class, 'update'])->name('update');
        Route::delete('/{project}', [\Mornrain\ErpPremium\Http\Controllers\PmController::class, 'destroy'])->name('destroy');
        Route::post('/{project}/move-status', [\Mornrain\ErpPremium\Http\Controllers\PmController::class, 'moveStatus'])->name('move-status');
        Route::post('/{project}/tasks', [\Mornrain\ErpPremium\Http\Controllers\PmController::class, 'taskStore'])->name('tasks.store');
        Route::post('/tasks/{task}/move', [\Mornrain\ErpPremium\Http\Controllers\PmController::class, 'taskMove'])->name('tasks.move');
        Route::put('/tasks/{task}', [\Mornrain\ErpPremium\Http\Controllers\PmController::class, 'taskUpdate'])->name('tasks.update');
        Route::delete('/tasks/{task}', [\Mornrain\ErpPremium\Http\Controllers\PmController::class, 'taskDestroy'])->name('tasks.destroy');
        Route::post('/times', [\Mornrain\ErpPremium\Http\Controllers\PmController::class, 'timeStore'])->name('times.store');
        Route::delete('/times/{timesheet}', [\Mornrain\ErpPremium\Http\Controllers\PmController::class, 'timeDestroy'])->name('times.destroy');
    });

    // ---- OA 办公（oa.view） ----
    Route::prefix('oa')->name('oa.')->middleware(['permission:oa.view','plan:pro'])->group(function () {
        Route::get('/', [\Mornrain\ErpPremium\Http\Controllers\OaController::class, 'index'])->name('index');
        // 公告
        Route::get('/announcements', [\Mornrain\ErpPremium\Http\Controllers\OaController::class, 'announcements'])->name('announcements');
        Route::get('/announcements/create', [\Mornrain\ErpPremium\Http\Controllers\OaController::class, 'announcementCreate'])->name('announcements.create');
        Route::post('/announcements', [\Mornrain\ErpPremium\Http\Controllers\OaController::class, 'announcementStore'])->name('announcements.store');
        Route::get('/announcements/{announcement}', [\Mornrain\ErpPremium\Http\Controllers\OaController::class, 'announcementShow'])->name('announcements.show');
        Route::get('/announcements/{announcement}/edit', [\Mornrain\ErpPremium\Http\Controllers\OaController::class, 'announcementEdit'])->name('announcements.edit');
        Route::put('/announcements/{announcement}', [\Mornrain\ErpPremium\Http\Controllers\OaController::class, 'announcementUpdate'])->name('announcements.update');
        Route::post('/announcements/{announcement}/publish', [\Mornrain\ErpPremium\Http\Controllers\OaController::class, 'announcementPublish'])->name('announcements.publish');
        Route::post('/announcements/{announcement}/unpublish', [\Mornrain\ErpPremium\Http\Controllers\OaController::class, 'announcementUnpublish'])->name('announcements.unpublish');
        Route::post('/announcements/{announcement}/pin', [\Mornrain\ErpPremium\Http\Controllers\OaController::class, 'announcementPin'])->name('announcements.pin');
        Route::delete('/announcements/{announcement}', [\Mornrain\ErpPremium\Http\Controllers\OaController::class, 'announcementDestroy'])->name('announcements.destroy');
        // 日程
        Route::get('/schedules', [\Mornrain\ErpPremium\Http\Controllers\OaController::class, 'schedules'])->name('schedules');
        Route::get('/schedules/create', [\Mornrain\ErpPremium\Http\Controllers\OaController::class, 'scheduleCreate'])->name('schedules.create');
        Route::post('/schedules', [\Mornrain\ErpPremium\Http\Controllers\OaController::class, 'scheduleStore'])->name('schedules.store');
        Route::get('/schedules/{schedule}/edit', [\Mornrain\ErpPremium\Http\Controllers\OaController::class, 'scheduleEdit'])->name('schedules.edit');
        Route::put('/schedules/{schedule}', [\Mornrain\ErpPremium\Http\Controllers\OaController::class, 'scheduleUpdate'])->name('schedules.update');
        Route::delete('/schedules/{schedule}', [\Mornrain\ErpPremium\Http\Controllers\OaController::class, 'scheduleDestroy'])->name('schedules.destroy');
    });

    // ---- ADM 行政 · 资产管理（adm.view） ----
    Route::prefix('adm')->name('adm.')->middleware(['permission:adm.view','plan:pro'])->group(function () {
        Route::get('/', [\Mornrain\ErpPremium\Http\Controllers\AdmController::class, 'index'])->name('index');
        Route::get('/create', [\Mornrain\ErpPremium\Http\Controllers\AdmController::class, 'create'])->name('create');
        Route::post('/', [\Mornrain\ErpPremium\Http\Controllers\AdmController::class, 'store'])->name('store');
        Route::get('/{asset}', [\Mornrain\ErpPremium\Http\Controllers\AdmController::class, 'show'])->name('show');
        Route::get('/{asset}/edit', [\Mornrain\ErpPremium\Http\Controllers\AdmController::class, 'edit'])->name('edit');
        Route::put('/{asset}', [\Mornrain\ErpPremium\Http\Controllers\AdmController::class, 'update'])->name('update');
        Route::delete('/{asset}', [\Mornrain\ErpPremium\Http\Controllers\AdmController::class, 'destroy'])->name('destroy');
        Route::post('/{asset}/receive', [\Mornrain\ErpPremium\Http\Controllers\AdmController::class, 'receive'])->name('receive');
        Route::post('/{asset}/return', [\Mornrain\ErpPremium\Http\Controllers\AdmController::class, 'return'])->name('return');
        Route::post('/{asset}/repair', [\Mornrain\ErpPremium\Http\Controllers\AdmController::class, 'repair'])->name('repair');
        Route::post('/{asset}/repair-done', [\Mornrain\ErpPremium\Http\Controllers\AdmController::class, 'repairDone'])->name('repair-done');
        Route::post('/{asset}/retire', [\Mornrain\ErpPremium\Http\Controllers\AdmController::class, 'retire'])->name('retire');
    });

    // ---- MES 制造执行（mes.view） ----
    Route::prefix('mes')->name('mes.')->middleware(['permission:mes.view','plan:pro'])->group(function () {
        Route::get('/', [\Mornrain\ErpPremium\Http\Controllers\MesController::class, 'index'])->name('index');
        Route::get('/create', [\Mornrain\ErpPremium\Http\Controllers\MesController::class, 'create'])->name('create');
        Route::post('/', [\Mornrain\ErpPremium\Http\Controllers\MesController::class, 'store'])->name('store');
        Route::get('/{workOrder}', [\Mornrain\ErpPremium\Http\Controllers\MesController::class, 'show'])->name('show');
        Route::get('/{workOrder}/edit', [\Mornrain\ErpPremium\Http\Controllers\MesController::class, 'edit'])->name('edit');
        Route::put('/{workOrder}', [\Mornrain\ErpPremium\Http\Controllers\MesController::class, 'update'])->name('update');
        Route::post('/{workOrder}/submit', [\Mornrain\ErpPremium\Http\Controllers\MesController::class, 'submit'])->name('submit');
        Route::post('/{workOrder}/start', [\Mornrain\ErpPremium\Http\Controllers\MesController::class, 'start'])->name('start');
        Route::post('/{workOrder}/complete', [\Mornrain\ErpPremium\Http\Controllers\MesController::class, 'complete'])->name('complete');
        Route::post('/{workOrder}/reopen', [\Mornrain\ErpPremium\Http\Controllers\MesController::class, 'reopen'])->name('reopen');
        Route::post('/{workOrder}/cancel', [\Mornrain\ErpPremium\Http\Controllers\MesController::class, 'cancel'])->name('cancel');
        Route::delete('/{workOrder}', [\Mornrain\ErpPremium\Http\Controllers\MesController::class, 'destroy'])->name('destroy');
        Route::post('/{workOrder}/operation', [\Mornrain\ErpPremium\Http\Controllers\MesController::class, 'reportOperation'])->name('operation.report');
        Route::post('/{workOrder}/issue', [\Mornrain\ErpPremium\Http\Controllers\MesController::class, 'issueMaterial'])->name('issue');
        Route::post('/{workOrder}/return', [\Mornrain\ErpPremium\Http\Controllers\MesController::class, 'returnMaterial'])->name('return');
        Route::post('/{workOrder}/qc', [\Mornrain\ErpPremium\Http\Controllers\MesController::class, 'recordQc'])->name('qc');
    });

    // ---- 人力资源（hr.view） ----
    Route::prefix('hr')->name('hr.')->middleware(['permission:hr.view','plan:pro'])->group(function () {
        // 员工档案
        Route::get('/', [\Mornrain\ErpPremium\Http\Controllers\HrController::class, 'index'])->name('index');
        Route::get('/employees/create', [\Mornrain\ErpPremium\Http\Controllers\HrController::class, 'employeeCreate'])->name('employees.create');
        Route::post('/employees', [\Mornrain\ErpPremium\Http\Controllers\HrController::class, 'employeeStore'])->name('employees.store');
        Route::get('/employees/{employee}', [\Mornrain\ErpPremium\Http\Controllers\HrController::class, 'employeeShow'])->name('employees.show');
        Route::get('/employees/{employee}/edit', [\Mornrain\ErpPremium\Http\Controllers\HrController::class, 'employeeEdit'])->name('employees.edit');
        Route::put('/employees/{employee}', [\Mornrain\ErpPremium\Http\Controllers\HrController::class, 'employeeUpdate'])->name('employees.update');
        Route::delete('/employees/{employee}', [\Mornrain\ErpPremium\Http\Controllers\HrController::class, 'employeeDestroy'])->name('employees.destroy');
        Route::post('/employees/{employee}/leave', [\Mornrain\ErpPremium\Http\Controllers\HrController::class, 'employeeLeave'])->name('employees.leave');
        // 考勤
        Route::get('/attendances', [\Mornrain\ErpPremium\Http\Controllers\HrController::class, 'attendances'])->name('attendances');
        Route::post('/attendances', [\Mornrain\ErpPremium\Http\Controllers\HrController::class, 'attendanceStore'])->name('attendances.store');
        // 请假
        Route::get('/leaves', [\Mornrain\ErpPremium\Http\Controllers\HrController::class, 'leaves'])->name('leaves');
        Route::get('/leaves/create', [\Mornrain\ErpPremium\Http\Controllers\HrController::class, 'leaveCreate'])->name('leaves.create');
        Route::post('/leaves', [\Mornrain\ErpPremium\Http\Controllers\HrController::class, 'leaveStore'])->name('leaves.store');
        Route::get('/leaves/{leave}', [\Mornrain\ErpPremium\Http\Controllers\HrController::class, 'leaveShow'])->name('leaves.show');
        Route::post('/leaves/{leave}/cancel', [\Mornrain\ErpPremium\Http\Controllers\HrController::class, 'leaveCancel'])->name('leaves.cancel');
    });

    // ---- 薪资管理（hr.salary.view） ----
    Route::prefix('hr/salary')->name('hr.salary.')->middleware(['permission:hr.salary.view','plan:pro'])->group(function () {
        Route::get('/', [\Mornrain\ErpPremium\Http\Controllers\SalaryController::class, 'index'])->name('index');
        Route::get('/create', [\Mornrain\ErpPremium\Http\Controllers\SalaryController::class, 'create'])->name('create');
        Route::post('/', [\Mornrain\ErpPremium\Http\Controllers\SalaryController::class, 'store'])->name('store');
        Route::post('/generate-month', [\Mornrain\ErpPremium\Http\Controllers\SalaryController::class, 'generateMonth'])->name('generate-month');
        Route::get('/rules', [\Mornrain\ErpPremium\Http\Controllers\SalaryController::class, 'rules'])->name('rules');
        Route::put('/rules', [\Mornrain\ErpPremium\Http\Controllers\SalaryController::class, 'rulesUpdate'])->name('rules.update');
        Route::get('/{salary}', [\Mornrain\ErpPremium\Http\Controllers\SalaryController::class, 'show'])->name('show');
        Route::post('/{salary}/pay', [\Mornrain\ErpPremium\Http\Controllers\SalaryController::class, 'pay'])->name('pay');
    });

    // ---- 多班次考勤（hr.shift.view） ----
    Route::prefix('hr/shifts')->name('hr.shifts.')->middleware(['permission:hr.shift.view','plan:pro'])->group(function () {
        // 班次定义
        Route::get('/', [\Mornrain\ErpPremium\Http\Controllers\HrShiftController::class, 'shifts'])->name('index');
        Route::get('/create', [\Mornrain\ErpPremium\Http\Controllers\HrShiftController::class, 'shiftCreate'])->name('create');
        Route::post('/', [\Mornrain\ErpPremium\Http\Controllers\HrShiftController::class, 'shiftStore'])->name('store');
        Route::get('/{shift}/edit', [\Mornrain\ErpPremium\Http\Controllers\HrShiftController::class, 'shiftEdit'])->name('edit');
        Route::put('/{shift}', [\Mornrain\ErpPremium\Http\Controllers\HrShiftController::class, 'shiftUpdate'])->name('update');
        Route::post('/{shift}/toggle', [\Mornrain\ErpPremium\Http\Controllers\HrShiftController::class, 'shiftToggle'])->name('toggle');
        Route::delete('/{shift}', [\Mornrain\ErpPremium\Http\Controllers\HrShiftController::class, 'shiftDestroy'])->name('destroy');
        // 排班管理（静态路径先于 {shift} 通配）
        Route::get('/schedules', [\Mornrain\ErpPremium\Http\Controllers\HrShiftController::class, 'schedules'])->name('schedules');
        Route::post('/schedules/batch', [\Mornrain\ErpPremium\Http\Controllers\HrShiftController::class, 'schedulesBatch'])->name('schedules.batch');
        Route::delete('/schedules/{schedule}', [\Mornrain\ErpPremium\Http\Controllers\HrShiftController::class, 'scheduleDestroy'])->name('schedules.destroy');
        // 班次打卡 / 统计
        Route::get('/clock', [\Mornrain\ErpPremium\Http\Controllers\HrShiftController::class, 'clock'])->name('clock');
        Route::get('/stats', [\Mornrain\ErpPremium\Http\Controllers\HrShiftController::class, 'stats'])->name('stats');
        Route::post('/clock', [\Mornrain\ErpPremium\Http\Controllers\HrShiftController::class, 'clockStore'])->name('clock.store');
    });

    // ---- 招聘管理（hr.recruit.view） ----
    Route::prefix('recruit')->name('recruit.')->middleware(['permission:hr.recruit.view','plan:pro'])->group(function () {
        // 看板
        Route::get('/', [\Mornrain\ErpPremium\Http\Controllers\RecruitController::class, 'index'])->name('index');
        // 职位
        Route::get('/jobs', [\Mornrain\ErpPremium\Http\Controllers\RecruitController::class, 'jobs'])->name('jobs');
        Route::get('/jobs/create', [\Mornrain\ErpPremium\Http\Controllers\RecruitController::class, 'jobCreate'])->name('jobs.create');
        Route::post('/jobs', [\Mornrain\ErpPremium\Http\Controllers\RecruitController::class, 'jobStore'])->name('jobs.store');
        Route::get('/jobs/{job}/edit', [\Mornrain\ErpPremium\Http\Controllers\RecruitController::class, 'jobEdit'])->name('jobs.edit');
        Route::put('/jobs/{job}', [\Mornrain\ErpPremium\Http\Controllers\RecruitController::class, 'jobUpdate'])->name('jobs.update');
        Route::post('/jobs/{job}/toggle', [\Mornrain\ErpPremium\Http\Controllers\RecruitController::class, 'jobToggle'])->name('jobs.toggle');
        Route::delete('/jobs/{job}', [\Mornrain\ErpPremium\Http\Controllers\RecruitController::class, 'jobDestroy'])->name('jobs.destroy');
        // 候选人
        Route::get('/candidates', [\Mornrain\ErpPremium\Http\Controllers\RecruitController::class, 'candidates'])->name('candidates');
        Route::get('/candidates/create', [\Mornrain\ErpPremium\Http\Controllers\RecruitController::class, 'candidateCreate'])->name('candidates.create');
        Route::post('/candidates', [\Mornrain\ErpPremium\Http\Controllers\RecruitController::class, 'candidateStore'])->name('candidates.store');
        Route::get('/candidates/{candidate}', [\Mornrain\ErpPremium\Http\Controllers\RecruitController::class, 'candidateShow'])->name('candidates.show');
        Route::get('/candidates/{candidate}/edit', [\Mornrain\ErpPremium\Http\Controllers\RecruitController::class, 'candidateEdit'])->name('candidates.edit');
        Route::put('/candidates/{candidate}', [\Mornrain\ErpPremium\Http\Controllers\RecruitController::class, 'candidateUpdate'])->name('candidates.update');
        Route::post('/candidates/{candidate}/hire', [\Mornrain\ErpPremium\Http\Controllers\RecruitController::class, 'candidateHire'])->name('candidates.hire');
        // 面试
        Route::post('/candidates/{candidate}/interviews', [\Mornrain\ErpPremium\Http\Controllers\RecruitController::class, 'interviewStore'])->name('interviews.store');
        Route::put('/interviews/{interview}', [\Mornrain\ErpPremium\Http\Controllers\RecruitController::class, 'interviewUpdate'])->name('interviews.update');
    });

    // ---- 云售后（aftersale.view） ----
    Route::prefix('aftersale')->name('aftersale.')->middleware(['permission:aftersale.view','plan:pro'])->group(function () {
        Route::get('/', [\Mornrain\ErpPremium\Http\Controllers\AfterSaleController::class, 'index'])->name('index');
        Route::get('/create', [\Mornrain\ErpPremium\Http\Controllers\AfterSaleController::class, 'create'])->name('create');
        Route::post('/', [\Mornrain\ErpPremium\Http\Controllers\AfterSaleController::class, 'store'])->name('store');
        Route::get('/{ticket}', [\Mornrain\ErpPremium\Http\Controllers\AfterSaleController::class, 'show'])->name('show');
        Route::post('/{ticket}/assign', [\Mornrain\ErpPremium\Http\Controllers\AfterSaleController::class, 'assign'])->name('assign');
        Route::post('/{ticket}/progress', [\Mornrain\ErpPremium\Http\Controllers\AfterSaleController::class, 'progress'])->name('progress');
        Route::post('/{ticket}/resolve', [\Mornrain\ErpPremium\Http\Controllers\AfterSaleController::class, 'resolve'])->name('resolve');
        Route::post('/{ticket}/close', [\Mornrain\ErpPremium\Http\Controllers\AfterSaleController::class, 'close'])->name('close');
        Route::post('/{ticket}/reopen', [\Mornrain\ErpPremium\Http\Controllers\AfterSaleController::class, 'reopen'])->name('reopen');
    });

    // ---- 论坛（forum.view） ----
    Route::prefix('forum')->name('forum.')->middleware(['permission:forum.view','plan:pro'])->group(function () {
        Route::get('/', [\Mornrain\ErpPremium\Http\Controllers\ForumController::class, 'index'])->name('index');
        Route::get('/board/{board}', [\Mornrain\ErpPremium\Http\Controllers\ForumController::class, 'board'])->name('board');
        Route::get('/create', [\Mornrain\ErpPremium\Http\Controllers\ForumController::class, 'create'])->name('create');
        Route::post('/', [\Mornrain\ErpPremium\Http\Controllers\ForumController::class, 'store'])->name('store');
        Route::get('/thread/{thread}', [\Mornrain\ErpPremium\Http\Controllers\ForumController::class, 'show'])->name('show');
        Route::post('/thread/{thread}/reply', [\Mornrain\ErpPremium\Http\Controllers\ForumController::class, 'reply'])->name('reply');
        Route::post('/thread/{thread}/pin', [\Mornrain\ErpPremium\Http\Controllers\ForumController::class, 'togglePin'])->name('togglePin');
        Route::post('/thread/{thread}/feature', [\Mornrain\ErpPremium\Http\Controllers\ForumController::class, 'toggleFeature'])->name('toggleFeature');
        Route::post('/thread/{thread}/lock', [\Mornrain\ErpPremium\Http\Controllers\ForumController::class, 'toggleLock'])->name('toggleLock');
    });

    // ---- 问卷（survey.view） ----
    Route::prefix('survey')->name('survey.')->middleware(['permission:survey.view','plan:pro'])->group(function () {
        Route::get('/', [\Mornrain\ErpPremium\Http\Controllers\SurveyController::class, 'index'])->name('index');
        Route::get('/create', [\Mornrain\ErpPremium\Http\Controllers\SurveyController::class, 'create'])->name('create');
        Route::post('/', [\Mornrain\ErpPremium\Http\Controllers\SurveyController::class, 'store'])->name('store');
        Route::get('/{survey}', [\Mornrain\ErpPremium\Http\Controllers\SurveyController::class, 'show'])->name('show');
        Route::get('/{survey}/edit', [\Mornrain\ErpPremium\Http\Controllers\SurveyController::class, 'edit'])->name('edit');
        Route::put('/{survey}', [\Mornrain\ErpPremium\Http\Controllers\SurveyController::class, 'update'])->name('update');
        Route::post('/{survey}/publish', [\Mornrain\ErpPremium\Http\Controllers\SurveyController::class, 'publish'])->name('publish');
        Route::post('/{survey}/close', [\Mornrain\ErpPremium\Http\Controllers\SurveyController::class, 'close'])->name('close');
        Route::get('/{survey}/results', [\Mornrain\ErpPremium\Http\Controllers\SurveyController::class, 'results'])->name('results');
        Route::delete('/{survey}', [\Mornrain\ErpPremium\Http\Controllers\SurveyController::class, 'destroy'])->name('destroy');
    });
    // 填写入口：登录用户即可参与（企业内全员问卷）
    Route::prefix('survey')->name('survey.')->middleware('auth')->group(function () {
        Route::get('/respond/{survey}', [\Mornrain\ErpPremium\Http\Controllers\SurveyController::class, 'respond'])->name('respond');
        Route::post('/respond/{survey}', [\Mornrain\ErpPremium\Http\Controllers\SurveyController::class, 'submit'])->name('submit');
    });

    // ---- 报表设计（report.design） ----
    Route::prefix('report-design')->name('report-design.')->middleware('permission:report.design')->group(function () {
        Route::get('/', [\Mornrain\ErpPremium\Http\Controllers\ReportDesignController::class, 'index'])->name('index');
        Route::get('/create', [\Mornrain\ErpPremium\Http\Controllers\ReportDesignController::class, 'create'])->name('create');
        Route::post('/', [\Mornrain\ErpPremium\Http\Controllers\ReportDesignController::class, 'store'])->name('store');
        Route::get('/{template}', [\Mornrain\ErpPremium\Http\Controllers\ReportDesignController::class, 'show'])->name('show');
        Route::get('/{template}/edit', [\Mornrain\ErpPremium\Http\Controllers\ReportDesignController::class, 'edit'])->name('edit');
        Route::put('/{template}', [\Mornrain\ErpPremium\Http\Controllers\ReportDesignController::class, 'update'])->name('update');
        Route::get('/{template}/export', [\Mornrain\ErpPremium\Http\Controllers\ReportDesignController::class, 'export'])->name('export');
        Route::post('/{template}/toggle', [\Mornrain\ErpPremium\Http\Controllers\ReportDesignController::class, 'toggle'])->name('toggle');
        Route::delete('/{template}', [\Mornrain\ErpPremium\Http\Controllers\ReportDesignController::class, 'destroy'])->name('destroy');
    });

    // ---- AI 经营助手（ai.view） ----
    Route::prefix('ai')->name('ai.')->middleware(['permission:ai.view','plan:enterprise'])->group(function () {
        Route::get('/', [\Mornrain\ErpPremium\Http\Controllers\AiController::class, 'index'])->name('index');
        Route::post('/ask', [\Mornrain\ErpPremium\Http\Controllers\AiController::class, 'ask'])->name('ask');
    });

    // ---- 商城（mall.view，仅管理员） ----
    Route::prefix('mall')->name('mall.')->middleware(['permission:mall.view','plan:enterprise'])->group(function () {
        // 商品上架（后台管理）
        Route::get('/', [\Mornrain\ErpPremium\Http\Controllers\MallController::class, 'products'])->name('products.index');
        Route::get('/create', [\Mornrain\ErpPremium\Http\Controllers\MallController::class, 'productCreate'])->name('products.create');
        Route::post('/', [\Mornrain\ErpPremium\Http\Controllers\MallController::class, 'productStore'])->name('products.store');
        Route::get('/store', [\Mornrain\ErpPremium\Http\Controllers\MallController::class, 'store'])->name('store');
        Route::get('/store/{product}', [\Mornrain\ErpPremium\Http\Controllers\MallController::class, 'storeShow'])->name('store.show');
        Route::get('/cart', [\Mornrain\ErpPremium\Http\Controllers\MallController::class, 'cart'])->name('cart');
        Route::post('/cart/add', [\Mornrain\ErpPremium\Http\Controllers\MallController::class, 'cartAdd'])->name('cart.add');
        Route::post('/cart/update', [\Mornrain\ErpPremium\Http\Controllers\MallController::class, 'cartUpdate'])->name('cart.update');
        Route::post('/cart/remove', [\Mornrain\ErpPremium\Http\Controllers\MallController::class, 'cartRemove'])->name('cart.remove');
        // 订单（下单 / 支付 / 履约）
        Route::get('/orders', [\Mornrain\ErpPremium\Http\Controllers\MallController::class, 'orders'])->name('orders');
        Route::get('/orders/create', [\Mornrain\ErpPremium\Http\Controllers\MallController::class, 'checkoutForm'])->name('orders.create');
        Route::post('/orders', [\Mornrain\ErpPremium\Http\Controllers\MallController::class, 'checkout'])->name('orders.store');
        Route::get('/orders/{order}', [\Mornrain\ErpPremium\Http\Controllers\MallController::class, 'orderShow'])->name('orders.show');
        Route::post('/orders/{order}/pay', [\Mornrain\ErpPremium\Http\Controllers\MallController::class, 'pay'])->name('orders.pay');
        Route::post('/orders/{order}/ship', [\Mornrain\ErpPremium\Http\Controllers\MallController::class, 'ship'])->name('orders.ship');
        Route::post('/orders/{order}/complete', [\Mornrain\ErpPremium\Http\Controllers\MallController::class, 'complete'])->name('orders.complete');
        Route::post('/orders/{order}/cancel', [\Mornrain\ErpPremium\Http\Controllers\MallController::class, 'cancel'])->name('orders.cancel');
        Route::post('/orders/{order}/refund', [\Mornrain\ErpPremium\Http\Controllers\MallController::class, 'refund'])->name('orders.refund');
        // 营销：优惠券 / 促销活动 / 评价
        Route::get('/coupons', [\Mornrain\ErpPremium\Http\Controllers\MallController::class, 'coupons'])->name('coupons.index');
        Route::post('/coupons', [\Mornrain\ErpPremium\Http\Controllers\MallController::class, 'couponStore'])->name('coupons.store');
        Route::post('/coupons/{coupon}/claim', [\Mornrain\ErpPremium\Http\Controllers\MallController::class, 'couponClaim'])->name('coupons.claim');
        Route::delete('/coupons/{coupon}', [\Mornrain\ErpPremium\Http\Controllers\MallController::class, 'couponDestroy'])->name('coupons.destroy');
        Route::get('/promotions', [\Mornrain\ErpPremium\Http\Controllers\MallController::class, 'promotions'])->name('promotions.index');
        Route::post('/promotions', [\Mornrain\ErpPremium\Http\Controllers\MallController::class, 'promotionStore'])->name('promotions.store');
        Route::post('/promotions/{promotion}/toggle', [\Mornrain\ErpPremium\Http\Controllers\MallController::class, 'promotionToggle'])->name('promotions.toggle');
        Route::delete('/promotions/{promotion}', [\Mornrain\ErpPremium\Http\Controllers\MallController::class, 'promotionDestroy'])->name('promotions.destroy');
        Route::get('/reviews', [\Mornrain\ErpPremium\Http\Controllers\MallController::class, 'reviews'])->name('reviews.index');
        Route::post('/orders/{order}/reviews', [\Mornrain\ErpPremium\Http\Controllers\MallController::class, 'reviewStore'])->name('reviews.store');
        Route::post('/reviews/{review}/toggle', [\Mornrain\ErpPremium\Http\Controllers\MallController::class, 'reviewToggle'])->name('reviews.toggle');
        // 商品详情 / 编辑（定义在所有静态路由之后，避免与 /store、/orders 冲突）
        Route::get('/{product}', [\Mornrain\ErpPremium\Http\Controllers\MallController::class, 'productShow'])->name('products.show');
        Route::get('/{product}/edit', [\Mornrain\ErpPremium\Http\Controllers\MallController::class, 'productEdit'])->name('products.edit');
        Route::put('/{product}', [\Mornrain\ErpPremium\Http\Controllers\MallController::class, 'productUpdate'])->name('products.update');
        Route::delete('/{product}', [\Mornrain\ErpPremium\Http\Controllers\MallController::class, 'productDestroy'])->name('products.destroy');
        Route::post('/{product}/toggle', [\Mornrain\ErpPremium\Http\Controllers\MallController::class, 'productToggle'])->name('products.toggle');
    });

});
