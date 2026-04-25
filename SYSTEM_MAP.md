# SYSTEM_MAP.md

> Navigasi utama proyek — dibuat otomatis, satu kali jalan.

---

## Project Summary

**Tujuan:** Sistem manajemen presensi (attendance) berbasis web untuk institusi pendidikan. Admin mengelola data melalui dashboard SPA; pengguna (siswa/guru) melakukan check-in/check-out via API mobile.

**Tech Stack Utama:**
| Layer | Teknologi |
|---|---|
| Runtime | PHP 8.4 |
| Framework | Laravel 13 |
| Frontend SPA | Inertia.js v3 + Svelte 5 |
| Styling | Tailwind CSS v4 |
| Auth Web | Laravel Fortify v1 (session + 2FA) |
| Auth API | Laravel Sanctum v4 (token) |
| Database | PostgreSQL (primary), SQLite (test) |
| Queue | Laravel Queue — channel `notifications` |
| Push Notif | Firebase Cloud Messaging (FCM) |
| Frontend Route | Laravel Wayfinder v0 |

**Pola Arsitektur:**

- Monolitik Laravel dengan dua jalur: **Web (Inertia SPA)** untuk admin, **REST API (Sanctum)** untuk klien mobile.
- Layer: `Route → Controller → Service → Model (Eloquent) → DB`.
- Tidak ada Repository layer eksplisit; query langsung di Controller atau Service.

---

## Core Logic Flow (Function-Level Flowchart)

### 1. API Mobile — Check-In (dengan Face Recognition)

```
POST /api/attendance/check-in (auth:sanctum, multipart: face_photo opsional)
  → Api\AttendanceController::checkIn()
      → merge payload + request->file('face_photo')
  → AttendanceService::checkIn(User, payload)
      → resolveSchedule()                     — pastikan jadwal milik user
      → ensureCheckInAllowed()                — cek waktu window + geofence radius (Haversine)
      → FaceVerificationService::verify()     — [BARU] skip jika tidak ada foto referensi
            → UserFace::primary()->latest()   — ambil foto referensi
            → Http::post(FACE_RECOGNITION_URL/verify)  — kirim ke Python microservice
            → cek match == true && confidence >= 0.80
      → DB::transaction → Attendance::create()
      → audit() → AttendanceAudit::create()
  ← AttendanceResource (JSON 201)
```

### 2. API Mobile — Check-Out

```
POST /api/attendance/check-out (auth:sanctum)
  → Api\AttendanceController::checkOut()
  → AttendanceService::checkOut(User, payload)
      → resolveSchedule()
      → ensureTimeWindowIsOpen('check-out')
      → Attendance::find() → forceFill(status=completed, check_out_time)
      → audit() → AttendanceAudit::create()
  ← AttendanceResource (JSON 200)
```

### 3. API Mobile — Login

```
POST /api/auth/login
  → Api\AuthController::login()
      → User::where(username|code) → Hash::check()
      → user->createToken() (Sanctum)
  ← { token, user: UserResource }
```

### 4. Web Admin — Dashboard

```
GET /dashboard (auth + verified + EnsureAdmin)
  → Admin\DashboardController::index(Request)
      → Schedule::query() + Attendance::query() (dengan filter date/class/major)
      → hitung stats: present, late, absent, active_schedules
  → Inertia::render('admin/Dashboard', props)
  ← Svelte: pages/admin/Dashboard.svelte
```

### 5. Scheduled Job — Kirim Reminder FCM

```
Cron: php artisan attendance:send-reminders  (setiap menit / periodik)
  → SendAttendanceRemindersCommand::handle()
      → Schedule::where(check_in_time = now+15min)
      → SendAttendanceReminderJob::dispatch(scheduleId)  [queue: notifications]
  → Job: SendAttendanceReminderJob::handle()
      → FirebaseNotifier::sendScheduleReminder(User, Schedule)
      → Http::post(firebase.endpoint)  — FCM push ke device
```

### 6. Web Admin — CRUD Resource (contoh: Student)

