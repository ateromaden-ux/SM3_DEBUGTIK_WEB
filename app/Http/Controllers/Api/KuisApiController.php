<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\Guru;
use App\Models\KuisSettings;
use App\Models\KuisTik;
use App\Models\MateriBelajar;
use App\Models\RiwayatNilai;
use App\Models\ProgressBelajar;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;

class KuisApiController extends Controller
{
    /**
     * GET /api/kuis/daftar
     * Mengambil seluruh kuis yang statusnya published (baik mandiri maupun terikat materi).
     */
    public function daftar(Request $request)
    {
        $user = $request->user();
        $userType = $user ? get_class($user) : null;
        $filterGuruId = $request->query('guru_id');

        $query = KuisSettings::where('status', 'published')
            ->with(['guru', 'materi']);

        if ($filterGuruId && $filterGuruId !== 'all') {
            $query->where('guru_id', (int) $filterGuruId);
        }

        /** @var \Illuminate\Database\Eloquent\Collection<int, KuisSettings> $settingsList */
        $settingsList = $query->orderBy('published_at', 'desc')->get();

        $data = $settingsList->map(function (KuisSettings $s) use ($user, $userType) {
            $totalSoal = $s->jumlahSoal();

            $materiId = $this->resolveMateriId($s);

            // Progress modul umum tidak cukup untuk menyatakan kuis sudah dikerjakan.
            $progres = null;
            if ($user) {
                $riwayatKuis = RiwayatNilai::where('user_id', $user->id)
                    ->where('user_type', $userType)
                    ->where('kuis_settings_id', $s->id)
                    ->where('jenis', 'kuis')
                    ->orderBy('percobaan_ke')
                    ->get(['nilai', 'percobaan_ke', 'total_soal']);

                $riwayatVersiAktif = $riwayatKuis->where('total_soal', $totalSoal);
                if ($riwayatVersiAktif->isNotEmpty()) {
                    $nilaiPertama = (int) $riwayatVersiAktif->first()->nilai;
                    $lulus = $nilaiPertama >= $s->kkm;
                    $progres = [
                        'selesai' => $lulus,
                        'nilai_kuis' => $nilaiPertama,
                        'status' => $lulus ? 'selesai' : 'perlu_perbaikan',
                        'total_percobaan' => $riwayatVersiAktif->count(),
                        'progres_persen' => 100,
                        'bisa_ulangi' => true,
                    ];
                } elseif ($riwayatKuis->isNotEmpty() && $totalSoal > 0) {
                    $jumlahSoalLama = (int) $riwayatKuis->max('total_soal');
                    $riwayatVersiLama = $riwayatKuis->where('total_soal', $jumlahSoalLama);
                    $progresPersen = min(100, (int) floor(($jumlahSoalLama / $totalSoal) * 100));
                    $nilaiPertama = (int) floor(($riwayatVersiLama->first()->nilai * $jumlahSoalLama) / $totalSoal);
                    $progres = [
                        'selesai' => false,
                        'nilai_kuis' => $nilaiPertama,
                        'status' => 'perlu_perbaikan',
                        'total_percobaan' => $riwayatKuis->count(),
                        'progres_persen' => $progresPersen,
                        'bisa_ulangi' => true,
                    ];
                }
            }

            return [
                'id' => $s->id,
                'id_kuis' => $s->id_kuis,
                'nama_kuis' => $s->nama_kuis ?? $s->materi?->judul ?? 'Kuis Mandiri',
                'deskripsi' => $s->deskripsi ?? ($s->materi ? 'Materi: ' . $s->materi->judul : 'Evaluasi dan Asesmen Mandiri'),
                'materi_id' => $materiId,
                'kategori' => $s->materi?->kategori ?? 'Kuis Mandiri',
                'kkm' => $s->kkm,
                'total_soal' => $totalSoal,
                'estimasi_menit' => 15,
                'published_at' => $s->published_at?->format('d M Y, H:i'),
                'guru' => $s->guru ? [
                    'id' => $s->guru->id,
                    'name' => $s->guru->name,
                ] : null,
                'progres' => $progres,
            ];
        });

        return response()->json([
            'success' => true,
            'total' => $data->count(),
            'data' => $data,
        ]);
    }

