<?php

// Tujuan     : Verifikasi kecocokan wajah antara foto check-in dan foto referensi user
//              dengan memanggil Python microservice via HTTP.
// Caller     : AttendanceService::checkIn()
// Dependensi : config services.face_recognition.url, model UserFace, Laravel HTTP client
// Main Functions: verify(User, UploadedFile): void
// Side Effects: HTTP POST ke Python microservice (eksternal)
//
// === Kontrak Python Microservice ===
// Endpoint : POST {FACE_RECOGNITION_URL}/verify
// Request  : multipart/form-data
//            - reference_photo: file (foto referensi dari storage)
//            - check_in_photo : file (foto dari request check-in)
// Response 200:
//   { "match": true|false, "confidence": 0.00-1.00 }
// Response 4xx/5xx:
//   { "error": "pesan error" }
// Threshold: FACE_MATCH_THRESHOLD (.env, default 0.80)

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class FaceVerificationService
{
    public function __construct(
        private readonly float $threshold = 0.80,
        private readonly ?string $serviceUrl = null,
    ) {}

    /**
     * Verifikasi wajah user saat check-in terhadap foto referensi primary-nya.
     * Jika user belum punya foto referensi, verifikasi dilewati (skip).
     *
     * @throws ValidationException Jika wajah tidak cocok atau service error.
     */
    public function verify(User $user, UploadedFile $checkInPhoto): void
    {
        $referencePhoto = $user->faces()->primary()->latest('id')->first();

        // Skip jika belum ada foto referensi (masa transisi)
        if (! $referencePhoto) {
            Log::info('Face verification skipped: no reference photo.', ['user_id' => $user->id]);

            return;
        }

        $url = $this->serviceUrl ?? config('services.face_recognition.url');

        if (! $url) {
            Log::warning('Face verification skipped: FACE_RECOGNITION_URL not configured.', ['user_id' => $user->id]);

            return;
        }

        $referencePhotoPath = Storage::path($referencePhoto->photo_path);

        $response = Http::timeout(15)
            ->connectTimeout(5)
            ->attach('reference_photo', file_get_contents($referencePhotoPath), 'reference.jpg')
            ->attach('check_in_photo', $checkInPhoto->get(), $checkInPhoto->getClientOriginalName())
            ->post("{$url}/verify");

        if ($response->failed()) {
            Log::error('Face verification service error.', [
                'user_id' => $user->id,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw ValidationException::withMessages([
                'face_photo' => ['Face verification service is unavailable. Please try again.'],
            ]);
        }

        $result = $response->json();
        $confidence = (float) ($result['confidence'] ?? 0.0);
        $threshold = (float) config('services.face_recognition.threshold', $this->threshold);

        if (! ($result['match'] ?? false) || $confidence <= $threshold) {
            throw ValidationException::withMessages([
                'face_photo' => ['Face does not match. Please try again.'],
            ]);
        }
    }
}
