<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_nilai', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('materi_id')->constrained('materi_belajar')->onDelete('cascade');
            $table->enum('jenis', ['kuis', 'lab'])->default('kuis');
            $table->unsignedTinyInteger('nilai');
            $table->unsignedSmallInteger('percobaan_ke');
            $table->timestamps();

            $table->index(['user_id', 'materi_id', 'jenis']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_nilai');
    }
};