```
GET|POST|PATCH|DELETE /admin/students (auth + verified + EnsureAdmin)
  → Admin\StudentController (resource)
  → Student::query() / create / update / delete
  ← Inertia::render('admin/students/...')
```

### 7. API Mobile — Registrasi Foto Wajah (Biometri)

```
GET|POST|DELETE /api/faces (auth:sanctum)
  → Api\FaceController::index() / store() / destroy()
      → store(): upload foto → Storage::store(faces/{user_id}) → UserFace::create()
                 foto pertama otomatis jadi primary
      → destroy(): hapus file + record; promote foto terlama jadi primary
  ← JSON { data: [...] }
```

### 8. Web Admin — Upload/Hapus Foto Wajah User

```
POST   /admin/users/{user}/faces  (auth + verified + EnsureAdmin)
DELETE /admin/users/{user}/faces/{userFace}
  → Admin\FaceController::store(User) / destroy(User, UserFace)
      → Storage::store / delete (faces/{user_id})
      → UserFace::create / delete
  ← redirect back() + flash toast
```

```
admin_backend/
├── app/
│   ├── Actions/Fortify/
│   │   ├── CreateNewUser.php
│   │   └── ResetUserPassword.php
│   ├── Console/Commands/Attendance/
│   │   └── SendAttendanceRemindersCommand.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/
│   │   │   │   ├── AttendanceController.php
│   │   │   │   ├── DashboardController.php
│   │   │   │   ├── FaceController.php          ← [BARU]
│   │   │   │   ├── MajorController.php
│   │   │   │   ├── ScheduleController.php
│   │   │   │   ├── StudentController.php
│   │   │   │   ├── TeacherController.php
│   │   │   │   └── UserController.php
│   │   │   ├── Api/
│   │   │   │   ├── AttendanceController.php
│   │   │   │   ├── AuthController.php
│   │   │   │   ├── FaceController.php          ← [BARU]
│   │   │   │   └── ScheduleController.php
│   │   │   └── Settings/
│   │   │       ├── ProfileController.php
│   │   │       └── SecurityController.php
│   │   ├── Middleware/
│   │   │   ├── EnsureAdmin.php
│   │   │   ├── HandleAppearance.php
│   │   │   └── HandleInertiaRequests.php
│   │   ├── Requests/
│   │   │   ├── Admin/
│   │   │   ├── Api/
│   │   │   └── Settings/
│   │   └── Resources/
│   │       ├── AttendanceResource.php
│   │       ├── AttendanceSummaryResource.php
│   │       ├── ScheduleResource.php
│   │       └── UserResource.php
│   ├── Jobs/
│   │   └── SendAttendanceReminderJob.php
│   ├── Models/
│   │   ├── Attendance.php
│   │   ├── AttendanceAudit.php
│   │   ├── Major.php
│   │   ├── Schedule.php
│   │   ├── ScheduleLocation.php
│   │   ├── Student.php
│   │   ├── Teacher.php
│   │   ├── User.php
│   │   └── UserFace.php                ← [BARU]
│   ├── Providers/
│   │   ├── AppServiceProvider.php
│   │   └── FortifyServiceProvider.php
│   └── Services/
│       ├── AttendanceService.php
│       ├── FaceVerificationService.php  ← [BARU]
│       └── FirebaseNotifier.php
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
├── resources/js/
│   ├── app.ts
│   ├── actions/          ← Wayfinder generated (controller actions)
│   ├── routes/           ← Wayfinder generated (named routes)
│   ├── components/
│   ├── layouts/
│   │   ├── AppLayout.svelte
│   │   ├── AuthLayout.svelte
│   │   └── settings/
│   ├── lib/
│   ├── pages/
│   │   ├── admin/
│   │   │   ├── Dashboard.svelte
│   │   │   ├── attendance/Index.svelte
│   │   │   ├── majors/
│   │   │   ├── schedules/
│   │   │   ├── students/
│   │   │   ├── teachers/
│   │   │   └── users/
│   │   ├── auth/
│   │   │   ├── Login.svelte
│   │   │   ├── Register.svelte
│   │   │   ├── ForgotPassword.svelte
│   │   │   ├── ResetPassword.svelte
│   │   │   ├── TwoFactorChallenge.svelte
│   │   │   ├── ConfirmPassword.svelte
│   │   │   └── VerifyEmail.svelte
│   │   ├── settings/
│   │   ├── Dashboard.svelte
│   │   └── Welcome.svelte
│   ├── types/
│   └── wayfinder/
├── routes/
│   ├── api.php
│   ├── console.php
│   ├── settings.php
│   └── web.php
├── tests/
├── .env / .env.example
├── bootstrap/
├── config/
├── public/
└── storage/
```

