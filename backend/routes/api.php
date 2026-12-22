<?php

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
