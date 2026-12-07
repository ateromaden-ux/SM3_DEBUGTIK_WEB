# Panduan Belajar Kuis DebugTIK: Web, Mobile, dan Postman

Panduan ini ditujukan untuk membantu presentasi/demo. Isinya mengikuti source code saat ini: alur guru membuat dan menerbitkan kuis, cara aplikasi mobile mengambil dan mengerjakan kuis, cara API menghitung nilai, arti import penting, serta contoh request Postman.

> Batas panduan: yang dijelaskan per baris adalah baris logika dan method yang berperan di alur kuis. File Blade/CSS yang hanya mengatur tampilan tidak dibedah per utility class.

## 1. Gambaran sistem

```text
Portal Guru (Laravel)
  buat KuisSettings
  -> tambah KuisTik
  -> simpan pengaturan
  -> publish
             |
             v
API Laravel (kuis published saja)
  daftar/detail -> feedback/submit -> skor, riwayat, progres, review
             |
             v
Aplikasi Flutter
  login -> daftar kuis -> ambil soal -> jawab -> kirim -> tampilkan hasil
```

### Istilah/data utama

| Nama | Arti |
|---|---|
| `KuisSettings` | Satu kuis: pemilik guru, nama, KKM, draft/published, opsi acak, feedback dan preview. |
| `KuisTik` | Satu soal: pertanyaan, jenis, pilihan, kunci, poin, urutan, waktu. |
| `Attachment` | File yang ditempel ke soal. Nama file `opsi-C-...png` menandai gambar pilihan C. |
| `RiwayatNilai` | Hasil percobaan siswa. Nilai resmi versi kuis memakai percobaan pertama. |
| `ProgressBelajar` | Status/progres belajar yang ikut diperbarui saat submit kuis. |
| `id_kuis` | Kode kuis yang dibuat otomatis, misalnya `KUIS-00012`. Aman dipakai sebagai identifier di API mobile. |
| `settings_id` | ID numerik internal pada tabel `kuis_settings`; dipakai URL publish dan simpan pengaturan guru. |

Model utama ada di [KuisSettings.php](../app/Models/KuisSettings.php) dan [KuisTik.php](../app/Models/KuisTik.php).

## 2. File yang perlu dikenal

### Laravel / web dan API

