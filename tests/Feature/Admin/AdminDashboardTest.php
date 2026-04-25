<?php

use App\Models\Attendance;
use App\Models\Schedule;
use App\Models\ScheduleLocation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('admin can view the admin dashboard', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/Dashboard')
            ->has('stats')
            ->has('filterOptions.majors')
            ->has('filterOptions.classes'),
        );
});

test('non admin users cannot access admin dashboard', function () {
    $student = User::factory()->create();

    $this->actingAs($student)
        ->get(route('dashboard'))
        ->assertForbidden();
});

test('admin can view schedule management page', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.schedules.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/schedules/Index')
            ->has('schedules.data')
            ->has('userOptions')
            ->has('stats'),
        );
});

test('admin can create update and delete schedules from admin module', function () {
    $admin = User::factory()->admin()->create();
    $targetUser = User::factory()->create();

    $payload = [
        'user_id' => $targetUser->id,
        'check_in_time' => '07:00',
        'check_out_time' => '15:00',
        'start_date' => now()->toDateString(),
        'end_date' => now()->addWeek()->toDateString(),
        'status' => 'active',
        'latitude' => -6.2000000,
        'longitude' => 106.8166660,
        'radius' => 150,
    ];

    $this->actingAs($admin)
        ->post(route('admin.schedules.store'), $payload)
        ->assertRedirect(route('admin.schedules.index'));

    $schedule = Schedule::query()->latest('id')->first();

    expect($schedule)->not->toBeNull();
    $this->assertDatabaseHas('schedules', [
        'id' => $schedule->id,
        'user_id' => $targetUser->id,
        'status' => 'active',
    ]);
    $this->assertDatabaseHas('schedule_locations', [
        'schedule_id' => $schedule->id,
        'radius' => 150,
    ]);

    $this->actingAs($admin)
        ->put(route('admin.schedules.update', $schedule), [
            ...$payload,
            'status' => 'inactive',
            'radius' => 200,
        ])
        ->assertRedirect(route('admin.schedules.index'));

    $this->assertDatabaseHas('schedules', [
        'id' => $schedule->id,
        'status' => 'inactive',
    ]);
    $this->assertDatabaseHas('schedule_locations', [
        'schedule_id' => $schedule->id,
        'radius' => 200,
    ]);

    $this->actingAs($admin)
        ->delete(route('admin.schedules.destroy', $schedule))
        ->assertRedirect(route('admin.schedules.index'));

    $this->assertModelMissing($schedule);
    expect(ScheduleLocation::query()->count())->toBe(0);
});

test('admin can view attendance monitoring page', function () {
    $admin = User::factory()->admin()->create();
    $student = User::factory()->create();
    $schedule = Schedule::factory()->create(['user_id' => $student->id]);
    ScheduleLocation::factory()->create(['schedule_id' => $schedule->id]);
    Attendance::factory()->create([
        'user_id' => $student->id,
        'schedule_id' => $schedule->id,
        'check_in_time' => now(),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.attendance.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/attendance/Index')
            ->has('attendances.data', 1)
            ->has('stats')
            ->has('filterOptions.majors')
            ->has('filterOptions.classes'),
        );
});
