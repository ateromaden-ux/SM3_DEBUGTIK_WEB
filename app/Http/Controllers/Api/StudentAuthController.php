<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\Student;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class StudentAuthController extends Controller
{
    /**
     * POST /api/student/auth/register
     * Registrasi akun siswa ke tabel students (TIDAK mengembalikan token).
     *
     * Body: { name, email, password, password_confirmation, kelas?, no_hp? }
     * Response: { success, message, data: { user } }
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:students,email',
            'password' => 'required|string|min:8|confirmed',
            'kelas'    => 'nullable|string|max:50',
            'no_hp'    => 'nullable|string|max:20',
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
            'no_hp'    => $validated['no_hp'] ?? null,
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
     * POST /api/student/auth/google
     * Verifikasi Google ID token lalu login hanya ke akun siswa yang sudah terdaftar.
     */
    public function googleLogin(Request $request)
    {
        $validated = $request->validate([
            'id_token' => 'required|string|max:4096',
        ]);

        $clientId = config('services.google.client_id');
        if (! is_string($clientId) || $clientId === '') {
            logger()->error('Google student login is missing its OAuth client ID.');

            return response()->json([
                'success' => false,
                'message' => 'Login Google belum dikonfigurasi. Hubungi administrator.',
            ], 503);
        }

        try {
            $googleResponse = Http::acceptJson()
                ->timeout(8)
                ->get('https://oauth2.googleapis.com/tokeninfo', [
                    'id_token' => $validated['id_token'],
                ]);
        } catch (ConnectionException $exception) {
            logger()->warning('Google token verification could not be reached.', [
                'exception' => $exception::class,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Layanan Google sedang tidak tersedia. Coba lagi nanti.',
            ], 503);
        }

        if ($googleResponse->serverError()) {
            logger()->warning('Google token verification returned a server error.', [
                'status' => $googleResponse->status(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Layanan Google sedang tidak tersedia. Coba lagi nanti.',
            ], 503);
        }

        $claims = $googleResponse->json();
        $expiresAt = is_array($claims)
            ? filter_var($claims['exp'] ?? null, FILTER_VALIDATE_INT)
            : false;
        $emailVerified = is_array($claims)
            ? filter_var($claims['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN)
            : false;

        if (
            ! $googleResponse->successful()
            || ! is_array($claims)
            || ! is_string($claims['aud'] ?? null)
            || ! hash_equals($clientId, $claims['aud'])
            || ! in_array($claims['iss'] ?? null, ['accounts.google.com', 'https://accounts.google.com'], true)
            || ! is_string($claims['sub'] ?? null)
            || $claims['sub'] === ''
            || ! is_string($claims['email'] ?? null)
            || filter_var($claims['email'], FILTER_VALIDATE_EMAIL) === false
            || ! $emailVerified
            || $expiresAt === false
            || $expiresAt <= now()->timestamp
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Token Google tidak valid. Silakan coba lagi.',
            ], 401);
        }

        $email = mb_strtolower(trim($claims['email']));
        $student = Student::whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $student) {
            return response()->json([
                'success' => false,
                'message' => 'Email Google belum terdaftar sebagai akun siswa.',
            ], 403);
        }

        if (! $student->active) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda tidak aktif. Hubungi administrator.',
            ], 403);
        }

        $token = $student->createApiToken('student-google-login');
        $user = $this->formatStudent($student);

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil. Selamat datang, ' . $student->name . '!',
            'data' => [
                'token' => $token,
                'type' => 'Bearer',
                'user' => $user,
            ],
            'token' => $token,
            'user' => $user,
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

    /**
     * PUT /api/student/auth/password
     * Ganti password siswa.
     */
    public function changePassword(Request $request)
    {
        $student = $request->user();

        if (! ($student instanceof Student)) {
            return response()->json([
                'success' => false,
                'message' => 'Endpoint ini hanya untuk akun siswa.',
            ], 403);
        }

        $request->validate([
            'current_password' => 'required|string',
            'password'         => 'required|string|min:8|confirmed',
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'password.required'         => 'Password baru wajib diisi.',
            'password.min'              => 'Password minimal 8 karakter.',
            'password.confirmed'        => 'Konfirmasi password baru tidak cocok.',
        ]);

        if (! Hash::check($request->current_password, $student->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Password lama salah.',
            ], 422);
        }

        $student->update(['password' => $request->password]);

        return response()->json([
            'success' => true,
            'message' => 'Password berhasil diubah.',
        ]);
    }

    /**
     * GET /api/student/progres-belajar
     * Mengambil statistik ringkas modul, kuis, dan sinkronisasi aktivitas mingguan siswa.
     */
    public function progresBelajar(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $userType = get_class($user);
        $userId = $user->id;

        // Total modul & materi selesai
        $totalMateri = \App\Models\MateriBelajar::count();
        $materiSelesai = \App\Models\ProgressBelajar::where('user_id', $userId)
            ->where('user_type', $userType)
            ->where(function ($q) {
                $q->where('status', 'selesai')->orWhere('persentase_selesai', '>=', 100);
            })->count();

        // Statistik kuis hanya dihitung dari percobaan kuis yang benar-benar tersimpan.
        $publishedQuizzes = \App\Models\KuisSettings::where('status', 'published')->get();
        $totalKuis = $publishedQuizzes->count();
        $quizIds = $publishedQuizzes->pluck('id');
        $jumlahSoalPerKuis = $publishedQuizzes->mapWithKeys(
            fn (\App\Models\KuisSettings $settings) => [$settings->id => $settings->jumlahSoal()]
        );
        $scoresByQuiz = \App\Models\RiwayatNilai::where('user_id', $userId)
            ->where('user_type', $userType)
            ->where('jenis', 'kuis')
            ->whereIn('kuis_settings_id', $quizIds)
            ->get(['kuis_settings_id', 'nilai', 'total_soal', 'percobaan_ke'])
            ->filter(fn (\App\Models\RiwayatNilai $attempt) =>
                $attempt->total_soal === $jumlahSoalPerKuis->get($attempt->kuis_settings_id)
            )
            ->groupBy('kuis_settings_id')
            ->map(fn ($attempts) => (int) $attempts->sortBy('percobaan_ke')->first()->nilai);
        $kuisSelesai = $scoresByQuiz->count();
        $avgNilai = $scoresByQuiz->count() > 0 ? $scoresByQuiz->avg() : 0;

        // Aktivitas mingguan (Senin - Minggu pada minggu berjalan)
        $startOfWeek = now()->startOfWeek();
        $days = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
        $hariList = [];
        $activeCount = 0;

        for ($i = 0; $i < 7; $i++) {
            $currentDate = $startOfWeek->copy()->addDays($i)->format('Y-m-d');

            // Cek aktivitas baca materi
            $hasBaca = \Illuminate\Support\Facades\DB::table('progres_baca')
                ->where('user_id', $userId)
                ->where('user_type', $userType)
                ->where(function ($q) use ($currentDate) {
                    $q->whereDate('updated_at', $currentDate)
                      ->orWhereDate('created_at', $currentDate)
                      ->orWhereDate('terakhir_dibaca', $currentDate);
                })->exists();

            // Cek aktivitas pengerjaan kuis
            $hasKuis = \Illuminate\Support\Facades\DB::table('riwayat_nilai')
                ->where('user_id', $userId)
                ->where('user_type', $userType)
                ->whereDate('created_at', $currentDate)
                ->exists();

            // Cek aktivitas progres belajar umum
            $hasProgress = \Illuminate\Support\Facades\DB::table('progress_belajar')
                ->where('user_id', $userId)
                ->where('user_type', $userType)
                ->where(function ($q) use ($currentDate) {
                    $q->whereDate('updated_at', $currentDate)
                      ->orWhereDate('selesai_belajar', $currentDate);
                })->exists();

            $isActive = $hasBaca || $hasKuis || $hasProgress;
            if ($isActive) {
                $activeCount++;
            }

            $hariList[] = [
                'kode'    => $days[$i],
                'tanggal' => $currentDate,
                'aktif'   => $isActive,
            ];
        }

        $studentIdFormatted = 'SIS-2026-' . str_pad($userId, 4, '0', STR_PAD_LEFT);

        return response()->json([
            'success' => true,
            'data' => [
                'total_materi'      => $totalMateri,
                'materi_selesai'    => $materiSelesai,
                'total_kuis'        => $totalKuis,
                'kuis_selesai'      => $kuisSelesai,
                'nilai_rerata_kuis' => round($avgNilai, 1),
                'student_id'        => $studentIdFormatted,
                'kelas'             => $user->kelas ?? 'Informatika',
                'active_days'       => array_column($hariList, 'aktif'),
                'active_count'      => $activeCount,
                'total_target'      => 7,
            ],
        ]);
    }

    /**
     * GET /api/student/auth/leaderboard
     * Mengembalikan peringkat siswa berdasarkan rata-rata nilai kuis (progress_belajar.nilai_kuis).
     * Setiap entry menyertakan is_me agar Flutter dapat menyorot baris siswa yang login.
     */
    public function leaderboard(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $myId   = $user->id;
        $myType = get_class($user);

        // Ambil rata-rata nilai_kuis per (user_id, user_type) dari progress_belajar
        $leaderboardQuery = \Illuminate\Support\Facades\DB::table('progress_belajar')
            ->select(
                'user_id',
                'user_type',
                \Illuminate\Support\Facades\DB::raw('ROUND(AVG(nilai_kuis), 1) as avg_nilai'),
                \Illuminate\Support\Facades\DB::raw('COUNT(nilai_kuis) as kuis_count')
            )
            ->whereNotNull('nilai_kuis')
            ->groupBy('user_id', 'user_type')
            ->orderByDesc('avg_nilai');

        if (! $request->boolean('all')) {
            $leaderboardQuery->limit(20);
        }

        $rows = $leaderboardQuery->get();

        // Tambahkan nama & kelas dari tabel students atau users
        $leaderboard = [];
        $myRank      = null;

        foreach ($rows as $index => $row) {
            $rank = $index + 1;
            $name = '—';
            $kelas = '—';

            if ($row->user_type === \App\Models\Student::class) {
                $student = \App\Models\Student::find($row->user_id);
                if ($student) {
                    $name  = $student->name;
                    $kelas = $student->kelas ?? '—';
                }
            } else {
                $userModel = \App\Models\User::find($row->user_id);
                if ($userModel) {
                    $name  = $userModel->name;
                    $kelas = $userModel->kelas ?? '—';
                }
            }

            $isMe = ($row->user_id == $myId && $row->user_type === $myType);
            if ($isMe) {
                $myRank = $rank;
            }

            $leaderboard[] = [
                'rank'       => $rank,
                'name'       => $name,
                'kelas'      => $kelas,
                'avg_nilai'  => (float) $row->avg_nilai,
                'kuis_count' => (int) $row->kuis_count,
                'is_me'      => $isMe,
            ];
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'leaderboard' => $leaderboard,
                'my_rank'     => $myRank,
            ],
        ]);
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function formatStudent(Student $student): array
    {
        $fotoProfil = null;
        if ($student->foto_profil) {
            /** @var FilesystemAdapter $publicDisk */
            $publicDisk = Storage::disk('public');
            $fotoProfil = $publicDisk->url($student->foto_profil);
        }

        return [
            'id'          => $student->id,
            'name'        => $student->name,
            'email'       => $student->email,
            'kelas'       => $student->kelas,
            'no_hp'       => $student->no_hp,
            'foto_profil' => $fotoProfil,
            'active'      => $student->active,
            'last_login'  => $student->last_login?->toIso8601String(),
            'created_at'  => $student->created_at?->toIso8601String(),
        ];
    }
}

