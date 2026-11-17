<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\Guru;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class AuthApiController extends Controller
{
    /**
     * POST /api/auth/register
     * Registrasi akun siswa baru.
     *
     * Body: { name, email, password, password_confirmation, kelas?, no_hp? }
     * Response: { success, message, data: { user, token } }
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'kelas' => 'nullable|string|max:20',
            'no_hp' => 'nullable|string|max:15',
        ], [
            'email.unique' => 'Email sudah terdaftar.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'], // auto-hashed via cast
            'kelas' => $validated['kelas'] ?? null,
            'no_hp' => $validated['no_hp'] ?? null,
            'active' => true,
        ]);

        $token = $user->createApiToken('android-register');

        return response()->json([
            'success' => true,
            'message' => 'Registrasi berhasil. Selamat datang, '.$user->name.'!',
            'data' => [
                'token' => $token,
                'type' => 'Bearer',
                'user' => $this->formatUser($user),
            ],
        ], 201);
    }

    /**
     * POST /api/auth/login
     * Login untuk siswa (users) atau guru (gurus).
     *
     * Body: { email, password, role?: "siswa"|"guru" }
     * Response: { success, message, data: { token, type, user|guru, role } }
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $email = $request->input('email');
        $pass = $request->input('password');

        // Cari user tanpa filter role dulu
        $user = User::where('email', $email)->first();

        if ($user && Hash::check($pass, $user->password)) {
            if (!$user->active) {
                return response()->json(['success' => false, 'message' => 'Akun tidak aktif.'], 403);
            }

            $token = $user->createApiToken('android-login');

            return response()->json([
                'success' => true,
                'message' => 'Login berhasil.',
                'data' => [
                    'token' => $token,
                    'type' => 'Bearer',
                    'user' => $this->formatUser($user),
                ],
                // Kompatibilitas dengan kode lama Flutter
                'token' => $token, 
                'user' => $this->formatUser($user),
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Email atau kata sandi salah.',
        ], 401);
    }

    /**
     * POST /api/auth/logout
     * Logout — hapus token yang dipakai sekarang.
     * Header: Authorization: Bearer {token}
     */
    public function logout(Request $request)
    {
        $plain = $request->bearerToken();
        $hashed = hash('sha256', $plain ?? '');
        ApiToken::where('token', $hashed)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil.',
        ]);
    }

    /**
     * GET /api/auth/me
     * Ambil profil user/guru yang sedang login.
     * Header: Authorization: Bearer {token}
     */
    public function me(Request $request)
    {
        $tokenable = $request->user(); // diset oleh middleware ApiTokenAuth

        if ($tokenable instanceof User) {
            return response()->json([
                'success' => true,
                'role' => 'siswa',
                'data' => $this->formatUser($tokenable),
            ]);
        }

        if ($tokenable instanceof Guru) {
            return response()->json([
                'success' => true,
                'role' => 'guru',
                'data' => $this->formatGuru($tokenable),
            ]);
        }

        return response()->json(['success' => false, 'message' => 'User tidak ditemukan.'], 404);
    }

    /**
     * PUT /api/auth/profile
     * Update profil siswa (nama, kelas, no_hp, email).
     */
    public function updateProfile(Request $request)
    {
        $user = $request->user();

        if (! ($user instanceof User)) {
            return response()->json(['message' => 'Hanya siswa yang bisa update profil via endpoint ini.'], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'kelas' => 'nullable|string|max:50',
            'no_hp' => ['nullable', 'string', 'regex:/^(\+?[0-9]{8,15})$/'],
            'email' => 'required|email|unique:users,email,' . $user->id,
        ]);

        $user->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui.',
            'data' => $this->formatUser($user->fresh()),
        ]);
    }

    /**
     * POST /api/auth/profile/photo
     * Upload foto profil siswa.
     */
    public function uploadPhoto(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'foto' => 'required|image|mimes:jpeg,png,webp|max:2048',
        ]);

        if ($user->foto_profil) {
            Storage::disk('public')->delete($user->foto_profil);
        }

        $path = $request->file('foto')->store('profil', 'public');
        $user->update(['foto_profil' => $path]);

        return response()->json([
            'success' => true,
            'message' => 'Foto profil berhasil diubah.',
            'data' => ['foto_profil' => Storage::disk('public')->url($path)],
        ]);
    }

    /**
     * PUT /api/auth/password
     * Ganti password siswa.
     */
    public function changePassword(Request $request)
    {
        $user = $request->user();

        if (! ($user instanceof User)) {
            return response()->json(['message' => 'Endpoint ini hanya untuk siswa.'], 403);
        }

        $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ], [
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        if (! Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Password lama salah.',
            ], 422);
        }

        $user->update(['password' => $request->password]);

        return response()->json([
            'success' => true,
            'message' => 'Password berhasil diubah.',
        ]);
    }

    /**
     * POST /api/auth/forgot-password
     * Kirim kode OTP ke email siswa.
     */
    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => 'required|email|exists:users,email']);

        $otp = rand(100000, 999999);
        
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $request->email],
            [
                'token' => Hash::make((string)$otp), 
                'created_at' => now()
            ]
        );

        // Simulasi pengiriman email via log
        \Log::info("OTP Reset Password untuk {$request->email}: {$otp}");

        return response()->json([
            'success' => true,
            'message' => 'Kode verifikasi telah dikirim ke email Anda.'
        ]);
    }

    /**
     * POST /api/auth/verify-otp
     * Verifikasi kode OTP.
     */
    public function verifyOtp(Request $request)
    {
        $request->validate(['email' => 'required|email', 'otp' => 'required|string']);

        $record = DB::table('password_reset_tokens')->where('email', $request->email)->first();

        if (!$record || !Hash::check($request->otp, $record->token)) {
            return response()->json(['success' => false, 'message' => 'Kode verifikasi salah atau kadaluarsa.'], 422);
        }

        return response()->json(['success' => true, 'message' => 'Kode verifikasi valid.']);
    }

    /**
     * POST /api/auth/reset-password
     * Reset password menggunakan email dan password baru.
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
            'password' => 'required|string|min:8|confirmed'
        ]);

        User::where('email', $request->email)->update(['password' => $request->password]);
        
        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        return response()->json(['success' => true, 'message' => 'Password berhasil diperbarui.']);
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'kelas' => $user->kelas,
            'no_hp' => $user->no_hp,
            'foto_profil' => $user->foto_profil
                ? Storage::disk('public')->url($user->foto_profil)
                : null,
            'active' => $user->active,
            'last_login' => $user->last_login?->toIso8601String(),
            'created_at' => $user->created_at?->toIso8601String(),
        ];
    }

    private function formatGuru(Guru $guru): array
    {
        return [
            'id' => $guru->id,
            'name' => $guru->name,
            'email' => $guru->email,
            'role' => $guru->role,
            'sekolah' => $guru->sekolah,
            'active' => $guru->active,
            'last_login' => $guru->last_login?->toIso8601String(),
        ];
    }
}