    /**
     * GET /api/kuis/rekap
     * Rekap kuis siswa: daftar guru + statistik agregat per guru / semua.
     */
    public function rekap(Request $request)
    {
        $user = $request->user();
        $userType = $user ? get_class($user) : null;
        $filterGuruId = $request->query('guru_id'); // opsional

        // Ambil semua kuis yang published
        $kuisSettingsQuery = KuisSettings::where('status', 'published');
        if ($filterGuruId && $filterGuruId !== 'all') {
            $kuisSettingsQuery->where('guru_id', (int) $filterGuruId);
        }
        $allPublishedSettings = $kuisSettingsQuery->get();
        $totalKuis = $allPublishedSettings->count();

        $quizIds = $allPublishedSettings->pluck('id');

        // Nilai untuk setiap versi kuis berasal dari percobaan pertamanya.
        $jumlahSoalPerKuis = $allPublishedSettings->mapWithKeys(
            fn (KuisSettings $settings) => [$settings->id => $settings->jumlahSoal()]
        );
        $riwayatKuis = RiwayatNilai::where('user_id', $user->id)
            ->where('user_type', $userType)
            ->whereIn('kuis_settings_id', $quizIds)
            ->where('jenis', 'kuis')
            ->get(['kuis_settings_id', 'nilai', 'total_soal', 'percobaan_ke'])
            ->filter(fn (RiwayatNilai $attempt) =>
                $attempt->total_soal === $jumlahSoalPerKuis->get($attempt->kuis_settings_id)
            );
        $nilaiKuisAll = $riwayatKuis
            ->groupBy('kuis_settings_id')
            ->map(fn ($attempts) => (int) $attempts->sortBy('percobaan_ke')->first()->nilai);

        $tuntasKuis = $nilaiKuisAll->count();
        $skorRerata = $nilaiKuisAll->count() > 0 ? round($nilaiKuisAll->avg(), 1) : 0;

        // Hitung hari streak dari riwayat_nilai (jenis = kuis)
        $riwayatDates = RiwayatNilai::where('user_id', $user->id)
            ->where('user_type', $userType)
            ->where('jenis', 'kuis')
            ->orderBy('created_at', 'desc')
            ->pluck('created_at')
            ->map(fn ($d) => $d->format('Y-m-d'))
            ->unique()
            ->values();

        $streak = 0;
        $today = now()->format('Y-m-d');
        $checkDate = $today;
        foreach ($riwayatDates as $date) {
            if ($date === $checkDate) {
                $streak++;
                $checkDate = now()->subDays($streak)->format('Y-m-d');
            } else {
                break;
            }
        }

        // Rekap menampilkan semua akun guru, termasuk yang belum memiliki materi atau kuis.
        $guruList = Guru::where('role', 'teacher')
            ->get()
            ->map(fn ($g) => [
                'id'   => $g->id,
                'name' => $g->name,
                'mata_pelajaran' => $g->mata_pelajaran,
            ]);

        return response()->json([
            'success' => true,
            'data' => [
                'skor_rerata'   => $skorRerata,
                'tuntas_kuis'   => $tuntasKuis,
                'total_kuis'    => $totalKuis,
                'hari_streak'   => $streak,
                'guru_list'     => $guruList,
            ],
        ]);
    }

    public function show($identifier)
    {
        $settings = $this->findPublishedSettings($identifier);

        if (! $settings) {
            return response()->json([
                'success' => false,
                'message' => 'Kuis tidak ditemukan atau belum dipublish.',
            ], 404);
        }

        /** @var \Illuminate\Database\Eloquent\Collection<int, KuisTik> $soalRecords */
        $soalRecords = KuisTik::where(function ($q) use ($settings) {
            $q->where('kuis_settings_id', $settings->id);
            if ($settings->materi_id) {
                $q->orWhere(function ($q2) use ($settings) {
                    $q2->where('materi_id', $settings->materi_id)->whereNull('kuis_settings_id');
                });
            }
        })
        ->with('attachments')
        ->orderBy('urutan')
        ->get();
        $soalList = $soalRecords
            ->map(fn (KuisTik $s) => $this->formatSoal($s));

        return response()->json([
            'success' => true,
            'data' => [
                'id_kuis' => $settings->id_kuis,
                'settings_id' => $settings->id,
                'materi_id' => $settings->materi_id ?? $settings->id,
                'judul_materi' => $settings->nama_kuis ?? $settings->materi?->judul ?? 'Kuis Mandiri',
                'total_soal' => $soalList->count(),
                'kkm' => $settings->kkm,
                'acak_soal' => $settings->acak_soal,
                'acak_jawaban' => $settings->acak_jawaban,
                'feedback_langsung' => $settings->feedback_langsung,
                'tampilkan_pembahasan' => $settings->tampilkan_pembahasan,
                'soal' => $soalList,
            ],
        ]);
    }

