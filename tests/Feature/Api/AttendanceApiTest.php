<?php

use App\Models\Attendance;
use App\Models\Major;
use App\Models\Schedule;
use App\Models\ScheduleLocation;
use App\Models\Student;
use App\Models\User;
use App\Models\UserFace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('user can login with username and receive sanctum token', function () {
    $user = User::factory()->create([
        'username' => 'student_one',
    ]);

    $response = $this->postJson('/api/auth/login', [
        'login' => 'student_one',
        'password' => 'password',
        'device_name' => 'android',
    ]);

    $response->assertSuccessful()
        ->assertJsonPath('user.username', 'student_one')
        ->assertJsonStructure(['token', 'token_type', 'user']);
});

test('student can check in when schedule is active and within radius', function () {
    Carbon::setTestNow('2026-04-24 07:30:00');

    $user = User::factory()->create();
    $schedule = Schedule::factory()->create([
        'user_id' => $user->id,
        'start_date' => now()->toDateString(),
        'end_date' => now()->toDateString(),
    ]);
    ScheduleLocation::factory()->create([
        'schedule_id' => $schedule->id,
        'latitude' => -6.2000000,
        'longitude' => 106.8166660,
        'radius' => 150,
    ]);

    Sanctum::actingAs($user);

    $response = $this->postJson('/api/attendance/check-in', [
        'schedule_id' => $schedule->id,
        'latitude' => -6.2001000,
        'longitude' => 106.8166000,
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.status', 'checked_in');

    $this->assertDatabaseHas('attendances', [
        'user_id' => $user->id,
        'schedule_id' => $schedule->id,
        'status' => 'checked_in',
    ]);

    $this->assertDatabaseHas('attendance_audits', [
        'user_id' => $user->id,
        'action' => 'check-in',
        'status' => 'success',
    ]);
});

test('student cannot check in outside schedule radius', function () {
    Carbon::setTestNow('2026-04-24 07:30:00');

    $user = User::factory()->create();
    $schedule = Schedule::factory()->create([
        'user_id' => $user->id,
        'start_date' => now()->toDateString(),
        'end_date' => now()->toDateString(),
    ]);
    ScheduleLocation::factory()->create([
        'schedule_id' => $schedule->id,
        'radius' => 50,
    ]);

    Sanctum::actingAs($user);

    $response = $this->postJson('/api/attendance/check-in', [
        'schedule_id' => $schedule->id,
        'latitude' => -6.2100000,
        'longitude' => 106.8266660,
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['latitude']);

    expect(Attendance::count())->toBe(0);

    $this->assertDatabaseHas('attendance_audits', [
        'user_id' => $user->id,
        'action' => 'check-in',
        'status' => 'failed',
    ]);
});

test('student can check out after checking in', function () {
    Carbon::setTestNow('2026-04-24 14:00:00');

    $user = User::factory()->create();
    $schedule = Schedule::factory()->create([
        'user_id' => $user->id,
        'start_date' => now()->toDateString(),
        'end_date' => now()->toDateString(),
    ]);
    ScheduleLocation::factory()->create([
        'schedule_id' => $schedule->id,
    ]);
    $attendance = Attendance::factory()->create([
        'user_id' => $user->id,
        'schedule_id' => $schedule->id,
        'check_in_time' => now()->copy()->subHours(6),
        'check_out_time' => null,
        'status' => 'checked_in',
    ]);

    Sanctum::actingAs($user);

    $response = $this->postJson('/api/attendance/check-out', [
        'schedule_id' => $schedule->id,
    ]);

    $response->assertSuccessful()
        ->assertJsonPath('data.id', $attendance->id)
        ->assertJsonPath('data.status', 'completed');

    $this->assertDatabaseHas('attendances', [
        'id' => $attendance->id,
        'status' => 'completed',
    ]);
});

test('admin can get attendance summary filtered by class and major', function () {
    Carbon::setTestNow('2026-04-24 10:00:00');

    $majorA = Major::factory()->create(['name' => 'RPL 1']);
    $majorB = Major::factory()->create(['name' => 'TKJ 1']);
    $admin = User::factory()->admin()->create();
    $studentA = User::factory()->create();
    $studentB = User::factory()->create();

    Student::factory()->create([
        'user_id' => $studentA->id,
        'major_id' => $majorA->id,
        'class' => '10-A',
    ]);
    Student::factory()->create([
        'user_id' => $studentB->id,
        'major_id' => $majorB->id,
        'class' => '10-B',
    ]);

    $scheduleA = Schedule::factory()->create(['user_id' => $studentA->id]);
    $scheduleB = Schedule::factory()->create(['user_id' => $studentB->id]);

    Attendance::factory()->completed()->create([
        'user_id' => $studentA->id,
        'schedule_id' => $scheduleA->id,
        'check_in_time' => now()->copy()->subHour(),
        'check_out_time' => now(),
    ]);
    Attendance::factory()->create([
        'user_id' => $studentB->id,
        'schedule_id' => $scheduleB->id,
        'check_in_time' => now()->copy()->subHour(),
        'check_out_time' => null,
    ]);

    Sanctum::actingAs($admin);

    $response = $this->getJson('/api/attendance/summary?start_date=2026-04-24&end_date=2026-04-24&class=10-A&major_id='.$majorA->id);

    $response->assertSuccessful()
        ->assertJsonPath('totals.attendances', 1)
        ->assertJsonPath('totals.completed', 1)
        ->assertJsonPath('totals.pending_check_out', 0)
        ->assertJsonPath('filters.class', '10-A')
        ->assertJsonPath('filters.major_id', $majorA->id);
});

test('check-in fails when schedule requires face recognition but no photo provided', function () {
    Carbon::setTestNow('2026-04-24 07:30:00');

    $user = User::factory()->create();
    $schedule = Schedule::factory()->requiresFaceRecognition()->create([
        'user_id' => $user->id,
        'start_date' => now()->toDateString(),
        'end_date' => now()->toDateString(),
    ]);
    ScheduleLocation::factory()->create([
        'schedule_id' => $schedule->id,
        'latitude' => -6.2000000,
        'longitude' => 106.8166660,
        'radius' => 150,
    ]);

    Sanctum::actingAs($user);

    $response = $this->postJson('/api/attendance/check-in', [
        'schedule_id' => $schedule->id,
        'latitude' => -6.2001000,
        'longitude' => 106.8166000,
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['face_photo']);
});

test('check-in succeeds when schedule requires face recognition and photo is provided', function () {
    Carbon::setTestNow('2026-04-24 07:30:00');

    $user = User::factory()->create();
    $schedule = Schedule::factory()->requiresFaceRecognition()->create([
        'user_id' => $user->id,
        'start_date' => now()->toDateString(),
        'end_date' => now()->toDateString(),
    ]);
    ScheduleLocation::factory()->create([
        'schedule_id' => $schedule->id,
        'latitude' => -6.2000000,
        'longitude' => 106.8166660,
        'radius' => 150,
    ]);

    // Simpan foto referensi agar FaceVerificationService bisa skip (masa transisi)
    UserFace::factory()->create([
        'user_id' => $user->id,
        'is_primary' => true,
    ]);

    Sanctum::actingAs($user);

    $response = $this->postJson('/api/attendance/check-in', [
        'schedule_id' => $schedule->id,
        'latitude' => -6.2001000,
        'longitude' => 106.8166000,
        'face_photo' => UploadedFile::fake()->image('selfie.jpg'),
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.status', 'checked_in');
});
