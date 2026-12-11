<?php

use App\Http\Controllers\Api\V1\CategoryApiController;
use App\Http\Controllers\Api\V1\DepartmentApiController;
use App\Http\Controllers\Api\V1\TicketApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API routes (version 1)
|--------------------------------------------------------------------------
|
| These routes live outside the web middleware group on purpose: API clients
| authenticate with a Sanctum bearer token, and a browser session cookie must
| not expose them to CSRF-less cross-site POSTs. Every route is rate limited
| by the "api" limiter and a deactivated account loses access immediately.
|
*/

Route::middleware(['auth:sanctum', 'active'])->prefix('v1')->name('api.v1.')->group(function (): void {
    Route::get('tickets', [TicketApiController::class, 'index'])->name('tickets.index');
    Route::post('tickets', [TicketApiController::class, 'store'])->name('tickets.store');
    Route::get('tickets/{ticket}', [TicketApiController::class, 'show'])
        ->whereNumber('ticket')
        ->name('tickets.show');
    Route::get('tickets/{ticket}/replies', [TicketApiController::class, 'replies'])
        ->whereNumber('ticket')
        ->name('tickets.replies.index');
    Route::post('tickets/{ticket}/replies', [TicketApiController::class, 'storeReply'])
        ->whereNumber('ticket')
        ->name('tickets.replies.store');
    Route::get('categories', [CategoryApiController::class, 'index'])->name('categories.index');
    Route::get('departments', [DepartmentApiController::class, 'index'])->name('departments.index');
});
