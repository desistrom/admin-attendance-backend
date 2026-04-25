<?php

use App\Models\Attendance;
use App\Models\Major;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('database seeder creates demo attendance data', function () {
    $this->seed();

    expect(Major::query()->count())->toBe(3)
        ->and(User::query()->count())->toBe(5)
        ->and(Student::query()->count())->toBe(3)
        ->and(Teacher::query()->count())->toBe(1)
        ->and(Attendance::query()->count())->toBe(2);

    $admin = User::query()->where('username', 'admin')->firstOrFail();
    $teacher = User::query()->where('username', 'guru01')->firstOrFail();
    $student = User::query()->where('username', 'siswa01')->firstOrFail();

    $this->assertModelExists($admin);
    $this->assertModelExists($teacher);
    $this->assertModelExists($student);

    expect($admin->is_superadmin)->toBeTrue()
        ->and($admin->user_type)->toBe('admin')
        ->and($teacher->teacher)->not->toBeNull()
        ->and($student->student)->not->toBeNull()
        ->and(Hash::check('password', $admin->password))->toBeTrue();

    $completedAttendance = Attendance::query()->where('status', 'completed')->first();
    $checkedInAttendance = Attendance::query()->where('status', 'checked_in')->first();

    expect($completedAttendance)->not->toBeNull()
        ->and($checkedInAttendance)->not->toBeNull()
        ->and($completedAttendance->check_out_time)->not->toBeNull()
        ->and($checkedInAttendance->check_out_time)->toBeNull();
});
