<?php

use App\Http\Controllers\Activities\ActivityController;
use App\Http\Controllers\Attachments\AttachmentController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Budgets\BudgetImportController;
use App\Http\Controllers\Budgets\BudgetInputQuotationController;
use App\Http\Controllers\Budgets\CompositionController;
use App\Http\Controllers\Catalog\CatalogController;
use App\Http\Controllers\Catalog\CatalogSetupController;
use App\Http\Controllers\Costs\ExpenseController;
use App\Http\Controllers\CronController;
use App\Http\Controllers\DailyLogs\DailyLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Issues\IssueController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\Measurements\MeasurementController;
use App\Http\Controllers\Notifications\NotificationController;
use App\Http\Controllers\Organizations\OrganizationSwitchController;
use App\Http\Controllers\Profile\ProfileController;
use App\Http\Controllers\Projects\ActiveProjectController;
use App\Http\Controllers\Projects\ProjectController;
use App\Http\Controllers\Projects\ProjectMemberController;
use App\Http\Controllers\Quotations\ProposalController;
use App\Http\Controllers\Quotations\QuotationController;
use App\Http\Controllers\Reports\ClientReportController;
use App\Http\Controllers\Reports\ReportController;
use App\Http\Controllers\Schedule\BaselineController;
use App\Http\Controllers\Schedule\EngineerScheduleController;
use App\Http\Controllers\Schedule\ScheduleController;
use App\Http\Controllers\Settings\SettingsController;
use App\Http\Controllers\Suppliers\SupplierController;
use App\Http\Controllers\Users\UserController;
use App\Models\CatalogItem;
use Illuminate\Support\Facades\Route;

// Etapa 8: página de apresentação para visitantes; quem já entrou vai direto ao painel
Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : view('site.home'))->name('home');

// Agendador externo (sem cron no Render gratuito): token no cabeçalho, limite de chamadas
Route::post('/cron/daily', CronController::class)->middleware('throttle:6,1')->name('cron.daily');

// {catalogItem} carrega Material ou Service conforme o {kind} da URL; o filtro global garante a empresa
Route::bind('catalogItem', fn (string $value, $route) => CatalogItem::classFor($route->parameter('kind'))::findOrFail((int) $value));

// Idioma: disponível também nas telas de login e cadastro (RF-145)
Route::post('/locale', [LocaleController::class, 'update'])->middleware('throttle:30,1')->name('locale.update');

