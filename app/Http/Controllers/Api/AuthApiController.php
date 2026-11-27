<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\Guru;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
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
     * Login akun siswa pada tabel users.
     *
     * Body: { email, password }
     * Response: { success, message, data: { token, type, user } }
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
     * POST /api/guru/auth/login
     * Login guru yang akunnya dibuat oleh Super Admin.
     */
    public function guruLogin(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $guru = Guru::where('email', $validated['email'])
            ->where('role', 'teacher')
            ->first();

        if (! $guru || ! Hash::check($validated['password'], $guru->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Email atau kata sandi salah.',
            ], 401);
        }

        if (! $guru->active) {
            return response()->json([
                'success' => false,
                'message' => 'Akun guru tidak aktif.',
            ], 403);
        }

        $token = $guru->createApiToken('guru-login');

        return response()->json([
            'success' => true,
            'message' => 'Login guru berhasil.',
            'data' => [
                'token' => $token,
                'type' => 'Bearer',
                'role' => 'guru',
                'user' => $this->formatGuru($guru->fresh()),
            ],
        ]);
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

        if ($tokenable instanceof Student) {
            return response()->json([
                'success' => true,
                'role' => 'siswa',
                'data' => $this->formatStudent($tokenable),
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
     * Kirim kode OTP random ke email user/siswa.
     */
    public function forgotPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $email = trim(strtolower($request->email));

        // Cari akun di tabel students atau users
        $account = Student::where('email', $email)->first()
            ?? User::where('email', $email)->first();

        if (! $account) {
            return response()->json([
                'success' => false,
                'message' => 'Email tidak terdaftar dalam sistem.',
            ], 404);
        }

        // Generate OTP random 6-digit
        $otp = (string) random_int(100000, 999999);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            [
                'token' => Hash::make($otp),
                'created_at' => now(),
            ]
        );

        // Kirim email OTP
        $this->sendOtpEmail($email, $account->name, $otp);

        Log::info("OTP Reset Password untuk {$email}: {$otp}");

        return response()->json([
            'success' => true,
            'message' => 'Kode OTP verifikasi telah dikirim ke email Anda. Silakan periksa kotak masuk atau spam.',
            'data' => [
                'email' => $email,
            ],
        ]);
    }

    /**
     * POST /api/auth/verify-otp
     * Verifikasi kode OTP sebelum ubah password.
     */
    public function verifyOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'otp' => 'required|string',
        ], [
            'email.required' => 'Email wajib diisi.',
            'otp.required' => 'Kode OTP wajib diisi.',
        ]);

        $email = trim(strtolower($request->email));
        $record = DB::table('password_reset_tokens')->where('email', $email)->first();

        if (! $record) {
            return response()->json([
                'success' => false,
                'message' => 'Permintaan OTP tidak ditemukan. Silakan minta kode baru.',
            ], 422);
        }

        // Batas kadaluarsa 15 menit
        if (Carbon::parse($record->created_at)->addMinutes(15)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();
            return response()->json([
                'success' => false,
                'message' => 'Kode OTP telah kadaluarsa. Silakan minta kode baru.',
            ], 422);
        }

        if (! Hash::check($request->otp, $record->token)) {
            return response()->json([
                'success' => false,
                'message' => 'Kode OTP tidak cocok. Periksa kembali email Anda.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Kode verifikasi valid. Silakan masukkan kata sandi baru.',
        ]);
    }

    /**
     * POST /api/auth/reset-password
     * Reset password menggunakan email, kode OTP, dan password baru.
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'otp' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ], [
            'email.required' => 'Email wajib diisi.',
            'otp.required' => 'Kode OTP wajib diisi.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $email = trim(strtolower($request->email));
        $record = DB::table('password_reset_tokens')->where('email', $email)->first();

        if (! $record || ! Hash::check($request->otp, $record->token)) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi reset kata sandi tidak valid atau sudah kadaluarsa.',
            ], 422);
        }

        if (Carbon::parse($record->created_at)->addMinutes(15)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();
            return response()->json([
                'success' => false,
                'message' => 'Sesi reset kata sandi telah kadaluarsa. Silakan ulangi proses.',
            ], 422);
        }

        $updated = false;

        $student = Student::where('email', $email)->first();
        if ($student) {
            $student->password = Hash::make($request->password);
            $student->save();
            $updated = true;
        }

        $user = User::where('email', $email)->first();
        if ($user) {
            $user->password = Hash::make($request->password);
            $user->save();
            $updated = true;
        }

        if (! $updated) {
            return response()->json([
                'success' => false,
                'message' => 'Akun tidak ditemukan.',
            ], 404);
        }

        // Hapus token reset setelah berhasil digunakan
        DB::table('password_reset_tokens')->where('email', $email)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Kata sandi Anda berhasil diperbarui. Silakan masuk kembali.',
        ]);
    }

    /**
     * Kirim email HTML berisi kode OTP verifikasi.
     */
    private function sendOtpEmail(string $email, string $name, string $otp): void
    {
        $htmlContent = '
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <title>Kode OTP Reset Kata Sandi - DebugTIK</title>
            <style>
                body { font-family: "Segoe UI", Arial, sans-serif; background-color: #f1f5f9; margin: 0; padding: 24px; color: #1e293b; }
                .container { max-width: 520px; margin: 0 auto; background: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.06); border: 1px solid #e2e8f0; }
                .header { background: #0284c7; padding: 28px 24px; text-align: center; color: #ffffff; }
                .header h1 { margin: 0; font-size: 22px; font-weight: 800; letter-spacing: 0.5px; }
                .content { padding: 32px 28px; }
                .greeting { font-size: 16px; font-weight: 600; margin-bottom: 12px; }
                .desc { font-size: 14px; line-height: 1.6; color: #475569; margin-bottom: 24px; }
                .otp-box { background: #f0f9ff; border: 2px dashed #0284c7; border-radius: 12px; padding: 18px; text-align: center; margin-bottom: 24px; }
                .otp-code { font-size: 34px; font-weight: 800; letter-spacing: 8px; color: #0284c7; font-family: monospace; }
                .alert-box { background: #fffbeb; border-left: 4px solid #f59e0b; padding: 12px 16px; border-radius: 6px; font-size: 13px; color: #92400e; margin-bottom: 24px; }
                .footer { background: #f8fafc; padding: 16px; text-align: center; font-size: 12px; color: #94a3b8; border-top: 1px solid #e2e8f0; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>DebugTIK School</h1>
                </div>
                <div class="content">
                    <div class="greeting">Halo, '.htmlspecialchars($name).'</div>
                    <div class="desc">
                        Kami menerima permintaan untuk mereset kata sandi akun Anda di aplikasi DebugTIK. Gunakan kode verifikasi (OTP) berikut untuk melanjutkan:
                    </div>
                    <div class="otp-box">
                        <div class="otp-code">'.$otp.'</div>
                    </div>
                    <div class="alert-box">
                        <strong>Perhatian:</strong> Kode ini hanya berlaku selama <strong>15 menit</strong>. Jangan pernah membagikan kode ini kepada siapa pun, termasuk pihak sekolah atau guru.
                    </div>
                    <div class="desc" style="font-size: 12.5px; color: #64748b;">
                        Jika Anda tidak merasa melakukan permintaan ini, abaikan email ini. Kata sandi Anda akan tetap aman.
                    </div>
                </div>
                <div class="footer">
                    &copy; '.date('Y').' DebugTIK Learning Platform. All rights reserved.
                </div>
            </div>
        </body>
        </html>';

        try {
            Mail::html($htmlContent, function ($message) use ($email, $name) {
                $message->to($email, $name)
                    ->subject('Kode OTP Reset Kata Sandi - DebugTIK');
            });
        } catch (\Throwable $e) {
            Log::error("Gagal mengirim email OTP ke {$email}: " . $e->getMessage());
        }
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
