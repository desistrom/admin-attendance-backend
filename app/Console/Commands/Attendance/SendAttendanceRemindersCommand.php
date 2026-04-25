<?php

namespace App\Console\Commands\Attendance;

use App\Jobs\SendAttendanceReminderJob;
use App\Models\Schedule;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

#[Signature('attendance:send-reminders')]
#[Description('Queue reminder notifications for upcoming attendance schedules')]
class SendAttendanceRemindersCommand extends Command
{
    public function handle(): int
    {
        $now = Carbon::now();
        $targetTime = $now->copy()->addMinutes(15)->format('H:i:00');

        $schedules = Schedule::query()
            ->where('status', 'active')
            ->whereDate('start_date', '<=', $now->toDateString())
            ->whereDate('end_date', '>=', $now->toDateString())
            ->where('check_in_time', $targetTime)
            ->pluck('id');

        foreach ($schedules as $scheduleId) {
            SendAttendanceReminderJob::dispatch($scheduleId);
        }

        $this->info('Queued '.$schedules->count().' attendance reminder(s).');

        return self::SUCCESS;
    }
}
