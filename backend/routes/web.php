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

Route::controller(\App\Http\Controllers\PolicyController::class)->prefix('staff/policies/reviews')->group(function () {
    Route::get('/', 'index')->name('staff.reviews');
    Route::post('/', 'submit')->name('staff.reviews.submit');
    Route::post('/{id}/publish', 'publish')->whereUuid('id')->name('staff.reviews.publish');
});

Route::controller(\App\Http\Controllers\CentralDataController::class)
    ->prefix('staff/master-data/{section}')->where(['section' => 'methods|accounts|references'])->group(function () {
        Route::get('/', 'index')->name('central.index');
        Route::post('/', 'store')->name('central.store');
        Route::patch('/{id}', 'update')->name('central.update');
    });

Route::get('/staff/service-prices', [\App\Http\Controllers\ServicePriceController::class, 'index'])->name('staff.service-prices');
Route::post('/staff/service-prices', [\App\Http\Controllers\ServicePriceController::class, 'store'])->name('staff.service-prices.store');