/*
| Visitantes: cadastro, login e recuperação de senha (RF-001 a RF-004)
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);

    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:auth-forms');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:auth-forms')->name('password.email');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->middleware('throttle:auth-forms')->name('password.store');
});

/*
| Logado, mas ainda sem confirmar o e-mail
*/
Route::middleware('auth')->group(function () {
    Route::get('/verify-email', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/verify-email/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:auth-forms')->name('verification.send');

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

/*
| Área do sistema: logado, e-mail confirmado e sessão válida (auth.session encerra a sessão
| quando a senha muda em outro aparelho)
*/
Route::middleware(['auth', 'auth.session', 'verified'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::post('/organizations/switch', OrganizationSwitchController::class)->name('organizations.switch');

    // Obras, equipe e anexos (RF-019 a RF-036). IDs de outra empresa não são encontrados (404, CA-006)
    Route::post('/projects/active', ActiveProjectController::class)->name('projects.active');
    Route::resource('projects', ProjectController::class)->except('destroy');
    Route::post('/projects/{project}/archive', [ProjectController::class, 'archive'])->name('projects.archive');
    Route::post('/projects/{project}/unarchive', [ProjectController::class, 'unarchive'])->name('projects.unarchive');
    Route::post('/projects/{project}/members', [ProjectMemberController::class, 'store'])->name('projects.members.store');
    Route::delete('/projects/{project}/members/{member}', [ProjectMemberController::class, 'destroy'])->name('projects.members.destroy');
    Route::post('/projects/{project}/attachments', [AttachmentController::class, 'storeForProject'])
        ->middleware('throttle:30,1')->name('projects.attachments.store');

    // Atividades (RF-037 a RF-047)
    Route::get('/activities', [ActivityController::class, 'index'])->name('activities.index');
    Route::get('/projects/{project}/activities/create', [ActivityController::class, 'create'])->name('activities.create');
    Route::post('/projects/{project}/activities', [ActivityController::class, 'store'])->name('activities.store');
    Route::get('/activities/{activity}', [ActivityController::class, 'show'])->name('activities.show');
    Route::get('/activities/{activity}/edit', [ActivityController::class, 'edit'])->name('activities.edit');
    Route::put('/activities/{activity}', [ActivityController::class, 'update'])->name('activities.update');
    Route::post('/activities/{activity}/progress', [ActivityController::class, 'progress'])
        ->middleware('throttle:30,1')->name('activities.progress');

    // Pendências (RF-048 a RF-058)
    Route::get('/issues', [IssueController::class, 'index'])->name('issues.index');
    Route::get('/projects/{project}/issues/create', [IssueController::class, 'create'])->name('issues.create');
    Route::post('/projects/{project}/issues', [IssueController::class, 'store'])->middleware('throttle:30,1')->name('issues.store');
    Route::get('/issues/{issue}', [IssueController::class, 'show'])->name('issues.show');
    Route::get('/issues/{issue}/edit', [IssueController::class, 'edit'])->name('issues.edit');
    Route::put('/issues/{issue}', [IssueController::class, 'update'])->name('issues.update');
    Route::post('/issues/{issue}/status', [IssueController::class, 'status'])->name('issues.status');
    Route::post('/issues/{issue}/attachments', [AttachmentController::class, 'storeForIssue'])
        ->middleware('throttle:30,1')->name('issues.attachments.store');

    // Anexos privados, entregues só depois da Policy (RN-054)
    Route::get('/attachments/{attachment}', [AttachmentController::class, 'show'])->name('attachments.show');
    Route::delete('/attachments/{attachment}', [AttachmentController::class, 'destroy'])->name('attachments.destroy');

    // Materiais e serviços (RF-059 a RF-073). {kind} = materials | services
    Route::post('/catalog/units', [CatalogSetupController::class, 'storeUnit'])->name('catalog.units.store');
    Route::post('/catalog/categories', [CatalogSetupController::class, 'storeCategory'])->name('catalog.categories.store');
    Route::get('/catalog', [CatalogController::class, 'index'])->name('catalog.index');
    Route::prefix('/catalog/{kind}')->whereIn('kind', ['materials', 'services'])->group(function () {
        Route::get('/', [CatalogController::class, 'index'])->name('catalog.list');
        Route::get('/create', [CatalogController::class, 'create'])->name('catalog.create');
        Route::post('/', [CatalogController::class, 'store'])->name('catalog.store');
        Route::get('/{catalogItem}', [CatalogController::class, 'show'])->name('catalog.show');
        Route::get('/{catalogItem}/edit', [CatalogController::class, 'edit'])->name('catalog.edit');
        Route::put('/{catalogItem}', [CatalogController::class, 'update'])->name('catalog.update');
        Route::post('/{catalogItem}/toggle', [CatalogController::class, 'toggle'])->name('catalog.toggle');
    });

    // Fornecedores e contatos (RF-074 a RF-083)
    Route::resource('suppliers', SupplierController::class)->except('destroy');
    Route::post('/suppliers/{supplier}/toggle', [SupplierController::class, 'toggle'])->name('suppliers.toggle');
    Route::post('/suppliers/{supplier}/contacts', [SupplierController::class, 'storeContact'])->name('suppliers.contacts.store');
    Route::delete('/suppliers/{supplier}/contacts/{contact}', [SupplierController::class, 'destroyContact'])->scopeBindings()->name('suppliers.contacts.destroy');

    // Cotações, propostas e comparação (RF-084 a RF-101)
    Route::resource('quotations', QuotationController::class)->except('destroy');
    Route::scopeBindings()->prefix('/quotations/{quotation}')->name('quotations.')->group(function () {
        Route::post('/items', [QuotationController::class, 'storeItem'])->name('items.store');
        Route::delete('/items/{item}', [QuotationController::class, 'destroyItem'])->name('items.destroy');
        Route::post('/status/{action}', [QuotationController::class, 'transition'])->whereIn('action', ['send', 'close', 'cancel'])->name('transition');
        Route::get('/compare', [QuotationController::class, 'compare'])->name('compare');
        Route::post('/select', [QuotationController::class, 'select'])->name('select');
        Route::get('/pdf', [QuotationController::class, 'pdf'])->middleware('throttle:20,1')->name('pdf');
        Route::get('/proposals/create', [ProposalController::class, 'create'])->name('proposals.create');
        Route::post('/proposals', [ProposalController::class, 'store'])->name('proposals.store');
        Route::get('/proposals/{proposal}/revise', [ProposalController::class, 'edit'])->name('proposals.edit');
        Route::put('/proposals/{proposal}', [ProposalController::class, 'update'])->name('proposals.update');
    });

    // Relatórios com filtros e PDF (RF-127 a RF-134)
    Route::middleware('can:reports.view')->prefix('/reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/pdf', [ReportController::class, 'pdf'])->middleware('throttle:20,1')->name('pdf');
    });

    // Despesas realizadas da obra (RF-111, RN-046)
    // Importação do orçamento em Excel: enviar, conferir e confirmar (CanteiroPulse, etapa 1)
    Route::prefix('/projects/{project}/budget/import')->name('budgets.import.')->group(function () {
        Route::get('/', [BudgetImportController::class, 'create'])->name('create');
        Route::post('/', [BudgetImportController::class, 'upload'])->middleware('throttle:10,1')->name('upload');
        Route::get('/{token}', [BudgetImportController::class, 'review'])->name('review');
        Route::post('/{token}', [BudgetImportController::class, 'confirm'])->middleware('throttle:10,1')->name('confirm');
        Route::post('/{token}/mapping', [BudgetImportController::class, 'mapping'])->middleware('throttle:20,1')->name('mapping');
    });

    // Composições dos serviços: origem, busca na base, montar, ajustar e restaurar (etapa 9)
    Route::get('/projects/{project}/budget/compositions', [CompositionController::class, 'index'])->name('budgets.compositions.index');
    Route::prefix('/projects/{project}/budget/services/{budgetItem}/composition')->name('budgets.compositions.')->group(function () {
        Route::get('/', [CompositionController::class, 'edit'])->name('edit');
        Route::post('/reference', [CompositionController::class, 'useReference'])->middleware('throttle:30,1')->name('reference');
        Route::put('/', [CompositionController::class, 'saveLines'])->middleware('throttle:30,1')->name('save');
        Route::delete('/', [CompositionController::class, 'restore'])->middleware('throttle:30,1')->name('restore');
    });
    Route::post('/projects/{project}/budget/inputs/quotation', BudgetInputQuotationController::class)
        ->middleware('throttle:20,1')->name('budgets.inputs.quotation');
    // Cronograma (etapa 4)
    Route::post('/projects/{project}/schedule/build', [ScheduleController::class, 'build'])->middleware('throttle:10,1')->name('schedule.build');
    Route::post('/projects/{project}/schedule/recalculate', [ScheduleController::class, 'recalculate'])->middleware('throttle:30,1')->name('schedule.recalculate');
    // Linha de base (etapa 5) e medições (etapa 6)
    Route::get('/projects/{project}/schedule/engineer', [EngineerScheduleController::class, 'edit'])->name('schedule.engineer.edit');
    Route::put('/projects/{project}/schedule/engineer', [EngineerScheduleController::class, 'update'])->middleware('throttle:30,1')->name('schedule.engineer.update');
    Route::post('/projects/{project}/schedule/baselines', BaselineController::class)->middleware('throttle:10,1')->name('schedule.baselines.store');
    Route::post('/projects/{project}/measurements', [MeasurementController::class, 'store'])->middleware('throttle:10,1')->name('measurements.store');
    Route::get('/measurements/{measurement}', [MeasurementController::class, 'show'])->name('measurements.show');
    Route::put('/measurements/{measurement}', [MeasurementController::class, 'update'])->name('measurements.update');
    Route::delete('/measurements/{measurement}', [MeasurementController::class, 'destroy'])->name('measurements.destroy');
    Route::get('/measurements/{measurement}/pdf', [MeasurementController::class, 'pdf'])->middleware('throttle:20,1')->name('measurements.pdf');
    // Diário de obra (etapa 7)
    Route::get('/projects/{project}/daily-logs/create', [DailyLogController::class, 'create'])->name('daily-logs.create');
    Route::post('/projects/{project}/daily-logs', [DailyLogController::class, 'store'])->middleware('throttle:30,1')->name('daily-logs.store');
    Route::get('/daily-logs/{dailyLog}', [DailyLogController::class, 'show'])->name('daily-logs.show');
    Route::get('/daily-logs/{dailyLog}/pdf', [DailyLogController::class, 'pdf'])->middleware('throttle:20,1')->name('daily-logs.pdf');
    // Relatório ao cliente (etapa 8)
    Route::get('/projects/{project}/client-report', ClientReportController::class)->middleware('throttle:20,1')->name('projects.client-report');
    Route::post('/projects/{project}/expenses', [ExpenseController::class, 'store'])->middleware('throttle:30,1')->name('expenses.store');
    Route::delete('/projects/{project}/expenses/{expense}', [ExpenseController::class, 'destroy'])->scopeBindings()->name('expenses.destroy');

    // Usuários e equipe (RF-011 a RF-018)
    Route::resource('users', UserController::class)->only(['index', 'create', 'store', 'edit', 'update']);
    Route::post('/users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');

    // Configurações da empresa (RF-008, RF-137 a RF-139)
    // Área de notificações (ERS 10.1)
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read_all');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])->whereUuid('id')->name('notifications.read');

    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::get('/settings/logo', [SettingsController::class, 'logo'])->name('settings.logo');
    Route::get('/settings/roles', [SettingsController::class, 'roles'])->name('settings.roles');
    Route::get('/settings/audit', [SettingsController::class, 'audit'])->name('settings.audit');
});
