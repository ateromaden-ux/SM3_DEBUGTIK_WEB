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
            $table->foreignId('kuis_settings_id')
                ->nullable()
                ->after('materi_id')
                ->constrained('kuis_settings')
                ->nullOnDelete();
            $table->index(
                ['user_id', 'user_type', 'kuis_settings_id', 'jenis'],
                'rn_user_quiz_index'
            );
        });

        $settingsByMateri = DB::table('kuis_settings')
            ->whereNotNull('materi_id')
            ->get(['id', 'materi_id'])
            ->groupBy('materi_id')
            ->filter(fn ($settings) => $settings->count() === 1)
            ->map(fn ($settings) => $settings->first()->id);

        foreach ($settingsByMateri as $materiId => $settingsId) {
            DB::table('riwayat_nilai')
                ->where('materi_id', $materiId)
                ->where('jenis', 'kuis')
                ->whereNull('kuis_settings_id')
                ->update(['kuis_settings_id' => $settingsId]);
        }
    }

    public function down(): void
    {
        Schema::table('riwayat_nilai', function (Blueprint $table) {
            $table->dropIndex('rn_user_quiz_index');
            $table->dropForeign(['kuis_settings_id']);
            $table->dropColumn('kuis_settings_id');
        });
    }
};
