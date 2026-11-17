<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class StudentAuthController extends Controller
{
    /**
     * POST /api/student/auth/register
     * Registrasi akun siswa ke tabel students.
     *
     * Body: { name, email, password, password_confirmation, kelas? }
     * Response: { success, message, data: { user, token } }
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:students,email',
            'password' => 'required|string|min:8|confirmed',
            'kelas'    => 'nullable|string|max:50',
        ], [
            'email.unique'       => 'Email sudah terdaftar.',
            'password.min'       => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $student = Student::create([
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'password' => $validated['password'], // auto-hashed via mutator
            'kelas'    => $validated['kelas'] ?? null,
            'active'   => true,
        ]);

        // Jangan buat token saat register — user harus login manual
        return response()->json([
            'success' => true,
            'message' => 'Registrasi berhasil. Silahkan login untuk melanjutkan.',
            'data' => [
                'user' => $this->formatStudent($student),
            ],
        ], 201);
    }

    /**
     * POST /api/student/auth/login
     * Login siswa dari tabel students.
     *
     * Body: { email, password }
     * Response: { success, message, data: { token, type, user } }
     */
    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $student = Student::where('email', $request->email)->first();

        if (! $student || ! Hash::check($request->password, $student->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Email atau kata sandi salah.',
            ], 401);
        }

        if (! $student->active) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda tidak aktif. Hubungi administrator.',
            ], 403);
        }

        $token = $student->createApiToken('student-login');

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil. Selamat datang, ' . $student->name . '!',
            'data' => [
                'token' => $token,
                'type'  => 'Bearer',
                'user'  => $this->formatStudent($student),
            ],
            // Backward compat dengan Flutter yang baca top-level
            'token' => $token,
            'user'  => $this->formatStudent($student),
        ]);
    }

    /**
     * GET /api/student/auth/me
     * Ambil profil siswa yang sedang login.
     * Header: Authorization: Bearer {token}
     */
    public function me(Request $request)
    {
        $student = $request->user();

        if (! ($student instanceof Student)) {
            return response()->json([
                'success' => false,
                'message' => 'Akun tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'role'    => 'siswa',
            'data'    => $this->formatStudent($student),
        ]);
    }

    /**
     * POST /api/student/auth/logout
     * Hapus token yang sedang dipakai.
     */
    public function logout(Request $request)
    {
        $plain   = $request->bearerToken();
        $hashed  = hash('sha256', $plain ?? '');
        ApiToken::where('token', $hashed)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil.',
        ]);
    }

    /**
     * PUT /api/student/auth/profile
     * Update profil siswa yang login.
     */
    public function updateProfile(Request $request)
    {
        $student = $request->user();

        if (! ($student instanceof Student)) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $validated = $request->validate([
            'name'  => 'sometimes|string|max:255',
            'kelas' => 'sometimes|nullable|string|max:50',
            'no_hp' => 'sometimes|nullable|string|max:20',
        ]);

        $student->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui.',
            'data'    => $this->formatStudent($student->fresh()),
        ]);
    }

    /**
     * POST /api/student/auth/profile/photo
     * Upload / ganti foto profil siswa.
     */
    public function uploadPhoto(Request $request)
    {
        $student = $request->user();

        if (! ($student instanceof Student)) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $request->validate([
            'foto' => 'required|image|max:2048', // maks 2 MB
        ]);

        if ($request->hasFile('foto')) {
            // Hapus foto lama jika ada
            if ($student->foto_profil && Storage::disk('public')->exists($student->foto_profil)) {
                Storage::disk('public')->delete($student->foto_profil);
            }

            $path = $request->file('foto')->store('profil/students', 'public');
            $student->update(['foto_profil' => $path]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Foto profil berhasil diperbarui.',
            'data'    => $this->formatStudent($student->fresh()),
        ]);
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function formatStudent(Student $student): array
    {
        return [
            'id'          => $student->id,
            'name'        => $student->name,
            'email'       => $student->email,
            'kelas'       => $student->kelas,
            'no_hp'       => $student->no_hp,
            'foto_profil' => $student->foto_profil
                ? Storage::disk('public')->url($student->foto_profil)
                : null,
            'active'      => $student->active,
            'last_login'  => $student->last_login?->toIso8601String(),
            'created_at'  => $student->created_at?->toIso8601String(),
        ];
    }
}

