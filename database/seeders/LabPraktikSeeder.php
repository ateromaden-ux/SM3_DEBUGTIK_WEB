<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\LabPraktik;
use App\Models\MateriBelajar;

class LabPraktikSeeder extends Seeder
{
    public function run(): void
    {
        $labs = [
            [
                'keyword' => 'html',
                'id_lab'  => 'LAB-HTML-001',
                'deskripsi_kasus' => 'Perbaiki bug pada kode HTML berikut: tag heading tidak ditutup dengan benar dan tag paragraf salah penulisannya. Pastikan semua tag buka dan tutup sudah sesuai.',
                'kode_soal_awal'  => "<h1>Judul Halaman\n<p>Paragraf pertama yang belum ditutup\n</p>\n<p>Paragraf kedua</p>",
                'solusi_fix'      => "<h1>Judul Halaman</h1>\n<p>Paragraf pertama yang belum ditutup</p>\n<p>Paragraf kedua</p>",
                'tingkat_kesulitan' => 'mudah',
                'poin_max' => 100,
            ],
            [
                'keyword' => 'css',
                'id_lab'  => 'LAB-CSS-001',
                'deskripsi_kasus' => 'Perbaiki typo pada kode CSS berikut: properti color salah diketik sebagai "collor" dan font-size ditulis "font-siz". Perbaiki keduanya.',
                'kode_soal_awal'  => "h1 {\n  collor: red;\n  font-siz: 24px;\n}",
                'solusi_fix'      => "h1 {\n  color: red;\n  font-size: 24px;\n}",
                'tingkat_kesulitan' => 'mudah',
                'poin_max' => 100,
            ],
            [
                'keyword' => 'js',
                'id_lab'  => 'LAB-JS-001',
                'deskripsi_kasus' => 'Perbaiki sintaks JavaScript berikut: fungsi alert tidak ditutup dengan tanda kurung penutup dan titik koma yang benar.',
                'kode_soal_awal'  => 'alert("Halo Siswa"',
                'solusi_fix'      => 'alert("Halo Siswa");',
                'tingkat_kesulitan' => 'mudah',
                'poin_max' => 100,
            ],
        ];

        foreach ($labs as $labData) {
            // Cari materi yang kategorinya sesuai
            $materi = MateriBelajar::where('kategori', 'like', '%' . $labData['keyword'] . '%')
                ->where('published', true)
                ->first();

            if (!$materi) {
                $this->command->warn("Materi untuk keyword '{$labData['keyword']}' tidak ditemukan, skip.");
                continue;
            }

            // Hindari duplikat
            LabPraktik::updateOrCreate(
                ['id_lab' => $labData['id_lab']],
                [
                    'materi_id'         => $materi->id,
                    'deskripsi_kasus'   => $labData['deskripsi_kasus'],
                    'kode_soal_awal'    => $labData['kode_soal_awal'],
                    'solusi_fix'        => $labData['solusi_fix'],
                    'tingkat_kesulitan' => $labData['tingkat_kesulitan'],
                    'poin_max'          => $labData['poin_max'],
                    'test_cases'        => null,
                ]
            );

            $this->command->info("Lab {$labData['id_lab']} → materi '{$materi->judul}' seeder OK.");
        }
    }
}

