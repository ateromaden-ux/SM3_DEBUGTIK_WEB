<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('progres_baca', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id'); // morph/generic user id (students/users)
            $table->string('user_type')->default('App\\Models\\Student');
            $table->unsignedBigInteger('materi_id');
            $table->unsignedBigInteger('attachment_id');
            $table->unsignedInteger('halaman_terakhir')->default(1);
            $table->unsignedInteger('total_halaman')->default(1);
            $table->boolean('selesai')->default(false);
            $table->timestamp('terakhir_dibaca')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'user_type', 'attachment_id'], 'user_attachment_progres_unique');
            $table->index(['user_id', 'user_type', 'materi_id']);
            $table->foreign('materi_id')->references('id')->on('materi_belajar')->cascadeOnDelete();
            $table->foreign('attachment_id')->references('id')->on('attachments')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('progres_baca');
    }
};
