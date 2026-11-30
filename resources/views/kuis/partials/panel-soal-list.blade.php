{{--
    Panel Kiri — Daftar Soal + footer total poin.
    Variabel: $settings, $soalList
--}}

{{-- Header daftar soal --}}
<div data-soal-list-header class="flex items-center justify-between px-space-md py-space-sm border-b border-outline-variant/20 flex-shrink-0">
    <span class="font-title-sm text-title-sm font-bold text-on-surface">Daftar Soal</span>
    <button type="button" id="btn-soal-baru" data-add-soal onclick="newSoal()"
        class="inline-flex min-h-11 items-center justify-center gap-1 rounded-lg bg-primary px-3 text-on-primary font-body-sm text-body-sm font-semibold transition-colors hover:bg-secondary focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary disabled:cursor-not-allowed disabled:opacity-50"
        aria-label="Tambah soal">
        <span class="material-symbols-outlined text-[18px]">add</span>
        <span>Tambah Soal</span>
    </button>
</div>

{{-- Alert: kuis sudah published --}}
@if($settings)
<div id="published-alert"
    class="mx-space-sm mt-space-sm flex-shrink-0 {{ $settings->isPublished() ? '' : 'hidden' }}">
    <div class="flex items-start gap-space-xs p-space-sm rounded-xl bg-error/10 border border-error/20">
        <span class="material-symbols-outlined text-error text-[18px] flex-shrink-0 mt-0.5">lock</span>
        <div class="flex flex-col gap-space-2xs">
            <span class="font-body-sm text-body-sm text-error font-semibold">Kuis sedang aktif</span>
            <span class="font-label-badge text-label-badge text-error/80">Soal terkunci saat kuis dipublish. Gunakan tombol di header untuk menariknya ke Draft.</span>
        </div>
    </div>
</div>
@endif

{{-- List soal --}}
<div class="flex-1 overflow-y-auto p-space-sm flex flex-col gap-space-xs" id="soal-list">
    @if(!$settings)
        <div class="flex flex-col items-center justify-center py-10 gap-space-sm text-center px-space-md">
            <span class="material-symbols-outlined text-outline text-[32px]">settings</span>
            <span class="font-body-sm text-body-sm text-outline">Isi pengaturan kuis di atas terlebih dahulu sebelum menambah soal.</span>
        </div>
    @else
        @forelse($soalList as $soal)
            @php
                $tipeBadgeColor = match($soal->tipe) {
                    'multiple_answer' => 'bg-secondary/10 text-secondary',
                    'essay'           => 'bg-tertiary/10 text-tertiary',
                    default           => 'bg-primary/10 text-primary',
                };
                $tipeLabel = match($soal->tipe) {
                    'multiple_answer' => 'Multi',
                    'essay'           => 'Essay',
                    default           => 'PG',
                };
            @endphp
            <div class="soal-item rounded-xl p-space-sm bg-surface-container-low hover:bg-surface-container cursor-pointer transition-colors border-2 border-transparent"
                 data-id="{{ $soal->id }}"
                 onclick="loadSoalToForm({{ $soal->id }})">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-space-xs flex-shrink-0">
                        <span class="w-6 h-6 rounded-md bg-surface-container-high flex items-center justify-center font-code-inline text-code-inline font-bold text-on-surface-variant">{{ $loop->iteration }}</span>
                        <span class="px-1.5 py-0.5 rounded-md {{ $tipeBadgeColor }} font-label-badge text-label-badge font-bold">{{ $tipeLabel }}</span>
                    </div>
                    <button onclick="event.stopPropagation(); deleteSoal({{ $soal->id }}, this)"
                        class="w-6 h-6 rounded-lg flex items-center justify-center text-on-surface-variant hover:bg-error-container hover:text-error transition-colors flex-shrink-0">
                        <span class="material-symbols-outlined text-[14px]">delete</span>
                    </button>
                </div>
                <p class="font-body-sm text-body-sm text-on-surface mt-space-xs line-clamp-2">{{ $soal->pertanyaan }}</p>
                <div class="flex items-center justify-between mt-space-xs">
                    <span class="font-code-inline text-code-inline text-outline">{{ $soal->id_soal }}</span>
                    <div class="flex items-center gap-space-md">
                        <span class="font-label-badge text-label-badge text-on-surface-variant flex items-center gap-space-2xs">
                            <span class="material-symbols-outlined text-[12px]">timer</span>
                            {{ $soal->waktu > 0 ? $soal->waktu . 's' : 'Nonaktif' }}
                        </span>
                        <span class="font-label-badge text-label-badge text-on-surface-variant">{{ $soal->poin }} poin</span>
                    </div>
                </div>
            </div>
        @empty
            <div id="empty-state" class="flex flex-col items-center justify-center py-12 gap-space-sm text-center">
                <span class="material-symbols-outlined text-outline text-[40px]">quiz</span>
                <span class="font-body-sm text-body-sm text-outline">Belum ada soal.<br>Klik "Soal Baru" untuk mulai.</span>
            </div>
        @endforelse
    @endif
</div>

{{-- Footer: total poin --}}
<div class="flex-shrink-0 px-space-md py-space-sm border-t border-outline-variant/20 bg-surface-container-low">
    <div class="flex items-center justify-between">
        <span class="font-body-sm text-body-sm text-on-surface-variant">Total poin</span>
        <span class="font-code-inline text-code-inline font-bold text-on-surface" id="total-poin">{{ $soalList->sum('poin') }}</span>
    </div>
</div>
