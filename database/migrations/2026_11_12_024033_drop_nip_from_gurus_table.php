<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gurus', function (Blueprint $table) {
            if (Schema::hasColumn('gurus', 'nip')) {
                // Drop unique index first if in SQLite/MySQL to prevent index error
                try {
                    $table->dropUnique(['nip']);
                } catch (\Throwable $e) {}

                $table->dropColumn('nip');
            }
        });
    }

    public function down(): void
    {
        Schema::table('gurus', function (Blueprint $table) {
            $table->string('nip')->nullable()->unique();
        });
    }
};
