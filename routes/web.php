<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\KpiThresholdController;
use App\Http\Controllers\Admin\PhaseTemplateController;
use App\Http\Controllers\Admin\PortfolioController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Closure\ProjectClosureController;
use App\Http\Controllers\CmiController;
use App\Http\Controllers\Execution\ExecutionDeliverableController;
use App\Http\Controllers\Execution\IncidentController;
use App\Http\Controllers\Execution\KanbanTaskController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\Initiation\ProjectCharterController;
use App\Http\Controllers\Initiation\StakeholderController;
use App\Http\Controllers\MetricsController;
use App\Http\Controllers\Monitoring\ChangeRequestController;
use App\Http\Controllers\Monitoring\EvmController;
use App\Http\Controllers\Monitoring\LessonLearnedController;
use App\Http\Controllers\PhaseTransitionController;
use App\Http\Controllers\Planning\PlanningController;
use App\Http\Controllers\Planning\RiskController;
use App\Http\Controllers\ProjectAccessController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HealthController::class, 'index'])->name('home');
Route::get('/health', [HealthController::class, 'health'])->name('health');
Route::get('/metrics', MetricsController::class)->name('metrics');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
    Route::get('/recuperar-contrasena', [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('/recuperar-contrasena', [PasswordResetController::class, 'store'])->name('password.email');
    Route::get('/restablecer-contrasena/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/restablecer-contrasena', [PasswordResetController::class, 'update'])->name('password.update');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/proyectos', [ProjectAccessController::class, 'index'])->name('projects.index');
    Route::get('/proyectos/{project}', [ProjectAccessController::class, 'show'])->name('projects.show');
    Route::get('/proyectos/{project}/cmi', [CmiController::class, 'project'])->name('projects.cmi');
    Route::get('/proyectos/{project}/cmi/exportar/{format}', [CmiController::class, 'exportProject'])->name('projects.cmi.export');
    Route::get('/cmi/portafolio', [CmiController::class, 'portfolio'])->name('cmi.portfolio');
    Route::get('/cmi/portafolio/exportar/{format}', [CmiController::class, 'exportPortfolio'])->name('cmi.portfolio.export');
    Route::get('/admin/cmi/umbrales', [KpiThresholdController::class, 'edit'])->name('admin.cmi.thresholds.edit');
    Route::put('/admin/cmi/umbrales', [KpiThresholdController::class, 'update'])->name('admin.cmi.thresholds.update');
    Route::patch('/proyectos/{project}/entregables/{code}', [PhaseTransitionController::class, 'toggleDeliverable'])->name('projects.deliverables.toggle');
    Route::post('/proyectos/{project}/fase/solicitar', [PhaseTransitionController::class, 'requestTransition'])->name('projects.phase.request');
    Route::post('/proyectos/{project}/fase/aprobar', [PhaseTransitionController::class, 'approve'])->name('projects.phase.approve');
    Route::post('/proyectos/{project}/fase/rechazar', [PhaseTransitionController::class, 'reject'])->name('projects.phase.reject');
    Route::post('/proyectos/{project}/fase/reabrir', [PhaseTransitionController::class, 'reopen'])->name('projects.phase.reopen');

    Route::get('/proyectos/{project}/inicio/acta', [ProjectCharterController::class, 'show'])->name('projects.initiation.charter.show');
    Route::put('/proyectos/{project}/inicio/acta', [ProjectCharterController::class, 'save'])->name('projects.initiation.charter.save');
    Route::post('/proyectos/{project}/inicio/acta/aprobar', [ProjectCharterController::class, 'approve'])->name('projects.initiation.charter.approve');

    Route::get('/proyectos/{project}/inicio/interesados', [StakeholderController::class, 'index'])->name('projects.initiation.stakeholders.index');
    Route::post('/proyectos/{project}/inicio/interesados', [StakeholderController::class, 'store'])->name('projects.initiation.stakeholders.store');
    Route::put('/proyectos/{project}/inicio/interesados/{stakeholder}', [StakeholderController::class, 'update'])->name('projects.initiation.stakeholders.update');
    Route::delete('/proyectos/{project}/inicio/interesados/{stakeholder}', [StakeholderController::class, 'destroy'])->name('projects.initiation.stakeholders.destroy');

    Route::get('/proyectos/{project}/planificacion', [PlanningController::class, 'show'])->name('projects.planning.show');
    Route::put('/proyectos/{project}/planificacion/enfoque-alcance', [PlanningController::class, 'saveScopeApproach'])->name('projects.planning.scope.save');
    Route::put('/proyectos/{project}/planificacion/cronograma-costos', [PlanningController::class, 'saveScheduleAndBudget'])->name('projects.planning.schedule-budget.save');
    Route::put('/proyectos/{project}/planificacion/equipo-calidad', [PlanningController::class, 'saveGovernance'])->name('projects.planning.governance.save');
    Route::post('/proyectos/{project}/planificacion/aprobar-lineas-base', [PlanningController::class, 'approveBaseline'])->name('projects.planning.baseline.approve');

    Route::get('/proyectos/{project}/planificacion/riesgos', [RiskController::class, 'index'])->name('projects.planning.risks.index');
    Route::post('/proyectos/{project}/planificacion/riesgos', [RiskController::class, 'store'])->name('projects.planning.risks.store');
    Route::put('/proyectos/{project}/planificacion/riesgos/{risk}', [RiskController::class, 'update'])->name('projects.planning.risks.update');
    Route::delete('/proyectos/{project}/planificacion/riesgos/{risk}', [RiskController::class, 'destroy'])->name('projects.planning.risks.destroy');

    Route::get('/proyectos/{project}/ejecucion/kanban', [KanbanTaskController::class, 'index'])->name('projects.execution.kanban.index');
    Route::post('/proyectos/{project}/ejecucion/kanban', [KanbanTaskController::class, 'store'])->name('projects.execution.kanban.store');
    Route::patch('/proyectos/{project}/ejecucion/kanban/{task}', [KanbanTaskController::class, 'update'])->name('projects.execution.kanban.update');
    Route::post('/proyectos/{project}/ejecucion/kanban/{task}/registros', [KanbanTaskController::class, 'logWork'])->name('projects.execution.kanban.log-work');
    Route::delete('/proyectos/{project}/ejecucion/kanban/{task}', [KanbanTaskController::class, 'destroy'])->name('projects.execution.kanban.destroy');

    Route::get('/proyectos/{project}/ejecucion/incidentes', [IncidentController::class, 'index'])->name('projects.execution.incidents.index');
    Route::post('/proyectos/{project}/ejecucion/incidentes', [IncidentController::class, 'store'])->name('projects.execution.incidents.store');
    Route::put('/proyectos/{project}/ejecucion/incidentes/{incident}', [IncidentController::class, 'update'])->name('projects.execution.incidents.update');

    Route::get('/proyectos/{project}/ejecucion/entregables', [ExecutionDeliverableController::class, 'index'])->name('projects.execution.deliverables.index');
    Route::post('/proyectos/{project}/ejecucion/entregables', [ExecutionDeliverableController::class, 'store'])->name('projects.execution.deliverables.store');
    Route::post('/proyectos/{project}/ejecucion/entregables/{deliverable}/presentar', [ExecutionDeliverableController::class, 'submit'])->name('projects.execution.deliverables.submit');
    Route::post('/proyectos/{project}/ejecucion/entregables/{deliverable}/decidir', [ExecutionDeliverableController::class, 'decide'])->name('projects.execution.deliverables.decide');

    Route::get('/proyectos/{project}/control/evm', [EvmController::class, 'index'])->name('projects.monitoring.evm.index');
    Route::post('/proyectos/{project}/control/evm', [EvmController::class, 'store'])->name('projects.monitoring.evm.store');

    Route::get('/proyectos/{project}/control/cambios', [ChangeRequestController::class, 'index'])->name('projects.monitoring.changes.index');
    Route::post('/proyectos/{project}/control/cambios', [ChangeRequestController::class, 'store'])->name('projects.monitoring.changes.store');
    Route::post('/proyectos/{project}/control/cambios/{changeRequest}/aprobar', [ChangeRequestController::class, 'approve'])->name('projects.monitoring.changes.approve');
    Route::post('/proyectos/{project}/control/cambios/{changeRequest}/rechazar', [ChangeRequestController::class, 'reject'])->name('projects.monitoring.changes.reject');

    Route::get('/proyectos/{project}/control/lecciones', [LessonLearnedController::class, 'index'])->name('projects.monitoring.lessons.index');
    Route::post('/proyectos/{project}/control/lecciones', [LessonLearnedController::class, 'store'])->name('projects.monitoring.lessons.store');

    Route::get('/proyectos/{project}/cierre', [ProjectClosureController::class, 'show'])->name('projects.closure.show');
    Route::put('/proyectos/{project}/cierre', [ProjectClosureController::class, 'save'])->name('projects.closure.save');
    Route::post('/proyectos/{project}/cierre/aprobar', [ProjectClosureController::class, 'approve'])->name('projects.closure.approve');
    Route::get('/lecciones-aprendidas', [ProjectClosureController::class, 'organizationalLessons'])->name('lessons.organizational');

    Route::prefix('admin/proyectos')->name('admin.projects.')->group(function (): void {
        Route::get('/crear', [PortfolioController::class, 'create'])->name('create');
        Route::post('/', [PortfolioController::class, 'store'])->name('store');
        Route::get('/{project}/editar', [PortfolioController::class, 'edit'])->name('edit');
        Route::put('/{project}', [PortfolioController::class, 'update'])->name('update');
    });

    Route::get('/auditoria', [AuditLogController::class, 'index'])->name('admin.audit.index');

    Route::prefix('admin/fases')->name('admin.phases.')->group(function (): void {
        Route::get('/', [PhaseTemplateController::class, 'index'])->name('index');
        Route::get('/{phase}/editar', [PhaseTemplateController::class, 'edit'])->name('edit');
        Route::put('/{phase}', [PhaseTemplateController::class, 'update'])->name('update');
    });

    Route::prefix('admin/usuarios')->name('admin.users.')->group(function (): void {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::get('/crear', [UserController::class, 'create'])->name('create');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::get('/{user}/editar', [UserController::class, 'edit'])->name('edit');
        Route::put('/{user}', [UserController::class, 'update'])->name('update');
        Route::patch('/{user}/estado', [UserController::class, 'toggleActive'])->name('toggle-active');
    });
});
