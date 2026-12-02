<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kuis_settings', function (Blueprint $table) {
            $table->boolean('feedback_langsung')->default(false)->after('acak_jawaban');
            $table->boolean('tampilkan_pembahasan')->default(false)->after('feedback_langsung');
        });

        Schema::table('riwayat_nilai', function (Blueprint $table) {
            $table->json('jawaban_detail')->nullable()->after('percobaan_ke');
        });
    }

    public function down(): void
    {
        Schema::table('riwayat_nilai', function (Blueprint $table) {
            $table->dropColumn('jawaban_detail');
        });

        Schema::table('kuis_settings', function (Blueprint $table) {
            $table->dropColumn(['feedback_langsung', 'tampilkan_pembahasan']);
        });
    }
};
