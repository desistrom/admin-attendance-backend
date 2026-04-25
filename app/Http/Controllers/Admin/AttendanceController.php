<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Major;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends Controller
{
    public function index(Request $request): Response
    {
        $selectedDate = $request->date('date')?->toDateString() ?? now()->toDateString();
        $selectedClass = $request->string('class')->value() ?: null;
        $selectedMajorId = $request->integer('major_id') ?: null;

        $attendanceQuery = Attendance::query()
            ->with(['user.student.major', 'schedule.location'])
            ->when($selectedDate, fn (Builder $builder) => $builder->whereDate('attendances.check_in_time', $selectedDate))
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

        $attendances = $attendanceQuery
            ->latest('attendances.check_in_time')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Attendance $attendance): array => [
                'id' => $attendance->id,
                'student_name' => $attendance->user->student?->name ?? $attendance->user->name,
                'username' => $attendance->user->username,
                'class' => $attendance->user->student?->class,
                'major' => $attendance->user->student?->major?->name,
                'status' => $attendance->status,
                'check_in_time' => $attendance->check_in_time?->format('Y-m-d H:i'),
                'check_out_time' => $attendance->check_out_time?->format('Y-m-d H:i'),
                'latitude' => $attendance->latitude,
                'longitude' => $attendance->longitude,
                'schedule' => [
                    'id' => $attendance->schedule_id,
                    'check_in_time' => $attendance->schedule->check_in_time,
                    'check_out_time' => $attendance->schedule->check_out_time,
                    'latitude' => $attendance->schedule->location?->latitude,
                    'longitude' => $attendance->schedule->location?->longitude,
                    'radius' => $attendance->schedule->location?->radius,
                ],
            ]);

        $lateCount = (clone $attendanceQuery)
            ->join('schedules', 'schedules.id', '=', 'attendances.schedule_id')
            ->whereRaw('CAST(attendances.check_in_time AS time) > schedules.check_in_time')
            ->count();

        return Inertia::render('admin/attendance/Index', [
            'filters' => [
                'date' => $selectedDate,
                'class' => $selectedClass,
                'major_id' => $selectedMajorId,
            ],
            'filterOptions' => [
                'classes' => Student::query()->distinct()->orderBy('class')->pluck('class')->values(),
                'majors' => Major::query()->orderBy('name')->get(['id', 'name']),
            ],
            'attendances' => $attendances,
            'stats' => [
                'total' => (clone $attendanceQuery)->count(),
                'completed' => (clone $attendanceQuery)->whereNotNull('attendances.check_out_time')->count(),
                'pending' => (clone $attendanceQuery)->whereNull('attendances.check_out_time')->count(),
                'late' => $lateCount,
            ],
        ]);
    }
}
