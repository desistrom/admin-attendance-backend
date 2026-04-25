<?php

// Tujuan     : Logika bisnis utama presensi: check-in/check-out dengan validasi waktu,
//              geofence Haversine, verifikasi wajah, transaksi DB, dan audit trail.
// Caller     : Api\AttendanceController
// Dependensi : FaceVerificationService, model Attendance/AttendanceAudit/Schedule/ScheduleLocation/User
// Main Functions: checkIn(), checkOut(), summary()
// Side Effects: DB write (attendances, attendance_audits), HTTP call ke face recognition service

namespace App\Services;

use App\Models\Attendance;
use App\Models\AttendanceAudit;
use App\Models\Schedule;
use App\Models\ScheduleLocation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public function __construct(private readonly FaceVerificationService $faceVerificationService) {}

    public function checkIn(User $user, array $payload): Attendance
    {
        try {
            $schedule = $this->resolveSchedule($user, (int) $payload['schedule_id']);

            $this->ensureCheckInAllowed($user, $schedule, (float) $payload['latitude'], (float) $payload['longitude']);

            /** @var UploadedFile|null $facePhoto */
            $facePhoto = $payload['face_photo'] ?? null;

            if ($schedule->face_recognition_required && ! $facePhoto instanceof UploadedFile) {
                $this->fail('face_photo', 'Face photo is required for this schedule.');
            }

            if ($facePhoto instanceof UploadedFile) {
                $this->faceVerificationService->verify($user, $facePhoto);
            }

            $attendance = DB::transaction(function () use ($user, $schedule, $payload) {
                return Attendance::query()->create([
                    'user_id' => $user->id,
                    'schedule_id' => $schedule->id,
                    'status' => 'checked_in',
                    'check_in_time' => now(),
                    'latitude' => $payload['latitude'],
                    'longitude' => $payload['longitude'],
                ]);
            });

            $this->audit($user, 'check-in', 'success', $payload, 'Attendance check-in succeeded.', $attendance);

            return $attendance;
        } catch (ValidationException $exception) {
            $this->audit($user, 'check-in', 'failed', $payload, collect($exception->errors())->flatten()->join(' '));

            throw $exception;
        }
    }

    public function checkOut(User $user, array $payload): Attendance
    {
        try {
            $schedule = $this->resolveSchedule($user, (int) $payload['schedule_id']);
            $this->ensureTimeWindowIsOpen($schedule, 'check-out');

            $attendance = Attendance::query()
                ->whereBelongsTo($user)
                ->whereBelongsTo($schedule)
                ->whereDate('check_in_time', now()->toDateString())
                ->latest('id')
                ->first();

            if (! $attendance || ! $attendance->check_in_time) {
                $this->fail('schedule_id', 'You must check in before checking out.');
            }

            if ($attendance->check_out_time) {
                $this->fail('schedule_id', 'You have already checked out for this schedule.');
            }

            $attendance->forceFill([
                'status' => 'completed',
                'check_out_time' => now(),
            ])->save();

            $this->audit($user, 'check-out', 'success', $payload, 'Attendance check-out succeeded.', $attendance);

            return $attendance;
        } catch (ValidationException $exception) {
            $this->audit($user, 'check-out', 'failed', $payload, collect($exception->errors())->flatten()->join(' '));

            throw $exception;
        }
    }

    /**
     * @return array<string, int|string|null>
     */
    public function summary(User $user, array $filters): array
    {
        $startDate = $filters['start_date'] ?? now()->toDateString();
        $endDate = $filters['end_date'] ?? now()->toDateString();

        $query = Attendance::query()
            ->whereDate('check_in_time', '>=', $startDate)
            ->whereDate('check_in_time', '<=', $endDate)
            ->when(! $user->isAdmin(), fn (Builder $builder) => $builder->whereBelongsTo($user))
            ->when($user->isAdmin() && ! empty($filters['user_id']), fn (Builder $builder) => $builder->where('user_id', $filters['user_id']))
            ->when(! empty($filters['class']) || ! empty($filters['major_id']), function (Builder $builder) use ($filters) {
                $builder->whereHas('user.student', function (Builder $studentQuery) use ($filters) {
                    if (! empty($filters['class'])) {
                        $studentQuery->where('class', $filters['class']);
                    }

                    if (! empty($filters['major_id'])) {
                        $studentQuery->where('major_id', $filters['major_id']);
                    }
                });
            });

        return [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'class' => $filters['class'] ?? null,
            'major_id' => $filters['major_id'] ?? null,
            'user_id' => $user->isAdmin() ? ($filters['user_id'] ?? null) : $user->id,
            'attendances' => (clone $query)->count(),
            'completed' => (clone $query)->whereNotNull('check_out_time')->count(),
            'pending_check_out' => (clone $query)->whereNull('check_out_time')->count(),
            'unique_users' => (clone $query)->distinct('user_id')->count('user_id'),
        ];
    }

    private function resolveSchedule(User $user, int $scheduleId): Schedule
    {
        return Schedule::query()
            ->with('location')
            ->when(! $user->isAdmin(), fn (Builder $builder) => $builder->whereBelongsTo($user))
            ->findOrFail($scheduleId);
    }

    private function ensureCheckInAllowed(User $user, Schedule $schedule, float $latitude, float $longitude): void
    {
        $this->ensureTimeWindowIsOpen($schedule, 'check-in');

        $existingAttendance = Attendance::query()
            ->whereBelongsTo($user)
            ->whereBelongsTo($schedule)
            ->whereDate('check_in_time', now()->toDateString())
            ->exists();

        if ($existingAttendance) {
            $this->fail('schedule_id', 'You have already checked in for this schedule.');
        }

        if (! $schedule->location) {
            $this->fail('schedule_id', 'This schedule does not have a check-in location configured.');
        }

        $distance = $this->calculateDistanceInMeters($latitude, $longitude, $schedule->location);

        if ($distance > $schedule->location->radius) {
            $this->fail('latitude', 'Your location is outside the allowed attendance radius.');
        }
    }

    private function ensureTimeWindowIsOpen(Schedule $schedule, string $action): void
    {
        $today = now()->toDateString();

        if ($schedule->status !== 'active') {
            $this->fail('schedule_id', 'The selected schedule is inactive.');
        }

        if ($today < $schedule->start_date->toDateString() || $today > $schedule->end_date->toDateString()) {
            $this->fail('schedule_id', 'The selected schedule is not active on this date.');
        }

        $now = now();
        $windowStart = Carbon::parse($today.' '.$schedule->check_in_time);
        $windowEnd = Carbon::parse($today.' '.$schedule->check_out_time);

        if ($action === 'check-in') {
            $windowStart = $windowStart->copy()->subHour();
        }

        if (! $now->betweenIncluded($windowStart, $windowEnd)) {
            $this->fail('schedule_id', 'The current time is outside the allowed attendance window.');
        }
    }

    private function calculateDistanceInMeters(float $latitude, float $longitude, ScheduleLocation $location): float
    {
        $earthRadius = 6371000;

        $latitudeDelta = deg2rad($location->latitude - $latitude);
        $longitudeDelta = deg2rad($location->longitude - $longitude);

        $haversine = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($latitude)) * cos(deg2rad($location->latitude)) * sin($longitudeDelta / 2) ** 2;

        return 2 * $earthRadius * asin(min(1, sqrt($haversine)));
    }

    private function audit(User $user, string $action, string $status, array $payload, ?string $message = null, ?Attendance $attendance = null): void
    {
        AttendanceAudit::query()->create([
            'user_id' => $user->id,
            'attendance_id' => $attendance?->id,
            'action' => $action,
            'status' => $status,
            'message' => $message,
            'payload' => $payload,
        ]);
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([
            $field => [$message],
        ]);
    }
}
