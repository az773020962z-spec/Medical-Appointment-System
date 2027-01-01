<?php

use App\Http\Controllers\BeneficiaryReviewController;
use App\Http\Controllers\CenterCatalogController;
use App\Http\Controllers\CentralDataController;
use App\Http\Controllers\DoctorCatalogController;
use App\Http\Controllers\FoundationController;
use App\Http\Controllers\PolicyController;
use App\Http\Controllers\ReceptionPatientsController;
use App\Http\Controllers\ServicePriceController;
use App\Http\Controllers\StaffManagementController;
use App\Http\Controllers\StaffSessionController;
use App\Http\Controllers\TechnicalDiagnosticsController;
use Illuminate\Support\Facades\Route;

Route::get('/health', [FoundationController::class, 'health']);
Route::get('/staff', [FoundationController::class, 'index'])->name('foundation');
Route::post('/staff/connection', [FoundationController::class, 'record'])->name('foundation.record');

Route::view('/staff/login', 'auth.login')->name('staff.login');
Route::post('/staff/login', [StaffSessionController::class, 'login'])
    ->middleware('throttle:5,1')->name('staff.authenticate');
Route::get('/staff/home', [StaffSessionController::class, 'home'])->name('staff.home');
Route::post('/staff/logout', [StaffSessionController::class, 'logout'])->name('staff.logout');
Route::get('/staff/technical/errors', [TechnicalDiagnosticsController::class, 'index'])
    ->name('staff.technical.errors');
Route::controller(StaffManagementController::class)->prefix('staff/employees')->group(function () {
    Route::get('/', 'index')->name('staff.employees');
    Route::post('/', 'store')->name('staff.employees.store');
    Route::patch('/{employee}/role', 'updateRole')->name('staff.employees.role');
});

Route::get('/staff/policies', [CenterCatalogController::class, 'policies'])->name('staff.policies');

Route::controller(CenterCatalogController::class)->prefix('staff/center-catalog')->group(function () {
    Route::get('/', 'index')->name('staff.catalog');
    Route::post('/departments', 'department')->name('staff.catalog.department');
    Route::post('/rooms', 'room')->name('staff.catalog.room');
});

Route::controller(PolicyController::class)->prefix('staff/policies/reviews')->group(function () {
    Route::get('/', 'index')->name('staff.reviews');
    Route::post('/', 'submit')->name('staff.reviews.submit');
    Route::post('/{id}/publish', 'publish')->whereUuid('id')->name('staff.reviews.publish');
});

Route::controller(CentralDataController::class)
    ->prefix('staff/master-data/{section}')->where(['section' => 'methods|accounts|references'])->group(function () {
        Route::get('/', 'index')->name('central.index');
        Route::post('/', 'store')->name('central.store');
        Route::patch('/{id}', 'update')->name('central.update');
    });

Route::get('/staff/service-prices', [ServicePriceController::class, 'index'])->name('staff.service-prices');
Route::post('/staff/service-prices', [ServicePriceController::class, 'store'])->name('staff.service-prices.store');

Route::get('/staff/patients', [ReceptionPatientsController::class, 'index'])->name('staff.patients');
Route::patch('/staff/patients/{id}', [ReceptionPatientsController::class, 'update'])->whereUuid('id')->name('staff.patients.update');
Route::post('/staff/patients', [ReceptionPatientsController::class, 'store'])->name('staff.patients.store');

Route::controller(DoctorCatalogController::class)
    ->prefix('staff/catalog/{tab}')->where(['tab' => 'doctors|specialties|services'])->group(function () {
        Route::get('/', 'index')->name('staff.doctor-catalog');
        Route::post('/', 'save')->name('staff.doctor-catalog.save');
    });

Route::controller(BeneficiaryReviewController::class)->prefix('staff/beneficiaries')->group(function () {
    Route::get('/', 'index')->name('staff.beneficiaries');
    Route::post('/{id}', 'decide')->whereUuid('id')->name('staff.beneficiaries.decide');
});
