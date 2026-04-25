<?php

use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FaceController;
use App\Http\Controllers\Admin\MajorController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\TeacherController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

Route::inertia('/', 'Welcome', [
    'canRegister' => Features::enabled(Features::registration()),
])->name('home');

Route::middleware(['auth', 'verified', EnsureAdmin::class])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('majors', MajorController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('students', StudentController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('teachers', TeacherController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('schedules', ScheduleController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index');

        // Manajemen foto wajah per user (upload/hapus oleh admin)
        Route::post('users/{user}/faces', [FaceController::class, 'store'])->name('users.faces.store');
        Route::delete('users/{user}/faces/{userFace}', [FaceController::class, 'destroy'])->name('users.faces.destroy');
    });
});

require __DIR__.'/settings.php';
