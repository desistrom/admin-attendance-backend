<?php

use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FaceController;
use App\Http\Controllers\Api\ScheduleController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login'])->name('api.auth.login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('api.auth.logout');
    });
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('schedules', [ScheduleController::class, 'index'])->name('api.schedules.index');

    Route::prefix('attendance')->group(function () {
        Route::post('check-in', [AttendanceController::class, 'checkIn'])->name('api.attendance.check-in');
        Route::post('check-out', [AttendanceController::class, 'checkOut'])->name('api.attendance.check-out');
        Route::get('history', [AttendanceController::class, 'history'])->name('api.attendance.history');
        Route::get('summary', [AttendanceController::class, 'summary'])->name('api.attendance.summary');
    });

    // Manajemen foto wajah (registrasi biometri oleh user sendiri)
    Route::prefix('faces')->name('api.faces.')->group(function () {
        Route::get('/', [FaceController::class, 'index'])->name('index');
        Route::post('/', [FaceController::class, 'store'])->name('store');
        Route::get('{userFace}/photo', [FaceController::class, 'photo'])->name('photo');
        Route::delete('{userFace}', [FaceController::class, 'destroy'])->name('destroy');
    });
});
