# Attendance Admin Backend

Sistem manajemen presensi berbasis web untuk institusi pendidikan.  
Admin mengelola data via dashboard SPA; siswa/guru melakukan check-in/check-out via API mobile dengan verifikasi geofence dan pengenalan wajah.

## Tech Stack

| Layer            | Teknologi                                |
| ---------------- | ---------------------------------------- |
| Backend          | PHP 8.4, Laravel 13                      |
| Frontend         | Inertia.js v3, Svelte 5, Tailwind CSS v4 |
| Database         | PostgreSQL 17                            |
| Auth Web         | Laravel Fortify (session + 2FA)          |
| Auth API         | Laravel Sanctum (token)                  |
| Queue            | Laravel Queue (driver: database)         |
| Push Notif       | Firebase Cloud Messaging (opsional)      |
| Face Recognition | Python microservice (opsional)           |

---

## Prasyarat

- PHP >= 8.4 dengan ekstensi: `pdo_pgsql`, `mbstring`, `xml`, `curl`, `zip`
- Composer >= 2
- Node.js >= 20 + npm
- PostgreSQL >= 14 **atau** Docker

---

## Instalasi Cepat (Satu Perintah)

```bash
composer run setup
```

Perintah ini otomatis menjalankan:

1. `composer install`
2. Salin `.env.example` → `.env`
3. `php artisan key:generate`
4. `php artisan migrate`
5. `npm install`
6. `npm run build`

