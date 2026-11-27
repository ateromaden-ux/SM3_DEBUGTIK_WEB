{{--
    Tab: Rekap Nilai
    Variabel: $progressSiswa
--}}
<div id="view-rekap" class="view-section hidden">

    <div class="mb-space-lg">
        <h1 class="font-headline-lg text-headline-lg font-bold text-on-surface">Rekap Nilai Kuis</h1>
        <p class="font-body-sm text-body-sm text-on-surface-variant mt-space-2xs">
            Daftar siswa yang telah menyelesaikan kuis beserta nilai dan status kelulusan.
        </p>
    </div>

    <div class="bg-surface-container-lowest rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto w-full">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="text-on-surface-variant font-body-sm text-body-sm font-medium border-b border-outline-variant/20">
                        <th class="py-space-md px-space-lg">Siswa</th>
                        <th class="py-space-md px-space-md">Kuis</th>
                        <th class="py-space-md px-space-md text-right">Nilai Kuis</th>
                        <th class="py-space-md px-space-lg">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/10 text-on-surface font-body-md text-body-md">
                    @forelse($progressSiswa as $progress)
                    <tr class="hover:bg-surface-container-low/60 transition-colors">
                        <td class="py-space-md px-space-lg">
                            <div class="flex flex-col">
                                <span class="font-semibold">{{ $progress->user->name ?? 'Siswa' }}</span>
                                <span class="font-body-sm text-body-sm text-outline">
                                    {{ $progress->user->kelas ?? '-' }} · SIS-{{ str_pad($progress->user_id, 4, '0', STR_PAD_LEFT) }}
                                </span>
                            </div>
                        </td>
                        <td class="py-space-md px-space-md font-body-sm text-body-sm text-on-surface-variant">
                            {{ $progress->materi->kuisSettings->nama_kuis ?? $progress->materi->judul ?? 'Kuis Mandiri' }}
                        </td>
                        <td class="py-space-md px-space-md text-right font-code-inline text-code-inline font-bold">
                            <span class="{{ ($progress->status_selesai) ? 'text-tertiary' : 'text-error' }}">
                                {{ $progress->nilai_kuis }}
                            </span>
                        </td>
                        <td class="py-space-md px-space-lg">
                            @if($progress->status_selesai)
                                <span class="inline-flex items-center gap-1 px-space-xs py-1 rounded-full bg-tertiary/10 text-tertiary font-label-badge text-label-badge font-bold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-tertiary"></span> Lulus
                                </span>
                            @elseif($progress->status === 'selesai')
                                <span class="inline-flex items-center gap-1 px-space-xs py-1 rounded-full bg-error-container text-error font-label-badge text-label-badge font-bold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-error"></span> Belum lulus
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-space-xs py-1 rounded-full bg-surface-container-high text-on-surface-variant font-label-badge text-label-badge font-bold">
                                    Berjalan
                                </span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="py-space-xl px-space-lg text-center font-body-sm text-body-sm text-outline">
                            Belum ada siswa yang menyelesaikan kuis.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Grafik Perkembangan Nilai -->
    <div class="mt-space-xl bg-surface-container-lowest p-space-lg rounded-xl border border-outline-variant/20 shadow-sm">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-space-md mb-space-lg">
            <div>
                <h2 class="font-headline-md text-headline-md font-bold text-on-surface">Grafik Perkembangan Nilai</h2>
                <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">
                    Tren nilai kuis per minggu selama bulan ini.
                    <span id="grafikJumlahSiswa" class="font-medium">Memuat jumlah siswa...</span>
                </p>
                <p id="chartTrendNotice" role="status" aria-live="polite" class="hidden mt-2 max-w-md text-xs text-on-surface-variant"></p>
            </div>
            <div class="flex flex-wrap items-center gap-space-sm">
                <div class="flex items-center gap-2">
                    <label for="kuisSelect" class="font-body-sm text-body-sm font-medium text-on-surface-variant">Kuis:</label>
                    <select id="kuisSelect" class="bg-surface px-space-sm py-1.5 rounded-lg border border-outline-variant text-body-sm font-medium focus:ring-2 focus:ring-primary outline-none">
                        <option value="all">Semua Kuis</option>
                        @forelse($kuisList ?? [] as $k)
                            <option value="{{ $k->id }}">{{ $k->nama_kuis }}</option>
                        @empty
                            <option value="">Belum ada kuis</option>
                        @endforelse
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <label for="siswaSelect" class="font-body-sm text-body-sm font-medium text-on-surface-variant">Siswa:</label>
                    <select id="siswaSelect" class="bg-surface px-space-sm py-1.5 rounded-lg border border-outline-variant text-body-sm font-medium focus:ring-2 focus:ring-primary outline-none">
                        <option value="all">Semua siswa (rata-rata)</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="relative w-full" style="min-height: 320px;">
            <canvas id="nilaiChart" height="320"></canvas>
            <div id="chartEmptyState" role="status" aria-live="polite" class="hidden absolute right-2 top-2 z-10 flex max-w-xs items-start gap-2 rounded-lg border border-outline-variant/30 bg-surface-container-lowest/95 px-3 py-2 text-body-sm text-on-surface-variant shadow-sm">
                <span class="material-symbols-outlined text-[18px] text-primary" aria-hidden="true">info</span>
                <div>
                    <p id="chartEmptyTitle" class="font-medium text-on-surface">Belum ada nilai kuis bulan ini</p>
                    <p id="chartEmptyDescription" class="mt-1 text-xs">Grafik akan terisi setelah siswa mengerjakan kuis.</p>
                </div>
            </div>
        </div>
    </div>

</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="{{ asset('js/pages/rekap-grafik.js') }}?v={{ time() }}"></script>