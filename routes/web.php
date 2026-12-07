<?php

use App\Http\Controllers\Api\V1\TicketApiController;
use App\Http\Controllers\Api\V1\CategoryApiController;
use App\Http\Controllers\Api\V1\DepartmentApiController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PriorityController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SlaRuleController;
use App\Http\Controllers\StatusSettingController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TicketReplyController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::middleware(['auth:sanctum'])->prefix('api/v1')->name('api.v1.')->group(function () {
    Route::get('tickets', [TicketApiController::class, 'index']);
    Route::post('tickets', [TicketApiController::class, 'store']);
    Route::get('tickets/{ticket}', [TicketApiController::class, 'show'])
        ->whereNumber('ticket');
    Route::get('tickets/{ticket}/replies', [TicketApiController::class, 'replies'])
        ->whereNumber('ticket');
    Route::post('tickets/{ticket}/replies', [TicketApiController::class, 'storeReply'])
        ->whereNumber('ticket')
        ->middleware('throttle:60,1');
    Route::get('categories', [CategoryApiController::class, 'index']);
    Route::get('departments', [DepartmentApiController::class, 'index']);
});

Route::middleware(['auth', 'verified', 'active'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // Tickets: every role reaches the queue, the policy decides what it contains.
    Route::get('tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('tickets/{ticket}', [TicketController::class, 'show'])->whereNumber('ticket')->name('tickets.show');
    Route::get('tickets/{ticket}/attachments/{attachment}', [TicketController::class, 'downloadAttachment'])
        ->whereNumber(['ticket', 'attachment'])
        ->name('tickets.attachments.download');

    Route::middleware('permission:tickets.create')->group(function () {
        Route::get('tickets/create', [TicketController::class, 'create'])->name('tickets.create');
        Route::post('tickets', [TicketController::class, 'store'])->name('tickets.store');
    });

    Route::post('tickets/{ticket}/replies', [TicketReplyController::class, 'store'])->name('tickets.replies.store');
    Route::post('tickets/{ticket}/close', [TicketController::class, 'close'])->name('tickets.close');
    Route::post('tickets/{ticket}/reopen', [TicketController::class, 'reopen'])->name('tickets.reopen');

    // Agent actions. Each ability has its own permission and its own policy check.
    Route::patch('tickets/{ticket}/status', [TicketController::class, 'updateStatus'])
        ->middleware('permission:tickets.change-status')
        ->name('tickets.status');
    Route::patch('tickets/{ticket}/priority', [TicketController::class, 'updatePriority'])
        ->middleware('permission:tickets.update-priority')
        ->name('tickets.priority');
    Route::patch('tickets/{ticket}/assign', [TicketController::class, 'assign'])
        ->middleware('permission:tickets.assign')
        ->name('tickets.assign');
    Route::patch('tickets/{ticket}/department', [TicketController::class, 'updateDepartment'])
        ->middleware('permission:tickets.assign')
        ->name('tickets.department');
    Route::patch('tickets/{ticket}/tags', [TicketController::class, 'updateTags'])
        ->middleware('permission:tickets.update-tags')
        ->name('tickets.tags');

    // Directories: everyone can browse, the permissions gate the editing.
    Route::get('departments', [DepartmentController::class, 'index'])->name('departments.index');
    Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('team', [TeamController::class, 'index'])->name('team.index');

    Route::get('customers/{user}', [UserController::class, 'show'])
        ->whereNumber('user')
        ->middleware('permission:tickets.view-all,tickets.view-assigned')
        ->name('users.show');

    Route::post('notifications/read', [NotificationController::class, 'markAllRead'])->name('notifications.read');

    Route::view('profile', 'profile')->name('profile');

    // Administration.
    Route::middleware('permission:users.manage')->group(function () {
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::get('users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('users', [UserController::class, 'store'])->name('users.store');
        Route::get('users/{user}/edit', [UserController::class, 'edit'])->whereNumber('user')->name('users.edit');
        Route::patch('users/{user}', [UserController::class, 'update'])->whereNumber('user')->name('users.update');
    });

    Route::middleware('permission:departments.manage')->group(function () {
        Route::get('departments/create', [DepartmentController::class, 'create'])->name('departments.create');
        Route::post('departments', [DepartmentController::class, 'store'])->name('departments.store');
        Route::get('departments/{department}/edit', [DepartmentController::class, 'edit'])->whereNumber('department')->name('departments.edit');
        Route::patch('departments/{department}', [DepartmentController::class, 'update'])->whereNumber('department')->name('departments.update');
        Route::delete('departments/{department}', [DepartmentController::class, 'destroy'])->whereNumber('department')->name('departments.destroy');
    });

    Route::middleware('permission:categories.manage')->group(function () {
        Route::get('categories/create', [CategoryController::class, 'create'])->name('categories.create');
        Route::post('categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::get('categories/{category}/edit', [CategoryController::class, 'edit'])->whereNumber('category')->name('categories.edit');
        Route::patch('categories/{category}', [CategoryController::class, 'update'])->whereNumber('category')->name('categories.update');
        Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->whereNumber('category')->name('categories.destroy');
    });

    Route::middleware('permission:reports.view')->group(function () {
        Route::get('analytics', [AnalyticsController::class, 'index'])->name('analytics.index');

        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/volume', [ReportController::class, 'volume'])->name('reports.volume');
        Route::get('reports/resolution-time', [ReportController::class, 'resolutionTime'])->name('reports.resolution');
        Route::get('reports/agents', [ReportController::class, 'agents'])->name('reports.agents');
        Route::get('reports/departments', [ReportController::class, 'departments'])->name('reports.departments');
        Route::get('reports/sla', [ReportController::class, 'sla'])->name('reports.sla');
        Route::get('reports/customers', [ReportController::class, 'customers'])->name('reports.customers');

        Route::get('audit-log', [AuditLogController::class, 'index'])->name('audit.index');
    });

    Route::middleware('permission:settings.manage')->group(function () {
        Route::get('settings/priorities', [PriorityController::class, 'index'])->name('settings.priorities');
        Route::patch('settings/priorities/{priority}', [PriorityController::class, 'update'])->whereNumber('priority')->name('settings.priorities.update');

        Route::get('settings/statuses', [StatusSettingController::class, 'index'])->name('settings.statuses');
        Route::patch('settings/statuses/{status}', [StatusSettingController::class, 'update'])->whereNumber('status')->name('settings.statuses.update');

        Route::get('settings/sla', [SlaRuleController::class, 'index'])->name('settings.sla');
        Route::post('settings/sla', [SlaRuleController::class, 'store'])->name('settings.sla.store');
        Route::patch('settings/sla/{rule}', [SlaRuleController::class, 'update'])->whereNumber('rule')->name('settings.sla.update');
        Route::delete('settings/sla/{rule}', [SlaRuleController::class, 'destroy'])->whereNumber('rule')->name('settings.sla.destroy');

        Route::get('settings/tags', [TagController::class, 'index'])->name('settings.tags');
        Route::post('settings/tags', [TagController::class, 'store'])->name('settings.tags.store');
        Route::delete('settings/tags/{tag}', [TagController::class, 'destroy'])->whereNumber('tag')->name('settings.tags.destroy');
    });

    Route::middleware('permission:roles.manage')->group(function () {
        Route::get('settings/roles', [RoleController::class, 'index'])->name('settings.roles');
        Route::patch('settings/roles/{role}', [RoleController::class, 'update'])->whereNumber('role')->name('settings.roles.update');
    });
});

Route::post('logout', function (Request $request) {
    Auth::guard('web')->logout();

    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect('/');
})->middleware('auth')->name('logout');

require __DIR__.'/auth.php';
