<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Major;
use App\Models\Schedule;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $selectedDate = $request->date('date')?->toDateString() ?? now()->toDateString();
        $selectedClass = $request->string('class')->value() ?: null;
        $selectedMajorId = $request->integer('major_id') ?: null;

        $scheduleQuery = Schedule::query()
            ->with(['user.student.major', 'location'])
            ->whereDate('start_date', '<=', $selectedDate)
            ->whereDate('end_date', '>=', $selectedDate)
            ->where('status', 'active')
            ->when($selectedClass || $selectedMajorId, function (Builder $builder) use ($selectedClass, $selectedMajorId) {
                $builder->whereHas('user.student', function (Builder $studentQuery) use ($selectedClass, $selectedMajorId) {
                    if ($selectedClass) {
                        $studentQuery->where('class', $selectedClass);
                    }

                    if ($selectedMajorId) {
                        $studentQuery->where('major_id', $selectedMajorId);
                    }
                });
            });

        $attendanceQuery = Attendance::query()
            ->with(['user.student.major', 'schedule.location'])
            ->whereDate('attendances.check_in_time', $selectedDate)
            ->when($selectedClass || $selectedMajorId, function (Builder $builder) use ($selectedClass, $selectedMajorId) {
                $builder->whereHas('user.student', function (Builder $studentQuery) use ($selectedClass, $selectedMajorId) {
                    if ($selectedClass) {
                        $studentQuery->where('class', $selectedClass);
                    }

                    if ($selectedMajorId) {
                        $studentQuery->where('major_id', $selectedMajorId);
                    }
                });
            });

        $recentAttendances = (clone $attendanceQuery)
            ->latest('attendances.check_in_time')
            ->take(8)
            ->get()
            ->map(fn (Attendance $attendance): array => [
                'id' => $attendance->id,
                'student_name' => $attendance->user->student?->name ?? $attendance->user->name,
                'class' => $attendance->user->student?->class,
                'major' => $attendance->user->student?->major?->name,
                'status' => $attendance->status,
                'check_in_time' => $attendance->check_in_time?->format('H:i'),
                'check_out_time' => $attendance->check_out_time?->format('H:i'),
                'schedule' => [
                    'latitude' => $attendance->schedule->location?->latitude,
                    'longitude' => $attendance->schedule->location?->longitude,
                    'radius' => $attendance->schedule->location?->radius,
                ],
            ])
            ->values();

        $lateCount = (clone $attendanceQuery)
            ->join('schedules', 'schedules.id', '=', 'attendances.schedule_id')
            ->whereRaw('CAST(attendances.check_in_time AS time) > schedules.check_in_time')
            ->count();

        $stats = [
            'present' => (clone $attendanceQuery)->count(),
            'late' => $lateCount,
            'absent' => (clone $scheduleQuery)
                ->whereDoesntHave('attendances', fn (Builder $builder) => $builder->whereDate('attendances.check_in_time', $selectedDate))
                ->count(),
            'active_schedules' => (clone $scheduleQuery)->count(),
        ];

        return Inertia::render('admin/Dashboard', [
            'filters' => [
                'date' => $selectedDate,
                'class' => $selectedClass,
                'major_id' => $selectedMajorId,
            ],
            'filterOptions' => [
                'classes' => Student::query()->distinct()->orderBy('class')->pluck('class')->values(),
                'majors' => Major::query()->orderBy('name')->get(['id', 'name']),
            ],
            'stats' => $stats,
            'recentAttendances' => $recentAttendances,
            'scheduleMap' => (clone $scheduleQuery)
                ->latest('id')
                ->first()?->location
                ? [
                    'latitude' => (clone $scheduleQuery)->latest('id')->first()->location?->latitude,
                    'longitude' => (clone $scheduleQuery)->latest('id')->first()->location?->longitude,
                    'radius' => (clone $scheduleQuery)->latest('id')->first()->location?->radius,
                ]
                : null,
        ]);
    }
}
