<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $updates = [];
        $updatedPhoto = false;
        $removedPhoto = false;
        $updatedPassword = false;

        if ($request->boolean('hapus_foto_profil') && ! $request->hasFile('foto_profil')) {
            if ($user->foto_profil_path) {
                Storage::disk('public')->delete($user->foto_profil_path);
                $updates['foto_profil_path'] = null;
                $removedPhoto = true;
            }
        }

        if ($request->hasFile('foto_profil')) {
            if ($user->foto_profil_path) {
                Storage::disk('public')->delete($user->foto_profil_path);
            }

            $updates['foto_profil_path'] = $request->file('foto_profil')->store('foto-profil', 'public');
            $updatedPhoto = true;
        }

        if ($request->filled('password')) {
            $updates['password'] = $request->validated('password');
            $updatedPassword = true;
        }

        if ($updates !== []) {
            $user->update($updates);
        }

        $message = match (true) {
            $updatedPhoto && $updatedPassword => 'Foto profil dan password berhasil diperbarui.',
            $updatedPhoto => 'Foto profil berhasil diperbarui.',
            $removedPhoto && $updatedPassword => 'Foto profil dihapus dan password berhasil diperbarui.',
            $removedPhoto => 'Foto profil berhasil dihapus.',
            $updatedPassword => 'Password berhasil diperbarui.',
            default => 'Tidak ada perubahan yang disimpan.',
        };

        return redirect()->route('profile.edit')->with('success', $message);
    }
}
