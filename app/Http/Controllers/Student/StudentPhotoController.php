<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Users\StudentAvatarService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StudentPhotoController extends Controller
{
    public function store(Request $request, StudentAvatarService $avatarService): RedirectResponse
    {
        /** @var User|null $student */
        $student = $request->user();
        abort_if($student === null, 403);

        $validated = $request->validate([
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'frame_style' => ['required', 'in:framed,cutout'],
            'zoom' => ['required', 'integer', 'min:100', 'max:160'],
            'pos_y' => ['required', 'integer', 'min:0', 'max:100'],
            'auto_remove_bg' => ['nullable', 'boolean'],
        ], [
            'photo.image' => 'File harus berupa gambar yang valid.',
            'photo.mimes' => 'Format foto harus JPG, PNG, atau WebP.',
            'photo.max' => 'Ukuran foto maksimal 4 MB.',
        ]);

        $frameStyle = (string) $validated['frame_style'];
        $zoom = (int) $validated['zoom'];
        $posY = (int) $validated['pos_y'];
        $removeBg = $request->boolean('auto_remove_bg', false);

        if ($request->hasFile('photo')) {
            $saved = $avatarService->storeUpload(
                $student,
                $request->file('photo'),
                $frameStyle,
                $zoom,
                $posY,
                $removeBg
            );

            if ($saved['bg_removed']) {
                return redirect()
                    ->route('student.dashboard')
                    ->with('photo_flash', 'Foto profil tersimpan dengan background dihapus otomatis (gaya Timbul PES) dan langsung tampil pada kartu 3D Orang Tua.');
            }

            if (! empty($saved['bg_warning'])) {
                return redirect()
                    ->route('student.dashboard')
                    ->with('photo_flash', 'Foto profil asli tersimpan, tetapi hapus background otomatis dilewati.')
                    ->with('photo_warning', $saved['bg_warning']);
            }

            return redirect()
                ->route('student.dashboard')
                ->with('photo_flash', 'Foto profil tersimpan dan langsung tampil pada kartu profil serta kartu 3D Orang Tua.');
        }

        if ($avatarService->forUser($student)['has_photo']) {
            $avatarService->updateFraming($student, $frameStyle, $zoom, $posY);

            return redirect()
                ->route('student.dashboard')
                ->with('photo_flash', 'Pengaturan bingkai foto profil berhasil diperbarui.');
        }

        return redirect()
            ->route('student.dashboard')
            ->withErrors(['photo' => 'Pilih file foto JPG, PNG, atau WebP terlebih dahulu.']);
    }

    public function destroy(Request $request, StudentAvatarService $avatarService): RedirectResponse
    {
        /** @var User|null $student */
        $student = $request->user();
        abort_if($student === null, 403);

        $avatarService->deletePhoto($student);

        return redirect()
            ->route('student.dashboard')
            ->with('photo_flash', 'Foto profil dihapus. Kartu kembali menampilkan siluet studio bawaan.');
    }
}
