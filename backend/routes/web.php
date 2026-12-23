<?php
use App\Http\Controllers\FoundationController;
use Illuminate\Support\Facades\Route;

Route::get('/health', [FoundationController::class, 'health']);
Route::get('/staff', [FoundationController::class, 'index'])->name('foundation');
Route::post('/staff/connection', [FoundationController::class, 'record'])->name('foundation.record');

Route::view('/staff/login', 'auth.login')->name('staff.login');
Route::post('/staff/login', [\App\Http\Controllers\StaffSessionController::class, 'login'])
    ->middleware('throttle:5,1')->name('staff.authenticate');
Route::get('/staff/home', [\App\Http\Controllers\StaffSessionController::class, 'home'])->name('staff.home');
Route::post('/staff/logout', [\App\Http\Controllers\StaffSessionController::class, 'logout'])->name('staff.logout');
Route::get('/staff/technical/errors', [\App\Http\Controllers\TechnicalDiagnosticsController::class, 'index'])
    ->name('staff.technical.errors');
Route::controller(\App\Http\Controllers\StaffManagementController::class)->prefix('staff/employees')->group(function () {
    Route::get('/', 'index')->name('staff.employees');
    Route::post('/', 'store')->name('staff.employees.store');
    Route::patch('/{employee}/role', 'updateRole')->name('staff.employees.role');
});

Route::get('/staff/policies', [\App\Http\Controllers\CenterCatalogController::class, 'policies'])->name('staff.policies');

Route::controller(\App\Http\Controllers\CenterCatalogController::class)->prefix('staff/center-catalog')->group(function () {
    Route::get('/', 'index')->name('staff.catalog');
    Route::post('/departments', 'department')->name('staff.catalog.department');
    Route::post('/rooms', 'room')->name('staff.catalog.room');
});

Route::controller(\App\Http\Controllers\StaffSecurityController::class)->group(function () {
    Route::post('/staff/pin', 'unlock')->middleware('throttle:10,1')->name('staff.pin');
    Route::get('/staff/security', 'index')->name('staff.security');
    foreach (['invite', 'begin', 'confirm', 'trust'] as $action) {
        Route::post('/staff/security/'.$action, $action)->middleware('throttle:10,1')->name('staff.security.'.$action);
    }
});
