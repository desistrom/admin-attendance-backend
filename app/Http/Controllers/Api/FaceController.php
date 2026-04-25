<?php

// Tujuan     : Endpoint API mobile untuk mendaftarkan, melihat, dan menghapus foto wajah user sendiri
// Caller     : Mobile app (auth:sanctum)
// Dependensi : StoreFaceRequest, model UserFace, Storage
// Main Functions: index(), store(), photo(), destroy()
// Side Effects: File I/O — simpan/hapus foto ke storage/app/faces/

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreFaceRequest;
use App\Models\UserFace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class FaceController extends Controller
{
    /** Daftar foto wajah milik user yang sedang login. */
    public function index(Request $request): JsonResponse
    {
        $faces = $request->user()
            ->faces()
            ->latest('id')
            ->get(['id', 'is_primary', 'uploaded_by', 'created_at'])
            ->map(fn (UserFace $face): array => [
                'id' => $face->id,
                'is_primary' => $face->is_primary,
                'uploaded_by' => $face->uploaded_by,
                'created_at' => $face->created_at,
                'photo_url' => route('api.faces.photo', $face),
            ]);

        return response()->json(['data' => $faces]);
    }

    /**
     * Upload foto wajah baru (selfie). Foto pertama otomatis menjadi primary.
     * Jika sudah ada primary, foto baru menjadi non-primary sampai dipilih eksplisit.
     */
    public function store(StoreFaceRequest $request): JsonResponse
    {
        $user = $request->user();
        $photo = $request->file('photo');

        $path = $photo->store("faces/{$user->id}", 'local');
        $hasPrimary = $user->faces()->primary()->exists();

        $face = DB::transaction(function () use ($user, $path, $hasPrimary): UserFace {
            return UserFace::query()->create([
                'user_id' => $user->id,
                'photo_path' => $path,
                'is_primary' => ! $hasPrimary,
                'uploaded_by' => 'user',
            ]);
        });

        return response()->json([
            'message' => 'Face photo registered successfully.',
            'data' => [
                'id' => $face->id,
                'is_primary' => $face->is_primary,
                'photo_url' => route('api.faces.photo', $face),
            ],
        ], 201);
    }

    /**
     * Stream foto wajah sebagai response binary (proxy dengan auth).
     * Hanya pemilik foto yang boleh mengaksesnya.
     */
    public function photo(Request $request, UserFace $userFace): Response
    {
        if ($userFace->user_id !== $request->user()->id) {
            abort(403, 'Forbidden.');
        }

        if (! Storage::disk('local')->exists($userFace->photo_path)) {
            abort(404, 'Photo not found.');
        }

        $file = Storage::disk('local')->get($userFace->photo_path);
        $fullPath = Storage::disk('local')->path($userFace->photo_path);
        $mime = mime_content_type($fullPath) ?: 'image/jpeg';

        return response($file, 200)
            ->header('Content-Type', $mime)
            ->header('Cache-Control', 'private, max-age=3600');
    }

    /** Hapus foto wajah milik user. Jika primary dihapus, foto terlama berikutnya jadi primary. */
    public function destroy(Request $request, UserFace $userFace): JsonResponse
    {
        if ($userFace->user_id !== $request->user()->id) {
            abort(403, 'Forbidden.');
        }

        DB::transaction(function () use ($userFace, $request): void {
            $wasPrimary = $userFace->is_primary;
            $path = $userFace->photo_path;

            $userFace->delete();
            Storage::disk('local')->delete($path);

            if ($wasPrimary) {
                $request->user()
                    ->faces()
                    ->oldest('id')
                    ->first()
                    ?->update(['is_primary' => true]);
            }
        });

        return response()->json(['message' => 'Face photo deleted successfully.']);
    }
}
