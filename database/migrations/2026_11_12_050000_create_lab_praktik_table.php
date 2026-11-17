<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lab_praktik', function (Blueprint $table) {
            $table->id();
            $table->string('id_lab')->unique();
            $table->foreignId('materi_id')->constrained('materi_belajar')->onDelete('cascade');
            $table->text('deskripsi_kasus');
            $table->longText('kode_soal_awal');
            $table->longText('solusi_fix');
            $table->string('tingkat_kesulitan')->default('mudah');
            $table->unsignedInteger('poin_max')->default(100);
            $table->json('test_cases')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lab_praktik');
    }
};

