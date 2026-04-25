<?php

namespace App\Jobs;

use App\Models\Schedule;
use App\Services\FirebaseNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendAttendanceReminderJob implements ShouldQueue
{
    use Queueable;

    public function __construct(private int $scheduleId)
    {
        $this->onQueue('notifications');
    }

    public function handle(FirebaseNotifier $firebaseNotifier): void
    {
        $schedule = Schedule::query()->with('user')->find($this->scheduleId);

        if (! $schedule || ! $schedule->user) {
            return;
        }

        $firebaseNotifier->sendScheduleReminder($schedule->user, $schedule);
    }
}
