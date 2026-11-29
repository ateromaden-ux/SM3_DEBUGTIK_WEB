<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Attachment extends Model
{
    protected $table = 'attachments';

    protected $fillable = [
        'attachable_type',
        'attachable_id',
        'nama_file',
        'path',
        'mime_type',
        'ukuran',
        'disk',
        'boleh_unduh',
    ];

    protected $casts = [
        'boleh_unduh' => 'boolean',
        'ukuran' => 'integer',
    ];

    // ─── Relasi polymorphic ───────────────────────────────────────────────────

    public function attachable()
    {
        return $this->morphTo();
    }

    // ─── Accessors ────────────────────────────────────────────────────────────

    /** URL publik file. */
    public function getUrlAttribute(): string
    {
        return Storage::disk($this->disk)->url($this->path);
    }

    /** Ukuran file dalam format readable (KB/MB). */
    public function getUkuranReadableAttribute(): string
    {
        $bytes = $this->ukuran;
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1).' MB';
        }

        return round($bytes / 1024, 1).' KB';
    }

    /** Icon Material Symbols sesuai tipe file. */
    public function getIconAttribute(): string
    {
        if ($this->isImage()) {
            return 'image';
        }
        if ($this->isPdf()) {
            return 'picture_as_pdf';
        }

        return 'description';
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    public function isImage(): bool
    {
        return str_starts_with(strtolower((string) $this->mime_type), 'image/');
    }

    public function isPreviewableImage(): bool
    {
        return \in_array(strtolower((string) $this->mime_type), [
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
        ], true);
    }

    public function isPdf(): bool
    {
        return strtolower((string) $this->mime_type) === 'application/pdf';
    }

    public function isDocx(): bool
    {
        return strtolower(pathinfo($this->nama_file, PATHINFO_EXTENSION)) === 'docx'
            && \in_array(strtolower((string) $this->mime_type), [
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/zip',
                'application/octet-stream',
            ], true);
    }

    public function canPreviewInBrowser(): bool
    {
        return $this->isPdf() || $this->isPreviewableImage() || $this->isDocx();
    }
}
