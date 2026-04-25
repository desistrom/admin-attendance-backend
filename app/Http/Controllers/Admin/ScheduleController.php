<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreScheduleRequest;
use App\Http\Requests\Admin\UpdateScheduleRequest;
use App\Models\Major;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ScheduleController extends Controller
{
    public function index(Request $request): Response
    {
        $editingSchedule = $request->integer('edit')
            ? Schedule::query()->with(['location'])->find($request->integer('edit'))
            : null;

        $schedules = Schedule::query()
            ->with(['user.student.major', 'user.teacher', 'location'])
            ->latest('id')
            ->paginate(8)
            ->withQueryString()
            ->through(fn (Schedule $schedule): array => $this->schedulePayload($schedule));

        return Inertia::render('admin/schedules/Index', [
            'filters' => [
                'edit' => $request->integer('edit') ?: null,
            ],
            'schedules' => $schedules,
            'editingSchedule' => $editingSchedule ? $this->schedulePayload($editingSchedule) : null,
            'userOptions' => User::query()
                ->with(['student.major', 'teacher'])
                ->where('status', 'active')
                ->orderBy('name')
                ->get()
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'label' => $user->name.' ('.$user->username.')',
                    'description' => $user->student
                        ? $user->student->class.' - '.($user->student->major?->name ?? 'Tanpa jurusan')
                        : ($user->teacher?->subject ?? strtoupper((string) $user->user_type)),
                ])
                ->values(),
            'stats' => [
                'total' => Schedule::query()->count(),
                'active' => Schedule::query()->where('status', 'active')->count(),
                'students' => Student::query()->count(),
                'majors' => Major::query()->count(),
            ],
        ]);
    }

    public function store(StoreScheduleRequest $request): RedirectResponse
    {
        $schedule = Schedule::query()->create($request->safe()->except(['latitude', 'longitude', 'radius']));

        $schedule->location()->create($request->safe()->only(['latitude', 'longitude', 'radius']));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Schedule created successfully.']);

        return to_route('admin.schedules.index');
    }

    public function update(UpdateScheduleRequest $request, Schedule $schedule): RedirectResponse
    {
        $schedule->update($request->safe()->except(['latitude', 'longitude', 'radius']));

        $schedule->location()->updateOrCreate([], $request->safe()->only(['latitude', 'longitude', 'radius']));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Schedule updated successfully.']);

        return to_route('admin.schedules.index');
    }

    public function destroy(Schedule $schedule): RedirectResponse
    {
        $schedule->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Schedule deleted successfully.']);

        return to_route('admin.schedules.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function schedulePayload(Schedule $schedule): array
    {
        return [
            'id' => $schedule->id,
            'user_id' => $schedule->user_id,
            'user_name' => $schedule->user->student?->name ?? $schedule->user->teacher?->name ?? $schedule->user->name,
            'username' => $schedule->user->username,
            'user_type' => $schedule->user->user_type,
            'class' => $schedule->user->student?->class ?? $schedule->user->teacher?->class,
            'major' => $schedule->user->student?->major?->name,
            'check_in_time' => substr($schedule->check_in_time, 0, 5),
            'check_out_time' => substr($schedule->check_out_time, 0, 5),
            'start_date' => $schedule->start_date?->toDateString(),
            'end_date' => $schedule->end_date?->toDateString(),
            'status' => $schedule->status,
            'location' => [
                'latitude' => $schedule->location?->latitude,
                'longitude' => $schedule->location?->longitude,
                'radius' => $schedule->location?->radius,
            ],
        ];
    }
}