Lanjut ke [Konfigurasi](#konfigurasi) untuk mengisi variabel penting.

---

## Instalasi Manual (Step-by-Step)

### 1. Clone & Install Dependensi

```bash
git clone <repo-url> && cd admin_backend
composer install
npm install
```

### 2. Konfigurasi Environment

```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env` — sesuaikan bagian berikut:

```env
APP_URL=http://localhost:8000

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=attendance
DB_USERNAME=attendance
DB_PASSWORD=attendance
```

### 3. Jalankan Database

**Opsi A — Docker (direkomendasikan):**

```bash
docker compose up -d
```

PostgreSQL akan berjalan di `localhost:5432` dengan kredensial sesuai `.env.example`.

**Opsi B — PostgreSQL lokal:**

```sql
CREATE DATABASE attendance;
CREATE USER attendance WITH PASSWORD 'attendance';
GRANT ALL PRIVILEGES ON DATABASE attendance TO attendance;
```

### 4. Migrasi Database

```bash
php artisan migrate
```

### 5. Build Frontend

```bash
npm run build
```

---

## Menjalankan Aplikasi

### Mode Development (semua proses sekaligus)

```bash
composer run dev
```

Menjalankan secara bersamaan:

- `php artisan serve` → http://localhost:8000
- `npm run dev` → Vite HMR
- `php artisan queue:listen` → proses antrian (notifikasi FCM, dll.)
- `php artisan pail` → live log

### Mode Production

```bash
npm run build
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan serve
```

Jalankan queue worker terpisah:

```bash
php artisan queue:work --queue=notifications,default --tries=3
```

Jalankan scheduler (tambahkan ke crontab):

```bash
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```

Scheduler menjalankan `attendance:send-reminders` setiap menit untuk mengirim notifikasi FCM 15 menit sebelum jadwal.

---

## Konfigurasi

### Wajib

| Variabel                                               | Keterangan                                           |
| ------------------------------------------------------ | ---------------------------------------------------- |
| `APP_KEY`                                              | Di-generate otomatis oleh `php artisan key:generate` |
| `APP_URL`                                              | URL aplikasi, contoh: `http://localhost:8000`        |
| `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Kredensial PostgreSQL                                |

### Opsional — Firebase Push Notification

```env
FIREBASE_FCM_ENDPOINT=https://fcm.googleapis.com/fcm/send
FIREBASE_SERVER_KEY=your-firebase-server-key
```

Jika tidak diisi, pengiriman reminder dilewati (hanya dicatat di log).

### Opsional — Face Recognition Microservice

```env
FACE_RECOGNITION_URL=http://localhost:5000
FACE_MATCH_THRESHOLD=0.80
```

Jika `FACE_RECOGNITION_URL` tidak diisi, verifikasi wajah saat check-in dilewati secara otomatis.  
Lihat [Face Recognition Microservice](#face-recognition-microservice) untuk cara menjalankannya.

---

## API Reference

### Authentication

| Method | Endpoint           | Deskripsi                   |
| ------ | ------------------ | --------------------------- |
| `POST` | `/api/auth/login`  | Login, terima Sanctum token |
| `POST` | `/api/auth/logout` | Logout, hapus token aktif   |

**Login Request:**

```json
{
    "login": "username_atau_kode_siswa",
    "password": "password",
    "device_name": "android"
}
```

**Login Response:**

```json
{
    "token": "1|abc...",
    "token_type": "Bearer",
    "user": { "id": 1, "name": "...", "username": "..." }
}
```

Semua endpoint berikut memerlukan header:

```
Authorization: Bearer {token}
```

### Presensi

| Method | Endpoint                    | Deskripsi                           |
| ------ | --------------------------- | ----------------------------------- |
| `GET`  | `/api/schedules`            | Daftar jadwal aktif milik user      |
| `POST` | `/api/attendance/check-in`  | Check-in (geofence + face optional) |
| `POST` | `/api/attendance/check-out` | Check-out                           |
| `GET`  | `/api/attendance/history`   | Riwayat presensi                    |
| `GET`  | `/api/attendance/summary`   | Ringkasan statistik presensi        |

**Check-in Request** (`multipart/form-data`):

```
schedule_id  : integer  (required)
latitude     : float    (required)
longitude    : float    (required)
face_photo   : file     (optional, jpg/jpeg/png, maks 5MB)
```

**Query params `history`:** `start_date`, `end_date`, `status`, `per_page`, `user_id` (admin only)

**Query params `summary`:** `start_date`, `end_date`, `class`, `major_id`, `user_id` (admin only)

### Foto Wajah (Biometri)

| Method   | Endpoint          | Deskripsi                              |
| -------- | ----------------- | -------------------------------------- |
| `GET`    | `/api/faces`      | Daftar foto wajah terdaftar milik user |
| `POST`   | `/api/faces`      | Upload foto wajah baru (`photo`: file) |
| `DELETE` | `/api/faces/{id}` | Hapus foto wajah                       |

### Admin Web (Foto Wajah per User)

| Method   | Endpoint                           | Deskripsi                            |
| -------- | ---------------------------------- | ------------------------------------ |
| `POST`   | `/admin/users/{user}/faces`        | Upload foto wajah user via dashboard |
| `DELETE` | `/admin/users/{user}/faces/{face}` | Hapus foto wajah user via dashboard  |

---

## Face Recognition Microservice

Fitur verifikasi wajah saat check-in memerlukan Python microservice terpisah.

**Kontrak endpoint yang diharapkan:**

```
POST /verify  (multipart/form-data)
  - reference_photo : file  (foto referensi dari storage)
  - check_in_photo  : file  (foto saat check-in)

Response 200:
  { "match": true, "confidence": 0.92 }
```

Isi `.env`:

```env
FACE_RECOGNITION_URL=http://localhost:5000
FACE_MATCH_THRESHOLD=0.80
```

Jika microservice tidak berjalan atau `FACE_RECOGNITION_URL` kosong, check-in tetap bisa dilakukan tanpa verifikasi wajah.

---

## Menjalankan Tests

```bash
# Jalankan semua test
composer run test

# Jalankan test spesifik
php artisan test tests/Feature/Api/AttendanceApiTest.php

# Filter berdasarkan nama
php artisan test --filter="check in"
```

---

## Perintah Artisan Berguna

```bash
# Kirim reminder presensi manual (biasanya dijalankan via scheduler)
php artisan attendance:send-reminders

# Lihat semua route
php artisan route:list --except-vendor

# Lihat route API saja
php artisan route:list --path=api

# Bersihkan cache
php artisan optimize:clear
```

---

## Struktur Direktori Penting

```
app/
├── Http/Controllers/
│   ├── Admin/        # Controller dashboard web admin
│   ├── Api/          # Controller REST API mobile
│   └── Settings/     # Controller pengaturan profil
├── Models/           # Eloquent models
├── Services/
│   ├── AttendanceService.php       # Logika bisnis presensi
│   ├── FaceVerificationService.php # Integrasi face recognition
│   └── FirebaseNotifier.php        # Push notification FCM
└── Jobs/
    └── SendAttendanceReminderJob.php

database/migrations/  # Semua migration database
resources/js/pages/   # Halaman Svelte (Inertia)
routes/
├── api.php           # Route REST API
└── web.php           # Route web admin
```

---

## Troubleshooting

**`php artisan migrate` gagal — connection refused**

> Pastikan PostgreSQL berjalan. Jika pakai Docker: `docker compose up -d` lalu tunggu healthy.

**Halaman tidak terupdate setelah edit Svelte**

> Jalankan `npm run dev` atau `npm run build`.

**Queue tidak memproses job**

> Pastikan `php artisan queue:listen` berjalan dan `QUEUE_CONNECTION=database` di `.env`.

**Face verification selalu dilewati**

> Pastikan `FACE_RECOGNITION_URL` terisi di `.env` dan microservice Python berjalan.

**Vite manifest error saat akses halaman**

> Jalankan `npm run build` atau pastikan `npm run dev` sedang berjalan.
