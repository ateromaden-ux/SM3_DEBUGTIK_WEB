<?php

use App\Models\Guru;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('gurus')->update([
            'sekolah' => Guru::FIXED_SCHOOL,
            'mata_pelajaran' => Guru::FIXED_SUBJECT,
        ]);
    }

    public function down(): void
    {
        // Previous profile values are intentionally replaced by the fixed institution values.
    }
};