    public function review(Request $request, $identifier)
    {
        $settings = $this->findPublishedSettings($identifier);
        if (! $settings) {
            return response()->json([
                'success' => false,
                'message' => 'Kuis tidak ditemukan atau belum dipublish.',
            ], 404);
        }

        if (! $settings->tampilkan_pembahasan) {
            return response()->json([
                'success' => false,
                'message' => 'Preview jawaban tidak diaktifkan untuk kuis ini.',
            ], 403);
        }

        $user = $request->user();
        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak terautentikasi.',
            ], 401);
        }

        $soalRecords = $settings->soalAktif()->with('attachments')->get();
        $totalSoal = $soalRecords->count();
        $attempt = RiwayatNilai::where('user_id', $user->id)
            ->where('user_type', get_class($user))
            ->where('kuis_settings_id', $settings->id)
            ->where('jenis', 'kuis')
            ->where('total_soal', $totalSoal)
            ->orderBy('percobaan_ke')
            ->first();

        if (! $attempt || ! is_array($attempt->jawaban_detail)) {
            return response()->json([
                'success' => false,
                'message' => 'Preview percobaan pertama belum tersedia.',
            ], 404);
        }

        $answerDetails = $this->enrichAnswerDetails(
            $attempt->jawaban_detail,
            $soalRecords->keyBy('id')
        );
        $totalPoin = collect($attempt->jawaban_detail)
            ->sum(fn (array $detail) => (int) ($detail['poin_max'] ?? 0));
        $poinDapat = collect($attempt->jawaban_detail)
            ->sum(fn (array $detail) => (int) ($detail['poin_dapat'] ?? 0));
        $nilai = (int) $attempt->nilai;
        $lulus = $nilai >= $settings->kkm;

        return response()->json([
            'success' => true,
            'data' => [
                'persentase' => $nilai,
                'nilai_akhir' => $nilai,
                'nilai_percobaan' => $nilai,
                'percobaan_ke' => (int) $attempt->percobaan_ke,
                'poin_dapat' => $poinDapat,
                'total_poin' => $totalPoin,
                'kkm' => (int) $settings->kkm,
                'lulus' => $lulus,
                'pesan' => $lulus
                    ? 'Selamat! Nilaimu sudah memenuhi KKM. Pertahankan semangat belajarmu!'
                    : 'Belum lulus kali ini. Pelajari kembali materi yang belum dikuasai, lalu coba lagi. Jangan menyerah, kamu pasti bisa!',
                'hasil_per_soal' => $answerDetails,
            ],
        ]);
    }

    public function image(Attachment $attachment)
    {
        if (! $attachment->isImage() || $attachment->attachable_type !== KuisTik::class) {
            abort(404);
        }

        $soal = KuisTik::find($attachment->attachable_id);
        if (! $soal) {
            abort(404);
        }

        $published = KuisSettings::where('status', 'published')
            ->where(function ($query) use ($soal) {
                if ($soal->kuis_settings_id) {
                    $query->where('id', $soal->kuis_settings_id);
                }
                if ($soal->materi_id) {
                    $query->orWhere('materi_id', $soal->materi_id);
                }
            })
            ->exists();

        if (! $published) {
            abort(404);
        }

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk($attachment->disk);
        if (! $disk->exists($attachment->path)) {
            abort(404);
        }

        return $disk->response($attachment->path, $attachment->nama_file, [
            'Access-Control-Allow-Origin' => '*',
        ]);
    }

    public function feedback(Request $request, $identifier)
    {
        $settings = $this->findPublishedSettings($identifier);
        if (! $settings) {
            return response()->json([
                'success' => false,
                'message' => 'Kuis tidak ditemukan atau belum dipublish.',
            ], 404);
        }

        if (! $settings->feedback_langsung) {
            return response()->json([
                'success' => false,
                'message' => 'Feedback langsung tidak diaktifkan untuk kuis ini.',
            ], 403);
        }

        $validated = $request->validate([
            'id_soal' => 'required|integer',
            'jawaban' => 'required|array',
        ]);
        $soal = $settings->soalAktif()->whereKey($validated['id_soal'])->first();
        if (! $soal) {
            return response()->json([
                'success' => false,
                'message' => 'Soal tidak ditemukan dalam kuis ini.',
            ], 404);
        }
        if ($soal->tipe === 'essay') {
            return response()->json([
                'success' => false,
                'message' => 'Soal esai tidak dapat dinilai otomatis.',
            ], 422);
        }

        $isCorrect = $this->evaluateAnswer($soal, $validated['jawaban']);
        $details = $this->formatAnswerDetails($soal, $validated['jawaban'], $isCorrect);

        return response()->json([
            'success' => true,
            'data' => [
                'benar' => $isCorrect,
                'kunci_jawaban' => $details['kunci_jawaban'],
                'penjelasan' => $details['penjelasan'],
            ],
        ]);
    }

    public function submit(Request $request, $identifier)
    {
        $settings = $this->findPublishedSettings($identifier);
        if (! $settings) {
            return response()->json(['success' => false, 'message' => 'Kuis tidak ditemukan atau belum dipublish.'], 404);
        }

        $request->validate([
            'jawaban' => 'required|array|min:1',
            'jawaban.*.id_soal' => 'required|integer',
            'jawaban.*.jawaban' => 'required|array',
        ]);

        $soalList = $settings->soalAktif()->with('attachments')->get();
        $jawabanBySoal = collect($request->jawaban)->keyBy('id_soal');
        $poinDapat = 0;
        $totalPoinNonEssay = 0;
        $hasilPerSoal = [];

        foreach ($soalList as $soal) {
            if ($soal->tipe !== 'essay') {
                $totalPoinNonEssay += $soal->poin;
            }
        }

        foreach ($soalList as $soal) {
            $item = $jawabanBySoal->get($soal->id, []);
            $jawabanSiswa = $item['jawaban'] ?? [];
            $jawabanSiswaArr = is_array($jawabanSiswa) ? $jawabanSiswa : [$jawabanSiswa];
            if (isset($item['teks']) && ! in_array($item['teks'], $jawabanSiswaArr, true)) {
                $jawabanSiswaArr[] = $item['teks'];
            }
            if (isset($item['pilihan']) && ! in_array($item['pilihan'], $jawabanSiswaArr, true)) {
                $jawabanSiswaArr[] = $item['pilihan'];
            }

            $benar = $soal->tipe !== 'essay'
                && $this->evaluateAnswer($soal, $jawabanSiswaArr);
            if ($soal->tipe !== 'essay' && $benar) {
                $poinDapat += $soal->poin;
            }

            $hasilPerSoal[] = $this->formatAnswerDetails($soal, $jawabanSiswaArr, $benar);
        }

        $nilaiPercobaan = $totalPoinNonEssay > 0
            ? max(0, min(100, (int) round(($poinDapat / $totalPoinNonEssay) * 100)))
            : 0;
        $user = $request->user();
        $official = [
            'nilai' => $nilaiPercobaan,
            'jawaban_detail' => $hasilPerSoal,
            'percobaan_ke' => 1,
        ];

        if ($user) {
            $userType = get_class($user);
            $official = DB::transaction(function () use (
                $user,
                $userType,
                $settings,
                $soalList,
                $nilaiPercobaan,
                $hasilPerSoal
            ) {
                $materiId = $this->resolveMateriId($settings);
                if (! $materiId) {
                    return [
                        'nilai' => $nilaiPercobaan,
                        'jawaban_detail' => $hasilPerSoal,
                        'percobaan_ke' => 1,
                    ];
                }

                $attemptsQuery = RiwayatNilai::where('user_id', $user->id)
                    ->where('user_type', $userType)
                    ->where('kuis_settings_id', $settings->id)
                    ->where('jenis', 'kuis')
                    ->orderBy('percobaan_ke')
                    ->lockForUpdate();
                $attempts = $attemptsQuery->get();
                $currentVersionAttempts = $attempts->where(
                    'total_soal',
                    $soalList->count()
                );
                $firstAttempt = $currentVersionAttempts->first();
                $attemptNumber = $attempts->count() + 1;

                $newAttempt = RiwayatNilai::create([
                    'user_id' => $user->id,
                    'user_type' => $userType,
                    'materi_id' => $materiId,
                    'kuis_settings_id' => $settings->id,
                    'total_soal' => $soalList->count(),
                    'jenis' => 'kuis',
                    'nilai' => $nilaiPercobaan,
                    'percobaan_ke' => $attemptNumber,
                    'jawaban_detail' => $firstAttempt ? null : $hasilPerSoal,
                ]);
                $officialAttempt = $firstAttempt ?? $newAttempt;
                $nilaiPertama = (int) $officialAttempt->nilai;
                $lulusPertama = $nilaiPertama >= $settings->kkm;

                $existingProgress = ProgressBelajar::where('user_id', $user->id)
                    ->where('user_type', $userType)
                    ->where('materi_id', $materiId)
                    ->first();

                $progressData = [
                    'nilai_kuis' => $nilaiPertama,
                    'nilai_akhir' => $nilaiPertama,
                    'persentase_selesai' => $nilaiPertama,
                    'status' => 'selesai',
                    'status_selesai' => (bool) (($existingProgress?->status_selesai ?? false) || $lulusPertama),
                    'selesai_belajar' => $existingProgress?->selesai_belajar ?? now(),
                ];

                ProgressBelajar::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'user_type' => $userType,
                        'materi_id' => $materiId,
                    ],
                    $progressData
                );

                return [
                    'nilai' => $nilaiPertama,
                    'jawaban_detail' => $officialAttempt->jawaban_detail,
                    'percobaan_ke' => $attemptNumber,
                ];
            });
        }

        $nilaiResmi = (int) $official['nilai'];
        $lulus = $nilaiResmi >= $settings->kkm;
        $hasilResmi = $settings->tampilkan_pembahasan && is_array($official['jawaban_detail'])
            ? $official['jawaban_detail']
            : [];
        if ($hasilResmi !== []) {
            $hasilResmi = $this->enrichAnswerDetails(
                $hasilResmi,
                $soalList->keyBy('id')
            );
        }
        $poinResmi = (int) round(($nilaiResmi / 100) * $totalPoinNonEssay);

        return response()->json([
            'success' => true,
            'data' => [
                'persentase' => $nilaiResmi,
                'nilai_akhir' => $nilaiResmi,
                'nilai_percobaan' => $nilaiPercobaan,
                'percobaan_ke' => $official['percobaan_ke'],
                'poin_dapat' => $poinResmi,
                'total_poin' => $totalPoinNonEssay,
                'kkm' => $settings->kkm,
                'lulus' => $lulus,
                'pesan' => $lulus
                    ? 'Selamat! Nilaimu sudah memenuhi KKM. Pertahankan semangat belajarmu!'
                    : 'Belum lulus kali ini. Pelajari kembali materi yang belum dikuasai, lalu coba lagi. Jangan menyerah, kamu pasti bisa!',
                'hasil_per_soal' => $hasilResmi,
            ],
        ]);
    }

    private function evaluateAnswer(KuisTik $soal, array $answers): bool
    {
        $options = array_values($soal->opsi_jawaban ?? []);
        $keys = is_array($soal->kunci_jawaban)
            ? $soal->kunci_jawaban
            : [$soal->kunci_jawaban];

        if ($soal->tipe === 'multiple_answer') {
            $toOptionIndexes = static function (array $values) use ($options): ?array {
                $indexes = [];
                foreach ($values as $value) {
                    $normalized = strtolower(trim((string) $value));
                    $matchedIndex = null;
                    foreach ($options as $index => $option) {
                        if (
                            $normalized === strtolower(trim((string) $option))
                            || $normalized === strtolower(chr(65 + $index))
                            || $normalized === (string) $index
                        ) {
                            $matchedIndex = $index;
                            break;
                        }
                    }
                    if ($matchedIndex === null) {
                        return null;
                    }
                    $indexes[] = $matchedIndex;
                }

                $indexes = array_values(array_unique($indexes));
                sort($indexes);

                return $indexes;
            };

            $selectedIndexes = $toOptionIndexes($answers);
            $correctIndexes = $toOptionIndexes($keys);

            return $correctIndexes !== null
                && $correctIndexes !== []
                && $selectedIndexes === $correctIndexes;
        }

        $validKeys = array_map(
            static fn ($key) => strtolower(trim((string) $key)),
            $keys
        );
        foreach ($options as $index => $option) {
            $optionText = strtolower(trim((string) $option));
            $letter = strtolower(chr(65 + $index));
            $number = (string) $index;
            if (
                in_array($optionText, $validKeys, true)
                || in_array($letter, $validKeys, true)
                || in_array($number, $validKeys, true)
            ) {
                $validKeys[] = $optionText;
                $validKeys[] = $letter;
                $validKeys[] = $number;
            }
        }

        foreach ($answers as $answer) {
            $normalized = strtolower(trim((string) $answer));
            if (in_array($normalized, $validKeys, true)) {
                return true;
            }

            if (strlen($normalized) === 1 && ctype_alpha($normalized)) {
                $index = ord($normalized) - ord('a');
                if (isset($options[$index]) && in_array(
                    strtolower(trim((string) $options[$index])),
                    $validKeys,
                    true
                )) {
                    return true;
                }
            }
        }

        return false;
    }

    private function formatAnswerDetails(KuisTik $soal, array $answers, bool $isCorrect): array
    {
        $media = $this->formatQuestionMedia($soal);
        $options = $this->optionsForQuestion($soal, $media);
        $correctIndexes = $this->correctOptionIndexes($soal, $options);
        $optionLabels = array_map(
            fn ($option, $index) => $this->optionLabel($option, $index),
            $options,
            array_keys($options)
        );

        $explanations = collect($correctIndexes)
            ->map(fn (int $index) => trim((string) (($soal->penjelasan_opsi ?? [])[$index] ?? '')))
            ->filter(fn (string $explanation) => $explanation !== '' && strtolower($explanation) !== 'null')
            ->unique()
            ->values()
            ->all();

        return [
            'id_soal' => $soal->id,
            'pertanyaan' => $soal->pertanyaan,
            'tipe' => $soal->tipe,
            'opsi' => $optionLabels,
            'gambar_pertanyaan' => $media['gambar_pertanyaan'],
            'gambar_opsi' => $this->optionImageList($options, $media['gambar_opsi']),
            'jumlah_jawaban_benar' => count($correctIndexes),
            'jawaban_siswa' => array_values(array_map(
                static fn ($answer) => (string) $answer,
                $answers
            )),
            'kunci_jawaban' => $soal->tipe === 'essay'
                ? null
                : array_map(
                    fn (int $index) => $optionLabels[$index],
                    $correctIndexes
                ),
            'penjelasan' => $explanations !== [] ? implode("\n", $explanations) : null,
            'benar' => $soal->tipe === 'essay' ? null : $isCorrect,
            'poin_dapat' => $soal->tipe === 'essay' ? null : ($isCorrect ? $soal->poin : 0),
            'poin_max' => $soal->tipe === 'essay' ? 0 : $soal->poin,
        ];
    }

    private function formatSoal(KuisTik $soal): array
    {
        $media = $this->formatQuestionMedia($soal);
        $opsi = $this->optionsForQuestion($soal, $media);
        $gambarOpsi = $media['gambar_opsi'];

        $opsiDenganGambar = collect($opsi)->map(function ($option, $index) use ($gambarOpsi) {
            $letter = chr(65 + $index);

            return [
                'teks' => $option,
                'gambar' => $gambarOpsi[$letter] ?? null,
            ];
        })->values()->toArray();

        return [
            'id' => $soal->id,
            'tipe' => $soal->tipe,
            'pertanyaan' => $soal->pertanyaan,
            'gambar_pertanyaan' => $media['gambar_pertanyaan'],
            'jumlah_jawaban_benar' => count($this->correctOptionIndexes($soal, $opsi)),
            'poin' => $soal->poin,
            'waktu' => $soal->waktu,
            'opsi' => $opsiDenganGambar,
        ];
    }

    private function correctOptionIndexes(KuisTik $soal, ?array $options = null): array
    {
        if ($soal->tipe === 'essay') {
            return [];
        }

        $options ??= $this->optionsForQuestion($soal);
        $keys = is_array($soal->kunci_jawaban)
            ? $soal->kunci_jawaban
            : [$soal->kunci_jawaban];
        $indexes = [];

        foreach ($options as $index => $option) {
            $optionText = strtolower(trim((string) $option));
            $letter = strtolower(chr(65 + $index));
            $number = (string) $index;

            foreach ($keys as $key) {
                $normalized = strtolower(trim((string) $key));
                if ($normalized === '' || $normalized === 'null') {
                    continue;
                }

                if (
                    $normalized === $optionText
                    || $normalized === $letter
                    || $normalized === $number
                ) {
                    $indexes[] = $index;
                    break;
                }
            }
        }

        return $indexes;
    }

    private function optionsForQuestion(KuisTik $soal, ?array $media = null): array
    {
        $options = array_values($soal->opsi_jawaban ?? []);
        $images = ($media ?? $this->formatQuestionMedia($soal))['gambar_opsi'];

        if ($images !== []) {
            $lastImageIndex = max(array_map(
                static fn ($letter) => ord($letter) - ord('A'),
                array_keys($images)
            ));
            while (count($options) <= $lastImageIndex) {
                $options[] = '';
            }
        }

        return $options;
    }

    private function optionLabel($option, int $index): string
    {
        $label = trim((string) $option);
        if ($label === '' || strtolower($label) === 'null') {
            return chr(65 + $index);
        }

        return (string) $option;
    }

    private function formatQuestionMedia(KuisTik $soal): array
    {
        $soal->loadMissing('attachments');
        $gambarOpsi = [];
        $gambarPertanyaan = [];

        foreach ($soal->attachments as $attachment) {
            if (! $attachment->isImage()) {
                continue;
            }

            if (preg_match('/^opsi-([A-F])-/i', $attachment->nama_file, $matches)) {
                $gambarOpsi[strtoupper($matches[1])] = $this->quizImageUrl($attachment);
            } else {
                $gambarPertanyaan[] = $this->quizImageUrl($attachment);
            }
        }

        return [
            'gambar_pertanyaan' => $gambarPertanyaan,
            'gambar_opsi' => $gambarOpsi,
        ];
    }

    private function optionImageList(array $options, array $images): array
    {
        return array_map(
            static fn (int $index) => $images[chr(65 + $index)] ?? null,
            array_keys($options)
        );
    }

    private function enrichAnswerDetails(array $details, $soalById): array
    {
        foreach ($details as $index => $detail) {
            $soal = $soalById->get($detail['id_soal'] ?? null);
            if (! $soal) {
                continue;
            }

            $media = $this->formatQuestionMedia($soal);
            $currentOptions = $this->optionsForQuestion($soal, $media);
            $storedOptions = array_values($detail['opsi'] ?? []);
            $optionCount = max(count($storedOptions), count($currentOptions));
            $options = [];
            for ($optionIndex = 0; $optionIndex < $optionCount; $optionIndex++) {
                $option = $storedOptions[$optionIndex] ?? $currentOptions[$optionIndex] ?? '';
                $options[] = $this->optionLabel($option, $optionIndex);
            }

            $correctIndexes = $this->correctOptionIndexes($soal, $currentOptions);
            $storedKeys = $detail['kunci_jawaban'] ?? null;
            if (
                $soal->tipe !== 'essay'
                && is_array($storedKeys)
                && collect($storedKeys)->contains(
                    fn ($key) => trim((string) $key) === '' || strtolower(trim((string) $key)) === 'null'
                )
            ) {
                $detail['kunci_jawaban'] = array_map(
                    fn (int $correctIndex) => $options[$correctIndex],
                    $correctIndexes
                );
            }

            $detail['opsi'] = $options;
            $detail['gambar_pertanyaan'] ??= $media['gambar_pertanyaan'];
            $detail['gambar_opsi'] ??= $this->optionImageList(
                $options,
                $media['gambar_opsi']
            );
            $detail['jumlah_jawaban_benar'] ??= is_array($detail['kunci_jawaban'] ?? null)
                ? count($detail['kunci_jawaban'])
                : count($correctIndexes);
            $details[$index] = $detail;
        }

        return $details;
    }

    private function quizImageUrl(Attachment $attachment): string
    {
        return '/api/kuis/gambar/'.$attachment->id;
    }

    private function findPublishedSettings($identifier): ?KuisSettings
    {
        $query = KuisSettings::where('status', 'published');

        if (! is_numeric($identifier)) {
            return $query->where('id_kuis', $identifier)->first();
        }

        return (clone $query)->whereKey((int) $identifier)->first()
            ?? $query->where('materi_id', (int) $identifier)->first();
    }

    /**
     * Resolusi materi_id untuk kuis.
     * Jika kuis mandiri (materi_id null), gunakan materi milik guru tersebut atau materi fallback.
     */
    private function resolveMateriId(KuisSettings $settings): ?int
    {
        if ($settings->materi_id) {
            return (int) $settings->materi_id;
        }
        return MateriBelajar::where('guru_id', $settings->guru_id)->first()?->id
            ?? MateriBelajar::first()?->id;
    }
}
