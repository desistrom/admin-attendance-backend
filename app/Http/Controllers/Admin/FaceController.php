<?php

// Tujuan     : Endpoint web admin untuk upload dan hapus foto wajah referensi user
// Caller     : Web admin (auth + verified + EnsureAdmin), route admin.users.faces.*
// Dependensi : StoreFaceRequest (Admin), model UserFace, model User, Storage
// Main Functions: store(User), destroy(User, UserFace)
// Side Effects: File I/O — simpan/hapus foto ke storage/app/faces/

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreFaceRequest;
use App\Models\User;
use App\Models\UserFace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class FaceController extends Controller
{
    /**
     * Upload foto wajah untuk user tertentu via dashboard admin.
     * Foto pertama otomatis menjadi primary; berikutnya menjadi non-primary.
     */
    public function store(StoreFaceRequest $request, User $user): RedirectResponse
    {
        $photo = $request->file('photo');
        $path = $photo->store("faces/{$user->id}", 'local');
        $hasPrimary = $user->faces()->primary()->exists();

        DB::transaction(function () use ($user, $path, $hasPrimary): void {
            UserFace::query()->create([
                'user_id' => $user->id,
                'photo_path' => $path,
                'is_primary' => ! $hasPrimary,
                'uploaded_by' => 'admin',
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Face photo uploaded successfully.']);

        return back();
    }

    /** Hapus foto wajah. Jika primary dihapus, foto terlama berikutnya menjadi primary. */
    public function destroy(User $user, UserFace $userFace): RedirectResponse
    {
        abort_unless($userFace->user_id === $user->id, 404);

        DB::transaction(function () use ($userFace, $user): void {
            $wasPrimary = $userFace->is_primary;
            $path = $userFace->photo_path;

            $userFace->delete();
            Storage::disk('local')->delete($path);

            if ($wasPrimary) {
                $user->faces()->oldest('id')->first()?->update(['is_primary' => true]);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Face photo deleted successfully.']);

        return back();
    }
}
