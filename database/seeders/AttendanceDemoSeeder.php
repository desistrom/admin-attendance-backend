<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Major;
use App\Models\Schedule;
use App\Models\ScheduleLocation;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AttendanceDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $demoCodes = ['ADM001', 'TCH001', 'STD001', 'STD002', 'STD003'];

            User::query()->whereIn('code', $demoCodes)->delete();

            $majors = collect([
                'RPL',
                'TKJ',
                'Multimedia',
            ])->mapWithKeys(function (string $name): array {
                $major = Major::query()->updateOrCreate(['name' => $name], ['name' => $name]);

                return [$name => $major];
            });

            $admin = User::factory()->superAdmin()->create([
                'code' => 'ADM001',
                'username' => 'admin',
                'name' => 'Administrator Sekolah',
                'email' => 'admin@attendance.test',
            ]);

            $teacherUser = User::factory()->teacher()->create([
                'code' => 'TCH001',
                'username' => 'guru01',
                'name' => 'Budi Santoso',
                'email' => 'guru01@attendance.test',
            ]);

            Teacher::query()->create([
                'user_id' => $teacherUser->id,
                'name' => 'Budi Santoso',
                'subject' => 'Informatika',
                'class' => '11-RPL-1',
            ]);

            $studentDefinitions = [
                [
                    'code' => 'STD001',
                    'username' => 'siswa01',
                    'name' => 'Aisyah Putri',
                    'email' => 'siswa01@attendance.test',
                    'class' => '11-RPL-1',
                    'semester' => 5,
                    'gender' => 'female',
                    'major' => 'RPL',
                    'schedule' => ['07:00:00', '15:00:00'],
                    'attendance' => 'completed',
                ],
                [
                    'code' => 'STD002',
                    'username' => 'siswa02',
                    'name' => 'Rizky Ramadhan',
                    'email' => 'siswa02@attendance.test',
                    'class' => '11-TKJ-1',
                    'semester' => 5,
                    'gender' => 'male',
                    'major' => 'TKJ',
                    'schedule' => ['07:30:00', '15:30:00'],
                    'attendance' => 'checked_in',
                ],
                [
                    'code' => 'STD003',
                    'username' => 'siswa03',
                    'name' => 'Nadia Lestari',
                    'email' => 'siswa03@attendance.test',
                    'class' => '10-MM-1',
                    'semester' => 3,
                    'gender' => 'female',
                    'major' => 'Multimedia',
                    'schedule' => ['08:00:00', '14:00:00'],
                    'attendance' => 'none',
                ],
            ];

            foreach ($studentDefinitions as $definition) {
                $studentUser = User::factory()->create([
                    'code' => $definition['code'],
                    'username' => $definition['username'],
                    'name' => $definition['name'],
                    'email' => $definition['email'],
                ]);

                Student::query()->create([
                    'user_id' => $studentUser->id,
                    'name' => $definition['name'],
                    'class' => $definition['class'],
                    'semester' => $definition['semester'],
                    'gender' => $definition['gender'],
                    'major_id' => $majors[$definition['major']]->id,
                ]);

                $schedule = Schedule::query()->create([
                    'user_id' => $studentUser->id,
                    'check_in_time' => $definition['schedule'][0],
                    'check_out_time' => $definition['schedule'][1],
                    'start_date' => Carbon::today()->subWeek()->toDateString(),
                    'end_date' => Carbon::today()->addMonth()->toDateString(),
                    'status' => 'active',
                ]);

                ScheduleLocation::query()->create([
                    'schedule_id' => $schedule->id,
                    'latitude' => -6.2000000,
                    'longitude' => 106.8166660,
                    'radius' => 150,
                ]);

                if ($definition['attendance'] === 'completed') {
                    Attendance::query()->create([
                        'user_id' => $studentUser->id,
                        'schedule_id' => $schedule->id,
                        'status' => 'completed',
                        'check_in_time' => Carbon::today()->setTime(7, 2),
                        'check_out_time' => Carbon::today()->setTime(15, 1),
                        'latitude' => -6.2001000,
                        'longitude' => 106.8166000,
                    ]);
                }

                if ($definition['attendance'] === 'checked_in') {
                    Attendance::query()->create([
                        'user_id' => $studentUser->id,
                        'schedule_id' => $schedule->id,
                        'status' => 'checked_in',
                        'check_in_time' => Carbon::today()->setTime(7, 31),
                        'check_out_time' => null,
                        'latitude' => -6.2000500,
                        'longitude' => 106.8166100,
                    ]);
                }
            }

            Schedule::query()->create([
                'user_id' => $teacherUser->id,
                'check_in_time' => '06:30:00',
                'check_out_time' => '14:30:00',
                'start_date' => Carbon::today()->subWeek()->toDateString(),
                'end_date' => Carbon::today()->addMonth()->toDateString(),
                'status' => 'active',
            ])->location()->create([
                'latitude' => -6.2000000,
                'longitude' => 106.8166660,
                'radius' => 200,
            ]);

            Schedule::query()->create([
                'user_id' => $admin->id,
                'check_in_time' => '06:00:00',
                'check_out_time' => '14:00:00',
                'start_date' => Carbon::today()->subWeek()->toDateString(),
                'end_date' => Carbon::today()->addMonth()->toDateString(),
                'status' => 'active',
            ])->location()->create([
                'latitude' => -6.2000000,
                'longitude' => 106.8166660,
                'radius' => 250,
            ]);
        });
    }
}
