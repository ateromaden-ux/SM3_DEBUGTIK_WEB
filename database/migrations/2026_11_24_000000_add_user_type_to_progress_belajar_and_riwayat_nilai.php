<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Modifikasi tabel progress_belajar
        Schema::table('progress_belajar', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            // Drop unique index lama ['user_id', 'materi_id']
            $table->dropUnique(['user_id', 'materi_id']);

            $table->string('user_type')->default('App\\Models\\Student')->after('user_id');
            $table->unique(['user_id', 'user_type', 'materi_id'], 'pb_user_materi_unique');
            $table->index(['user_id', 'user_type'], 'pb_user_type_index');
        });

        // Set record lama ke App\Models\User
        DB::table('progress_belajar')->update(['user_type' => 'App\\Models\\User']);

        // 2. Modifikasi tabel riwayat_nilai
        Schema::table('riwayat_nilai', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->string('user_type')->default('App\\Models\\Student')->after('user_id');
            $table->index(['user_id', 'user_type', 'materi_id', 'jenis'], 'rn_user_materi_jenis_index');
        });

        // Set record lama ke App\Models\User
        DB::table('riwayat_nilai')->update(['user_type' => 'App\\Models\\User']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // 1. Rollback riwayat_nilai
        Schema::table('riwayat_nilai', function (Blueprint $table) {
            $table->dropIndex('rn_user_materi_jenis_index');
            $table->dropColumn('user_type');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        // 2. Rollback progress_belajar
        Schema::table('progress_belajar', function (Blueprint $table) {
            $table->dropUnique('pb_user_materi_unique');
            $table->dropIndex('pb_user_type_index');
            $table->dropColumn('user_type');
            $table->unique(['user_id', 'materi_id']);
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }
};
