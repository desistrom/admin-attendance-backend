<?php

namespace App\Services;

use App\Models\Schedule;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FirebaseNotifier
{
    public function sendScheduleReminder(User $user, Schedule $schedule): void
    {
        $endpoint = config('services.firebase.endpoint');

        if (! $user->firebase_token || ! $endpoint) {
            Log::info('Skipping Firebase reminder.', [
                'user_id' => $user->id,
                'schedule_id' => $schedule->id,
            ]);

            return;
        }

        Http::acceptJson()
            ->timeout(10)
            ->connectTimeout(5)
            ->withToken((string) config('services.firebase.server_key'))
            ->post($endpoint, [
                'to' => $user->firebase_token,
                'notification' => [
                    'title' => 'Attendance Reminder',
                    'body' => 'Your attendance window starts at '.$schedule->check_in_time.'.',
                ],
                'data' => [
                    'schedule_id' => $schedule->id,
                    'check_in_time' => $schedule->check_in_time,
                ],
            ])
            ->throw();
    }
}
