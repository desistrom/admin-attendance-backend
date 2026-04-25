<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ScheduleResource;
use App\Models\Schedule;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Schedule::query()
            ->with(['location', 'user.student.major', 'user.teacher'])
            ->latest('id');

        if (! $user->isAdmin()) {
            $query->whereBelongsTo($user);
        } elseif ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }

        if ($request->boolean('active_only', true)) {
            $today = now()->toDateString();

            $query->where('status', 'active')
                ->whereDate('start_date', '<=', $today)
                ->whereDate('end_date', '>=', $today);
        }

        return ScheduleResource::collection($query->get());
    }
}
