<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class PengaturanController extends Controller
{
    /**
     * POST /pengaturan/profil
     * Update profil guru: nama, sekolah, mata_pelajaran, no_hp,
     * tahun_ajaran, semester, foto_profil.
     */
    public function updateProfil(Request $request)
    {
        /** @var Guru $guru */
        $guru = Auth::guard('guru')->user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'sekolah' => 'nullable|string|max:255',
            'mata_pelajaran' => 'nullable|string|max:100',
            'no_hp' => 'nullable|string|max:15|regex:/^[0-9]+$/',
            'tahun_ajaran' => 'required|string|max:20',
            'semester' => 'required|in:Ganjil,Genap',
            'foto' => 'nullable|image|mimes:jpeg,jpg,png,gif,webp|max:2048',
        ], [
            'no_hp.regex' => 'No. HP hanya boleh berisi angka.',
        ]);

        // Upload foto profil
        if ($request->hasFile('foto')) {
            $existingFoto = $guru->getAttribute('foto_profil');
            if (\is_string($existingFoto) && $existingFoto !== '') {
                Storage::disk('public')->delete($existingFoto);
            }
            $validated['foto_profil'] = $request->file('foto')->store('profil/guru', 'public');
        }
        unset($validated['foto']);

        $guru->update($validated);

        /** @var FilesystemAdapter $publicDisk */
        $publicDisk = Storage::disk('public');
        $fotoPath = $validated['foto_profil'] ?? $guru->getAttribute('foto_profil');

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui.',
            'foto_url' => \is_string($fotoPath) && $fotoPath !== ''
                ? $publicDisk->url($fotoPath)
                : null,
            'name' => $validated['name'],
            'tahun_ajaran' => $validated['tahun_ajaran'],
            'semester' => $validated['semester'],
        ]);
    }

    /**
     * POST /pengaturan/password
     * Ganti password guru.
     */
    public function updatePassword(Request $request)
    {
        /** @var Guru $guru */
        $guru = Auth::guard('guru')->user();

        $validated = $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ], [
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.min' => 'Password baru minimal 8 karakter.',
        ]);

        if (! Hash::check($validated['current_password'], $guru->getAuthPassword())) {
            return response()->json([
                'success' => false,
                'message' => 'Password saat ini salah.',
            ], 422);
        }

        $guru->update(['password' => $validated['password']]);

        return response()->json([
            'success' => true,
            'message' => 'Password berhasil diperbarui.',
        ]);
    }
}