| File | Tanggung jawab |
|---|---|
| [routes/web.php](../routes/web.php#L41) | Halaman guru dan endpoint editor kuis berbasis sesi guru. |
| [routes/api.php](../routes/api.php#L39) | Login siswa dan endpoint API mobile dengan Bearer token. |
| [KelolaKuisController.php](../app/Http/Controllers/KelolaKuisController.php#L22) | Daftar kuis guru, buat kuis baru, hapus kuis. |
| [KuisTikController.php](../app/Http/Controllers/KuisTikController.php#L21) | Halaman editor, CRUD soal, pengaturan, publish/unpublish. |
| [StoreKuisRequest.php](../app/Http/Requests/StoreKuisRequest.php#L15) | Aturan validasi saat membuat soal. |
| [UpdateKuisRequest.php](../app/Http/Requests/UpdateKuisRequest.php#L15) | Aturan validasi saat memperbarui soal. |
| [KuisApiController.php](../app/Http/Controllers/Api/KuisApiController.php#L24) | API daftar/detail kuis, feedback, submit, penilaian, review, dan gambar. |
| [AttachmentController.php](../app/Http/Controllers/AttachmentController.php#L206) | Upload dan daftar lampiran soal untuk editor guru. |
| [kuis-editor.js](../public/js/pages/kuis-editor.js#L390) | Mengumpulkan input editor dan mengirim request soal/pengaturan. |
| [panel-settings.blade.php](../resources/views/kuis/partials/panel-settings.blade.php) | Form nama, KKM, acak soal/jawaban, feedback langsung, dan preview. |
| [soal-editor.blade.php](../resources/views/kuis/partials/soal-editor.blade.php) | Form pertanyaan, opsi A-F, gambar, poin, dan timer. |

### Flutter / mobile

| File | Tanggung jawab |
|---|---|
| [auth_service.dart](../../mobile-project-school/lib/services/auth_service.dart) | Login siswa dan penyimpanan token lokal. |
| [api_service.dart](../../mobile-project-school/lib/services/api_service.dart) | Base HTTP client: URL, JSON header, Bearer token, timeout, dan error API. |
| [app_config.dart](../../mobile-project-school/lib/config/app_config.dart) | Base URL API aplikasi. |
| [quiz_service.dart](../../mobile-project-school/lib/services/quiz_service.dart) | Memuat, submit, feedback, dan preview kuis. |
| [quiz.dart](../../mobile-project-school/lib/models/quiz.dart) | Membaca JSON menjadi model, menyimpan gambar opsi, batas jawaban, dan pengacakan. |
| [test_page.dart](../../mobile-project-school/lib/pages/test_page.dart#L112) | Daftar kuis terbit, pilihan coba lagi/preview, membuka layar kuis. |
| [modal_test_page.dart](../../mobile-project-school/lib/pages/modal_test_page.dart#L130) | Tampilan pengerjaan, pemilihan jawaban, timer, feedback, submit, hasil. |
| [offline_cache_service.dart](../../mobile-project-school/lib/services/offline_cache_service.dart) | Cache daftar/detail kuis dan antre submit ketika koneksi putus. |

## 3. Import penting: maksudnya apa?

### Laravel

- [KuisTikController.php](../app/Http/Controllers/KuisTikController.php): `StoreKuisRequest` dan `UpdateKuisRequest` memisahkan validasi create/update; model `KuisSettings` dan `KuisTik` untuk baca/tulis data; `Request` membaca input HTTP; `Auth` membaca guru yang login.
- [KelolaKuisController.php](../app/Http/Controllers/KelolaKuisController.php): model guru, kuis, materi, lampiran; `DB` untuk transaksi; `Storage` untuk file; `Log` mencatat kegagalan hapus file; `Str` membuat ID otomatis.
- [KuisApiController.php](../app/Http/Controllers/Api/KuisApiController.php): model kuis, soal, siswa/guru, riwayat, progres, lampiran; `Request` untuk token/query/body; `DB` untuk transaksi skor; `Storage` untuk mengirim gambar.
- [StoreKuisRequest.php](../app/Http/Requests/StoreKuisRequest.php): `FormRequest` menyediakan validasi otomatis; `Rule` membangun validasi unik per kuis/materi.
- [AttachmentController.php](../app/Http/Controllers/AttachmentController.php): `Request` untuk multipart upload; `Storage` untuk menyimpan/membaca file; model `Attachment`, `KuisTik`, dan `MateriBelajar`.

### Flutter

- [api_service.dart](../../mobile-project-school/lib/services/api_service.dart): `dart:async` untuk timeout; `dart:convert` untuk JSON; `dart:io` untuk error koneksi; package `http` untuk request; `AppConfig` untuk base URL; `AuthService` untuk menghapus sesi saat 401.
- [auth_service.dart](../../mobile-project-school/lib/services/auth_service.dart): `SharedPreferences` menyimpan token; `User` membaca data akun; `ApiService` melakukan login.
- [quiz_service.dart](../../mobile-project-school/lib/services/quiz_service.dart): model quiz untuk parsing hasil; `ApiService` untuk request; `AuthService` untuk token; `OfflineCacheService` untuk cache.
- [quiz.dart](../../mobile-project-school/lib/models/quiz.dart): `dart:math` untuk pengacakan; Flutter `Color` untuk tema; `CodeLine` untuk potongan kode yang dapat muncul pada pertanyaan.
- [modal_test_page.dart](../../mobile-project-school/lib/pages/modal_test_page.dart): `dart:async` untuk timer; Flutter untuk widget/state; model quiz dan service API; tema, kartu kode, dan overlay konfeti.
- [test_page.dart](../../mobile-project-school/lib/pages/test_page.dart): Flutter UI; model quiz; API/auth/cache service; kartu daftar/ringkasan; `ModalTestPage` untuk layar pengerjaan.

## 4. Alur web guru, method demi method

### A. Guru membuat kuis

Route `POST /kelola-kuis` menunjuk ke [KelolaKuisController::store](../app/Http/Controllers/KelolaKuisController.php#L52).

Urutan logikanya:

1. Ambil akun dari guard `guru`; jika tidak ada, request tidak boleh lanjut.
2. Validasi `nama_kuis`, `deskripsi`, dan `kkm`.
3. Isi `guru_id` dari akun login dan status awal `draft`.
4. Dalam transaksi database, buat ID sementara, simpan record, lalu ganti dengan ID tampilan otomatis seperti `KUIS-00012`.
5. Redirect ke halaman editor `/kuis/{settingsId}`.

Daftar kuis guru ditampilkan oleh [KelolaKuisController::index](../app/Http/Controllers/KelolaKuisController.php#L22). Penghapusan kuis dilakukan oleh `destroy` di file yang sama.

### B. Guru membuat atau mengedit soal

Editor visual ada di [soal-editor.blade.php](../resources/views/kuis/partials/soal-editor.blade.php). Tombol tipe yang tampil sekarang adalah pilihan ganda dan multi jawaban. Backend masih mengenali `essay` untuk data/dukungan lama.

Di [kuis-editor.js::handleSimpan](../public/js/pages/kuis-editor.js#L390):

1. Hentikan submit HTML biasa dengan `preventDefault()`.
2. Baca ID soal; ada ID berarti edit (`PUT`), kosong berarti soal baru (`POST`).
3. Kumpulkan opsi aktif: opsi dianggap aktif jika berisi teks **atau** gambar.
4. Pastikan ada kunci benar dan minimal dua pilihan aktif.
5. Untuk jawaban kunci: pakai teks opsi jika ada; untuk opsi gambar tanpa teks, pakai huruf `A`-`F`.
6. Susun JSON: `kuis_settings_id`, `tipe`, `pertanyaan`, `opsi_jawaban`, `kunci_jawaban`, `penjelasan_opsi`, `poin`, `waktu`.
7. Kirim ke `/api/kuis` atau `/api/kuis/{soalId}`.
8. Setelah record soal ada, unggah lampiran soal/gambar opsi.

Validasi server pada [StoreKuisRequest::rules](../app/Http/Requests/StoreKuisRequest.php#L15) memeriksa tipe, array opsi, kunci, poin, waktu, dan pertanyaan duplikat. `KuisTikController::store` di [baris 83](../app/Http/Controllers/KuisTikController.php#L83) lalu membuat ID soal/urutan jika belum diberikan. `update` di [baris 144](../app/Http/Controllers/KuisTikController.php#L144) memperbarui soal. Jika kuis sedang published, server menolak perubahan sampai kuis ditarik ke draft.

### C. Gambar opsi

Editor mengirim gambar lewat `uploadOpsiImages` di [kuis-editor.js](../public/js/pages/kuis-editor.js#L1087). File dikirim sebagai `files[]`; nama file dibuat seperti `opsi-C-<timestamp>.png`.

Endpoint [AttachmentController::storeSoal](../app/Http/Controllers/AttachmentController.php#L206) menyimpan lampiran dan mengaitkannya dengan soal. Saat API membuat opsi untuk siswa, [KuisApiController::formatSoal](../app/Http/Controllers/Api/KuisApiController.php#L684) mengembalikan teks dan URL gambar per huruf opsi.

### D. Pengaturan kuis

Form pengaturan ada di [panel-settings.blade.php](../resources/views/kuis/partials/panel-settings.blade.php). `saveSettings` di [kuis-editor.js](../public/js/pages/kuis-editor.js#L682) mengirim:

- `settings_id`, `nama_kuis`, `kkm`
- `acak_soal`, `acak_jawaban`
- `feedback_langsung`: siswa tahu benar/salah setelah menjawab.
- `tampilkan_pembahasan`: siswa dapat melihat preview setelah selesai.

API-nya [KuisTikController::updateSettings](../app/Http/Controllers/KuisTikController.php#L188). Model [KuisSettings](../app/Models/KuisSettings.php#L10) menyimpan flag sebagai boolean. Pengaturan tidak bisa diubah ketika status published.

### E. Publish

`publishKuis` di [kuis-editor.js](../public/js/pages/kuis-editor.js#L805) mengirim `POST /api/kuis/publish/{settingsId}`. [KuisTikController::publish](../app/Http/Controllers/KuisTikController.php#L226) memeriksa:

1. Harus ada minimal satu soal.
2. Total poin seluruh soal harus **lebih besar** dari KKM.
3. Jika lolos, status diubah menjadi `published`.

Unpublish memakai `POST /api/kuis/unpublish/{settingsId}` dan [KuisTikController::unpublish](../app/Http/Controllers/KuisTikController.php#L259).

## 5. Alur mobile dan penilaian

### A. Login dan request HTTP

[AuthService::loginWithApi](../../mobile-project-school/lib/services/auth_service.dart) memanggil `/student/auth/login`, membaca token dari respons, lalu menyimpan token dan profil ke `SharedPreferences`.

Di [ApiService](../../mobile-project-school/lib/services/api_service.dart):

1. `_endpointUri` menggabungkan base URL dan path.
2. `_buildHeaders` selalu mengirim JSON; jika ada token, ditambahkan `Authorization: Bearer ...`.
3. `get`, `post`, dan `put` menjalankan request dengan timeout.
4. `_handleResponse` mengubah respons HTTP error menjadi `ApiException`; status 401 mengarahkan siswa kembali ke login.

Base URL default di [AppConfig](../../mobile-project-school/lib/config/app_config.dart) adalah `https://debugtik.my.id/api`. Untuk server lain, aplikasi bisa dibangun dengan `--dart-define=API_BASE_URL=...`.

### B. Daftar dan detail kuis

[TestPage::_loadQuizzes](../../mobile-project-school/lib/pages/test_page.dart#L112) memanggil `GET /kuis/daftar`, mem-parsing data kartu, dan menyimpan cache.

Ketika kartu dibuka, `_openQuiz` di [test_page.dart](../../mobile-project-school/lib/pages/test_page.dart#L163) memanggil `QuizService.getQuiz`. Jika sudah pernah mengerjakan, siswa bisa mencoba lagi atau melihat preview jika diizinkan.

`QuizService.getQuiz` di [quiz_service.dart](../../mobile-project-school/lib/services/quiz_service.dart#L32) mengambil `GET /kuis/{identifier}` dan mem-parsing data. [QuizQuestion.fromJson](../../mobile-project-school/lib/models/quiz.dart#L67) membaca teks, gambar soal, gambar opsi, tipe, waktu, dan jumlah jawaban benar; kunci jawaban sengaja tidak diberikan ke siswa saat mengerjakan.

`questionsForAttempt` di [quiz.dart](../../mobile-project-school/lib/models/quiz.dart#L204) mengacak soal/opsi jika pengaturan aktif, sambil menjaga hubungan gambar dan indeks asli.

### C. Memilih, mengonfirmasi, dan submit

Di [ModalTestPage::_selectOption](../../mobile-project-school/lib/pages/modal_test_page.dart#L130), aplikasi menyimpan indeks pilihan yang disentuh. Untuk multi jawaban, jumlah yang dapat dipilih dibatasi sesuai `jumlah_jawaban_benar`.

`_recordSelectedOptions` di [modal_test_page.dart](../../mobile-project-school/lib/pages/modal_test_page.dart#L158):

- Mengirim teks opsi jika pilihan punya teks.
- Mengirim huruf asli (`A`-`F`) jika opsi hanya gambar.
- Memakai indeks asli walaupun pilihan diacak.

`_confirmAnswer` di [modal_test_page.dart](../../mobile-project-school/lib/pages/modal_test_page.dart#L187) menyimpan jawaban; jika feedback langsung aktif, ia memanggil API feedback. `_submitJawaban` di [baris 310](../../mobile-project-school/lib/pages/modal_test_page.dart#L310) mengirim seluruh jawaban lewat `QuizService.submitQuiz`.

### D. API menilai dan menyimpan

Route mobile berada di [routes/api.php](../routes/api.php#L67) di bawah middleware `api.auth`.

- `daftar` hanya mengembalikan kuis published.
- `show` hanya mengambil detail kuis published dan tidak membocorkan kunci jawaban.
- `feedback` menilai satu jawaban saat itu juga, hanya jika `feedback_langsung` aktif.
- `submit` menilai semua soal, menghitung poin, menyimpan percobaan, dan memperbarui progres.
- `review` mengembalikan detail percobaan pertama jika `tampilkan_pembahasan` aktif.

Di [KuisApiController::submit](../app/Http/Controllers/Api/KuisApiController.php#L392), server membaca jawaban per `id_soal`, memanggil `evaluateAnswer`, menjumlahkan poin, lalu menulis riwayat/progres. `evaluateAnswer` di [baris 558](../app/Http/Controllers/Api/KuisApiController.php#L558) membandingkan jawaban. Perbaikan opsi gambar membuatnya memakai daftar opsi lengkap dari `optionsForQuestion`, termasuk slot gambar yang sebelumnya tidak ada di array teks.

Untuk multi jawaban, kumpulan jawaban siswa harus sama persis dengan kunci setelah dinormalisasi. Tidak ada nilai parsial untuk pilihan yang kurang/berlebih.

**Nilai percobaan pertama tetap resmi.** Pada percobaan ulang `nilai_percobaan` adalah skor percobaan saat ini, sedangkan `nilai_akhir`/preview resmi tetap memakai percobaan pertama. Riwayat lama tidak otomatis dihitung ulang setelah perubahan kode.

## 6. API Postman: siswa/mobile

### Persiapan

Di Postman buat environment:

```text
apiRoot = https://debugtik.my.id/api
token   = (diisi setelah login)
idKuis  = KUIS-00012
```

Pakai server lokal/demo jika tersedia. Jangan melakukan submit ke akun/kuis sungguhan: request submit menyimpan riwayat dan percobaan pertama bisa menjadi nilai resmi.

Semua endpoint berikut (kecuali login dan gambar) membutuhkan:

```text
Accept: application/json
Content-Type: application/json
Authorization: Bearer {{token}}
```

### 1) Login siswa

`POST {{apiRoot}}/student/auth/login` — Body, pilih **raw → JSON**:

```json
{
  "email": "siswa-demo@example.com",
  "password": "password-demo"
}
```

Ambil `data.token` dari respons dan simpan ke environment `token`. Route login ada di [routes/api.php](../routes/api.php#L39); implementasinya [StudentAuthController::login](../app/Http/Controllers/Api/StudentAuthController.php#L64).

### 2) Daftar kuis yang bisa dikerjakan

`GET {{apiRoot}}/kuis/daftar`

Hasilnya hanya kuis dengan status `published`. Jika belum muncul, periksa status dan ID kuis di portal guru.

### 3) Ambil detail soal

`GET {{apiRoot}}/kuis/{{idKuis}}`

Gunakan `id_kuis` seperti `KUIS-00012` agar identifier tidak ambigu. Respons berisi `soal`, opsi/gambar, poin, waktu, KKM, dan flag pengaturan. Kunci jawaban tidak disertakan.

### 4) Feedback satu soal saat mengerjakan (opsional)

`POST {{apiRoot}}/kuis/{{idKuis}}/feedback`

```json
{
  "id_soal": 123,
  "jawaban": ["C"]
}
```

Untuk multi jawaban: `"jawaban": ["A", "C"]`. Ini hanya berfungsi jika guru mengaktifkan `feedback_langsung`; kalau tidak, server mengembalikan 403.

### 5) Submit hasil kuis

`POST {{apiRoot}}/kuis/{{idKuis}}/submit`

```json
{
  "jawaban": [
    { "id_soal": 123, "jawaban": ["C"] },
    { "id_soal": 124, "jawaban": ["A", "C"] }
  ]
}
```

Isi `id_soal` dari detail kuis. Opsi gambar tanpa teks dikirim sebagai huruf pilihannya, misalnya `C`. Sebaiknya sertakan satu entry untuk setiap soal; soal tanpa jawaban dihitung tidak benar.

Respons penting:

- `nilai_percobaan`: nilai submit saat ini.
- `nilai_akhir`: nilai resmi percobaan pertama.
- `percobaan_ke`: nomor percobaan.
- `hasil_per_soal`: detail hasil jika pembahasan diaktifkan.

### 6) Preview percobaan pertama

`GET {{apiRoot}}/kuis/{{idKuis}}/review`

Perlu percobaan tersimpan dan `tampilkan_pembahasan=true`. Jika guru mematikan pembahasan, server mengembalikan 403; jika belum ada percobaan pertama, preview belum tersedia.

### 7) Rekap dan gambar

- `GET {{apiRoot}}/kuis/rekap` — ringkasan skor siswa; bisa memakai `?guru_id=ID_GURU`.
- `GET {{apiRoot}}/kuis/gambar/{{attachmentId}}` — ambil file gambar. Route gambar berada di luar grup Bearer `api.auth`, tetapi controller hanya melayani gambar kuis yang published.

## 7. API Postman: guru/web

**Penting:** endpoint editor di bawah path `/api/kuis` didefinisikan di `routes/web.php`, jadi memakai **cookie sesi guru dan CSRF**, bukan token Bearer mobile. Kelompok route dimulai di [routes/web.php](../routes/web.php#L41).

### Siapkan sesi guru Postman

1. `GET {{host}}/login`; simpan cookie dari Postman dan ambil CSRF dari meta tag/field `_token`.
2. `POST {{host}}/login` dengan form fields `email`, `password`, `_token`.
3. Pertahankan cookie sesi; untuk request POST/PUT/DELETE kirim header `X-CSRF-TOKEN: {{csrfToken}}`.

Login web memakai sesi. Token dari `/api/guru/auth/login` tidak menggantikan sesi untuk route editor yang dijaga middleware `auth:guru`.

### Buat kuis dan atur

- `POST {{host}}/kelola-kuis` — form fields `nama_kuis`, `kkm`, opsional `deskripsi`; respons berupa redirect ke editor.
- `POST {{host}}/api/kuis/settings` — Body JSON:

```json
{
  "settings_id": 12,
  "nama_kuis": "Kuis HTML Dasar",
  "kkm": 70,
  "acak_soal": true,
  "acak_jawaban": true,
  "feedback_langsung": false,
  "tampilkan_pembahasan": true
}
```

### Tambah soal

`POST {{host}}/api/kuis` — Body JSON:

```json
{
  "kuis_settings_id": 12,
  "tipe": "multiple_answer",
  "pertanyaan": "Pilih jawaban yang benar",
  "opsi_jawaban": ["Pilihan A", "Pilihan B", ""],
  "kunci_jawaban": ["C"],
  "penjelasan_opsi": ["", "", "Jawaban bergambar"],
  "poin": 25,
  "waktu": 30
}
```
shared prefrences itu untuk penyimpanan token api dan 
Untuk soal gambar, buat opsi kosong pada indeks yang benar lalu upload file dengan nama `opsi-C-contoh.png`. Upload menggunakan `POST {{host}}/api/attachment/soal/{{soalId}}`, Body **form-data**, key file `files[]`. Gambar pertanyaan memakai nama file biasa yang tidak diawali `opsi-A-` sampai `opsi-F-`.

### Lihat, ubah, hapus, publish

| Method | URL | Kegunaan |
|---|---|---|
| GET | `/api/kuis?kuis_settings_id={{settingsId}}` | Daftar soal untuk editor. |
| GET | `/api/kuis/check-id?id_soal={{idSoal}}` | Cek ID soal duplikat. |
| PUT | `/api/kuis/{{soalId}}` | Perbarui soal. |
| DELETE | `/api/kuis/{{soalId}}` | Hapus soal. |
| POST | `/api/kuis/publish/{{settingsId}}` | Terbitkan kuis; perlu minimal satu soal dan total poin > KKM. |
| POST | `/api/kuis/unpublish/{{settingsId}}` | Tarik kuis ke draft. |

Jika kuis masih published, perubahan soal/pengaturan akan ditolak (409). Tarik ke draft lebih dulu. Publish gagal (422) bila belum ada soal atau total poin tidak melebihi KKM.

## 8. Urutan demo yang disarankan

1. Tunjukkan kuis di portal guru dan jelaskan status `draft`.
2. Buka pengaturan: KKM, acak soal/jawaban, feedback langsung, preview.
3. Buat soal pilihan ganda dan multi jawaban; tunjukkan kunci jawaban serta gambar opsi.
4. Jelaskan aturan publish: jumlah poin harus melebihi KKM.
5. Publish, lalu di Postman login sebagai siswa dan panggil `/kuis/daftar`.
6. Ambil detail kuis, tunjukkan respons gambar dan jumlah jawaban benar tanpa membocorkan kunci.
7. Submit jawaban demo; tunjukkan `nilai_percobaan`, `nilai_akhir`, dan preview bila aktif.
8. Di mobile, tunjukkan pemilihan jawaban, batas multi jawaban, timer, hasil, coba lagi, dan preview.

## 9. Tes regresi yang terkait

- [test_image_only_answer_option_is_scored_correctly](../tests/Feature/StudentIntegrationTest.php#L865) memastikan opsi gambar yang hanya berupa gambar mendapat nilai benar.
- [test_multiple_answer_count_and_images_are_available_in_attempt_review](../tests/Feature/StudentIntegrationTest.php#L787) memastikan jumlah jawaban dan gambar masuk ke detail/preview.