---

## Module Map (The Chapters)

### Backend — Controllers (Admin Web)

| File                                                  | Fungsi/Class Utama     | Peran                                                       |
| ----------------------------------------------------- | ---------------------- | ----------------------------------------------------------- |
| `app/Http/Controllers/Admin/DashboardController.php`  | `index()`              | Agregasi statistik presensi harian untuk halaman dashboard  |
| `app/Http/Controllers/Admin/AttendanceController.php` | `index()`              | Tampilkan daftar presensi dengan filter untuk admin         |
| `app/Http/Controllers/Admin/FaceController.php`       | `store()`, `destroy()` | **[BARU]** Upload/hapus foto wajah user via dashboard admin |
| `app/Http/Controllers/Admin/StudentController.php`    | CRUD resource          | Manajemen data siswa                                        |
| `app/Http/Controllers/Admin/TeacherController.php`    | CRUD resource          | Manajemen data guru                                         |
| `app/Http/Controllers/Admin/UserController.php`       | CRUD resource          | Manajemen akun pengguna                                     |
| `app/Http/Controllers/Admin/MajorController.php`      | CRUD resource          | Manajemen data jurusan                                      |
| `app/Http/Controllers/Admin/ScheduleController.php`   | CRUD resource          | Manajemen jadwal presensi                                   |

### Backend — Controllers (API Mobile)

| File                                                | Fungsi/Class Utama                                  | Peran                                                    |
| --------------------------------------------------- | --------------------------------------------------- | -------------------------------------------------------- |
| `app/Http/Controllers/Api/AuthController.php`       | `login()`, `logout()`                               | Autentikasi mobile via Sanctum token                     |
| `app/Http/Controllers/Api/AttendanceController.php` | `checkIn()`, `checkOut()`, `history()`, `summary()` | Endpoint presensi utama untuk klien mobile               |
| `app/Http/Controllers/Api/FaceController.php`       | `index()`, `store()`, `destroy()`                   | **[BARU]** Registrasi/hapus foto wajah oleh user sendiri |
| `app/Http/Controllers/Api/ScheduleController.php`   | `index()`                                           | Mengembalikan daftar jadwal aktif milik user             |

### Backend — Services

| File                                       | Fungsi/Class Utama                     | Peran                                                                                     |
| ------------------------------------------ | -------------------------------------- | ----------------------------------------------------------------------------------------- |
| `app/Services/AttendanceService.php`       | `checkIn()`, `checkOut()`, `summary()` | Logika bisnis utama: validasi waktu, geofence Haversine, face verify, transaksi DB, audit |
| `app/Services/FaceVerificationService.php` | `verify()`                             | **[BARU]** HTTP call ke Python microservice untuk verifikasi kecocokan wajah              |
| `app/Services/FirebaseNotifier.php`        | `sendScheduleReminder()`               | Kirim push notification ke device via FCM HTTP API                                        |

### Backend — Models

