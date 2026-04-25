<?php

// Tujuan     : Endpoint API mobile untuk operasi presensi: check-in, check-out, riwayat, ringkasan
// Caller     : Mobile app (auth:sanctum), route api.attendance.*
// Dependensi : AttendanceService, Form Requests, AttendanceResource
// Main Functions: checkIn(), checkOut(), history(), summary()
// Side Effects: DB write via AttendanceService, HTTP call ke face recognition service (saat check-in)

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Attendance\AttendanceHistoryRequest;
use App\Http\Requests\Api\Attendance\AttendanceSummaryRequest;
use App\Http\Requests\Api\Attendance\CheckInRequest;
use App\Http\Requests\Api\Attendance\CheckOutRequest;
use App\Http\Resources\AttendanceResource;
use App\Http\Resources\AttendanceSummaryResource;
use App\Models\Attendance;
use App\Services\AttendanceService;
use Illuminate\Http\JsonResponse;

class AttendanceController extends Controller
{
    public function __construct(private AttendanceService $attendanceService) {}

    public function checkIn(CheckInRequest $request): JsonResponse
    {
        $payload = array_merge(
            $request->validated(),
            ['face_photo' => $request->file('face_photo')],
        );

        $attendance = $this->attendanceService->checkIn($request->user(), $payload);

        return response()->json([
            'message' => 'Check-in recorded successfully.',
            'data' => AttendanceResource::make($attendance->load('schedule.location'))->resolve(),
        ], 201);
    }

    public function checkOut(CheckOutRequest $request): JsonResponse
    {
        $attendance = $this->attendanceService->checkOut($request->user(), $request->validated());

        return response()->json([
            'message' => 'Check-out recorded successfully.',
            'data' => AttendanceResource::make($attendance->load('schedule.location'))->resolve(),
        ]);
    }

    public function history(AttendanceHistoryRequest $request)
    {
        $query = Attendance::query()
            ->with(['schedule.location'])
            ->latest('check_in_time');

        if (! $request->user()->isAdmin()) {
            $query->whereBelongsTo($request->user());
        } elseif ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }

        if ($request->filled('start_date')) {
            $query->whereDate('check_in_time', '>=', $request->date('start_date'));
        }

        if ($request->filled('end_date')) {
            $query->whereDate('check_in_time', '<=', $request->date('end_date'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->value());
        }

        return AttendanceResource::collection($query->paginate($request->integer('per_page', 15)));
    }

    public function summary(AttendanceSummaryRequest $request): AttendanceSummaryResource
    {
        return new AttendanceSummaryResource($this->attendanceService->summary($request->user(), $request->validated()));
    }
}
