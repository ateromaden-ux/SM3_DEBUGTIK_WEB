<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('progress_belajar', function (Blueprint $table) {
            if (! Schema::hasColumn('progress_belajar', 'status_lab')) {
                $table->string('status_lab')->nullable()->default('belum_mulai')->after('nilai_lab');
            }
        });
    }

    public function down(): void
    {
        Schema::table('progress_belajar', function (Blueprint $table) {
            if (Schema::hasColumn('progress_belajar', 'status_lab')) {
                $table->dropColumn('status_lab');
            }
        });
    }
};