| File                              | Relasi Utama                                                                 | Peran                                          |
| --------------------------------- | ---------------------------------------------------------------------------- | ---------------------------------------------- |
| `app/Models/User.php`             | hasOne Student/Teacher, hasMany Schedule/Attendance/AttendanceAudit/UserFace | Akun pengguna (admin/student/teacher)          |
| `app/Models/Student.php`          | belongsTo User, Major                                                        | Profil siswa                                   |
| `app/Models/Teacher.php`          | belongsTo User                                                               | Profil guru                                    |
| `app/Models/Major.php`            | hasMany Student                                                              | Data jurusan                                   |
| `app/Models/Schedule.php`         | belongsTo User, hasOne ScheduleLocation, hasMany Attendance                  | Jadwal presensi                                |
| `app/Models/ScheduleLocation.php` | belongsTo Schedule                                                           | Koordinat + radius geofence                    |
| `app/Models/Attendance.php`       | belongsTo User/Schedule, hasMany AttendanceAudit                             | Rekaman presensi                               |
| `app/Models/AttendanceAudit.php`  | belongsTo User/Attendance                                                    | Log audit setiap aksi check-in/out             |
| `app/Models/UserFace.php`         | belongsTo User, scopePrimary()                                               | **[BARU]** Foto wajah referensi untuk biometri |

### Backend — Jobs & Commands

| File                                                                 | Fungsi     | Peran                                                            |
| -------------------------------------------------------------------- | ---------- | ---------------------------------------------------------------- |
| `app/Jobs/SendAttendanceReminderJob.php`                             | `handle()` | Job antrian: kirim reminder FCM untuk satu jadwal                |
| `app/Console/Commands/Attendance/SendAttendanceRemindersCommand.php` | `handle()` | Artisan command: temukan jadwal 15 menit ke depan → dispatch job |

### Backend — Middleware & Auth

| File                                            | Peran                                                  |
| ----------------------------------------------- | ------------------------------------------------------ |
| `app/Http/Middleware/EnsureAdmin.php`           | Guard route admin: tolak non-admin                     |
| `app/Http/Middleware/HandleInertiaRequests.php` | Share data global ke semua halaman Inertia             |
| `app/Actions/Fortify/CreateNewUser.php`         | Logic registrasi user baru via Fortify                 |
| `app/Actions/Fortify/ResetUserPassword.php`     | Logic reset password via Fortify                       |
| `app/Providers/FortifyServiceProvider.php`      | Konfigurasi fitur Fortify (login, register, 2FA, dll.) |

### Frontend — Pages

| File                                                                   | Peran                                                                    |
| ---------------------------------------------------------------------- | ------------------------------------------------------------------------ |
| `resources/js/pages/admin/Dashboard.svelte`                            | Halaman dashboard admin: stats + peta + tabel presensi terkini           |
| `resources/js/pages/admin/attendance/Index.svelte`                     | Halaman daftar lengkap presensi untuk admin                              |
| `resources/js/pages/admin/{students,teachers,users,majors,schedules}/` | Halaman CRUD masing-masing entitas                                       |
| `resources/js/pages/auth/*.svelte`                                     | Halaman autentikasi (login, register, 2FA, reset password, dll.)         |
| `resources/js/pages/settings/`                                         | Halaman pengaturan profil, keamanan, tampilan                            |
| `resources/js/app.ts`                                                  | Entrypoint SPA: inisialisasi Inertia, layout resolver, tema, flash toast |
| `resources/js/layouts/AppLayout.svelte`                                | Layout utama admin (sidebar/navbar)                                      |
| `resources/js/layouts/AuthLayout.svelte`                               | Layout halaman auth (tanpa sidebar)                                      |

---

## Data & Config

### Lokasi Config

| File                    | Keterangan                                                                                   |
| ----------------------- | -------------------------------------------------------------------------------------------- |
| `.env` / `.env.example` | Variabel lingkungan utama                                                                    |
| `config/`               | Konfigurasi Laravel standar + `config/services.php` (firebase.endpoint, firebase.server_key) |
| `bootstrap/app.php`     | Registrasi middleware dan routing                                                            |

### Skema Data Inti

