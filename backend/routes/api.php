<?php

use App\Http\Controllers\Api\DoctorDirectoryController;
use App\Http\Controllers\Api\PatientRegistrationController;
use App\Http\Controllers\Api\PatientSessionController;
use App\Http\Middleware\CloudApi;
use Illuminate\Support\Facades\Route;

Route::middleware(CloudApi::class)->prefix('v1/auth')->controller(PatientSessionController::class)->group(function () {
    Route::post('register', PatientRegistrationController::class)->middleware('throttle:patient-register');
    Route::post('login', 'login')->middleware('throttle:patient-login');
    Route::get('me', 'me');
    Route::post('change-password', 'changePassword');
    Route::patch('profile', 'updateProfile');
    Route::post('logout', 'logout');
});

Route::middleware(CloudApi::class)->prefix('v1')->controller(DoctorDirectoryController::class)->group(function () {
    Route::get('departments', 'departments');
    Route::get('specialties', 'specialties');
    Route::get('doctors', 'index');
    Route::get('doctors/{id}', 'show');
    Route::get('doctors/{id}/services', 'services');
});

Route::middleware(CloudApi::class)->prefix('v1/patients/beneficiaries')->controller(PatientSessionController::class)->group(function () {
    Route::get('/', 'beneficiaries');
    Route::post('/', 'beneficiaries');
    Route::post('/self', 'beneficiaries')->name('beneficiaries.self');
    Route::patch('/{id}', 'beneficiaries')->whereUuid('id');
    Route::delete('/{id}', 'beneficiaries')->whereUuid('id');
});
