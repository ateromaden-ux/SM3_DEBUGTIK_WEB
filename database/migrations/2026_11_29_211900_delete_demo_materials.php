<?php

use App\Models\KuisTik;
use App\Models\MateriBelajar;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    private const DEMO_MATERIAL_CODES = [
        'MAT-HTML-01',
        'MAT-CSS-02',
        'MAT-JS-03',
    ];

    public function up(): void
    {
        $materialIds = DB::table('materi_belajar')
            ->whereIn('id_materi', self::DEMO_MATERIAL_CODES)
            ->pluck('id');

        if ($materialIds->isEmpty()) {
            return;
        }

        $quizIds = DB::table('kuis_tik')
            ->whereIn('materi_id', $materialIds)
            ->pluck('id');

        $attachments = DB::table('attachments')
            ->where(function ($query) use ($materialIds, $quizIds) {
                $query->where(function ($query) use ($materialIds) {
                    $query->where('attachable_type', MateriBelajar::class)
                        ->whereIn('attachable_id', $materialIds);
                });

                if ($quizIds->isNotEmpty()) {
                    $query->orWhere(function ($query) use ($quizIds) {
                        $query->where('attachable_type', KuisTik::class)
                            ->whereIn('attachable_id', $quizIds);
                    });
                }
            })
            ->get(['disk', 'path']);

        foreach ($attachments as $attachment) {
            if (! Storage::disk($attachment->disk)->delete($attachment->path)) {
                throw new RuntimeException(
                    "Could not delete demo attachment [{$attachment->path}]."
                );
            }
        }

        DB::transaction(function () use ($materialIds, $quizIds) {
            DB::table('attachments')
                ->where(function ($query) use ($materialIds, $quizIds) {
                    $query->where(function ($query) use ($materialIds) {
                        $query->where('attachable_type', MateriBelajar::class)
                            ->whereIn('attachable_id', $materialIds);
                    });

                    if ($quizIds->isNotEmpty()) {
                        $query->orWhere(function ($query) use ($quizIds) {
                            $query->where('attachable_type', KuisTik::class)
                                ->whereIn('attachable_id', $quizIds);
                        });
                    }
                })
                ->delete();

            DB::table('materi_belajar')
                ->whereIn('id', $materialIds)
                ->delete();
        });
    }

    public function down(): void
    {
        throw new RuntimeException(
            'This migration permanently deletes demo materials and cannot be reversed.'
        );
    }
};