```
users
  ├── id, name, email, username, code, password
  ├── user_type (admin|student|teacher), is_superadmin, status (active|inactive)
  ├── firebase_token
  └── two_factor_secret, two_factor_confirmed_at

students          — 1:1 → users
  └── user_id, name, class, semester, gender, major_id

teachers          — 1:1 → users
  └── user_id, ...

majors
  └── id, name, ...

schedules         — N:1 → users
  └── user_id, check_in_time, check_out_time, start_date, end_date, status

schedule_locations — 1:1 → schedules
  └── schedule_id, latitude, longitude, radius

attendances       — N:1 → users, N:1 → schedules
  └── user_id, schedule_id, status, check_in_time, check_out_time, latitude, longitude

attendance_audits — N:1 → users, N:1 → attendances
  └── user_id, attendance_id, action, status, message, payload (JSON)

user_faces        — N:1 → users                             [BARU]
  └── user_id, photo_path, is_primary (bool), uploaded_by (user|admin)
```

### Relasi Ringkas

```
User (1) ──── (1) Student ──── (N) Major
User (1) ──── (1) Teacher
User (1) ──── (N) Schedule ──── (1) ScheduleLocation
User (1) ──── (N) Attendance ──── (N) AttendanceAudit
User (1) ──── (N) UserFace                              [BARU]
Schedule (1) ── (N) Attendance
```

### Lokasi Migration & Seeder

- Migration: `database/migrations/`
- Seeder: `database/seeders/`
- Factory: `database/factories/`

### Folder Output/Runtime

- Log: `storage/logs/`
- Cache/Session: `storage/framework/`
- File upload (jika ada): `storage/app/`
- **Foto wajah:** `storage/app/faces/{user_id}/` (disk: local) **[BARU]**
- Asset build: `public/build/` (dihasilkan oleh Vite)

---

## External Integrations

| Layanan                                  | Tujuan                                        | Modul Pemanggil                                               |
| ---------------------------------------- | --------------------------------------------- | ------------------------------------------------------------- |
| **Firebase Cloud Messaging (FCM)**       | Push notification reminder presensi ke mobile | `app/Services/FirebaseNotifier.php` via `Http::post()`        |
| **Python Face Recognition Microservice** | Verifikasi kecocokan wajah saat check-in      | `app/Services/FaceVerificationService.php` via `Http::post()` |
| **PostgreSQL**                           | Database utama                                | Semua model Eloquent                                          |

---

## Risks / Blind Spots

| Area                                 | Catatan                                                                                                                                         |
| ------------------------------------ | ----------------------------------------------------------------------------------------------------------------------------------------------- |
| **Wayfinder generated files**        | `resources/js/actions/` dan `resources/js/routes/` di-generate otomatis; tidak dipetakan manual — ikuti output `php artisan wayfinder:generate` |
| **Queue driver**                     | Config queue driver di `.env` (DATABASE / REDIS / SQS) tidak dikonfirmasi; channel `notifications` diasumsikan sudah dikonfigurasi              |
| **Scheduler registration**           | `attendance:send-reminders` perlu terdaftar di `routes/console.php` dengan schedule periodik — belum diverifikasi isinya                        |
| **EnsureAdmin logic**                | Isi middleware `EnsureAdmin.php` tidak dibaca penuh; diasumsikan mengecek `user->isAdmin()`                                                     |
| **Admin\AttendanceController**       | Hanya `index()` yang terdaftar di route; isi lengkap controller tidak dibaca                                                                    |
| **Settings Controllers**             | `ProfileController` dan `SecurityController` tidak dibaca detail                                                                                |
| **Test coverage face feature**       | Test untuk `FaceController` (API & Admin) dan `FaceVerificationService` belum ditulis                                                           |
| **Python microservice tidak dibuat** | `FaceVerificationService` memanggil `FACE_RECOGNITION_URL` — microservice Python harus dibuat terpisah (kontrak: `POST /verify`, multipart)     |
| **Storage visibility foto wajah**    | Foto disimpan di disk `local` (tidak publik) — butuh signed URL atau endpoint proxy jika ingin ditampilkan di frontend                          |
| **FCM server key**                   | Disimpan di `config/services.firebase.server_key`; pastikan tidak ter-commit ke repo                                                            |
| **Database tidak ter-migrate**       | Schema tool mengembalikan tabel kosong — DB mungkin belum dimigrasi di environment ini                                                          |
