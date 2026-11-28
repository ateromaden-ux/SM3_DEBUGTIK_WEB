<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('riwayat_nilai', function (Blueprint $table) {
            $table->unsignedInteger('total_soal')->nullable()->after('kuis_settings_id');
        });

        DB::table('kuis_settings')->orderBy('id')->get(['id', 'materi_id'])->each(function ($settings) {
            $jumlahSoal = DB::table('kuis_tik')
                ->where(function ($query) use ($settings) {
                    $query->where('kuis_settings_id', $settings->id);
                    if ($settings->materi_id) {
                        $query->orWhere(function ($legacyQuery) use ($settings) {
                            $legacyQuery->where('materi_id', $settings->materi_id)
                                ->whereNull('kuis_settings_id');
                        });
                    }
                })
                ->count();

            DB::table('riwayat_nilai')
                ->where('kuis_settings_id', $settings->id)
                ->where('jenis', 'kuis')
                ->whereNull('total_soal')
                ->update(['total_soal' => $jumlahSoal]);
        });
    }

    public function down(): void
    {
        Schema::table('riwayat_nilai', function (Blueprint $table) {
            $table->dropColumn('total_soal');
        });
    }
};
