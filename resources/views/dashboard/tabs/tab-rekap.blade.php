{{--
    Tab: Rekap Nilai
    Variabel: $progressSiswa
--}}
<div id="view-rekap" class="view-section hidden">

    <div class="mb-space-lg">
        <h1 class="font-headline-lg text-headline-lg font-bold text-on-surface">Rekap Nilai</h1>
        <p class="font-body-sm text-body-sm text-on-surface-variant mt-space-2xs">
            Progres dan nilai siswa per materi.
        </p>
    </div>

    <div class="bg-surface-container-lowest rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto w-full">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="text-on-surface-variant font-body-sm text-body-sm font-medium border-b border-outline-variant/20">
                        <th class="py-space-md px-space-lg">Siswa</th>
                        <th class="py-space-md px-space-md">Materi</th>
                        <th class="py-space-md px-space-md">Progres</th>
                        <th class="py-space-md px-space-md text-right">Kuis</th>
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
                            {{ $progress->materi->judul ?? '-' }}
                        </td>
                        <td class="py-space-md px-space-md">
                            <div class="flex items-center gap-space-xs">
                                <div class="w-24 bg-surface-container-high h-2 rounded-full overflow-hidden">
                                    <div class="bg-primary h-full rounded-full" style="width: {{ min(100, max(0, $progress->persentase_selesai)) }}%"></div>
                                </div>
                                <span class="font-code-inline text-code-inline text-on-surface-variant">{{ $progress->persentase_selesai }}%</span>
                            </div>
                        </td>
                        <td class="py-space-md px-space-md text-right font-code-inline text-code-inline">
                            {{ $progress->nilai_kuis ?? '-' }}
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
                        <td colspan="5" class="py-space-xl px-space-lg text-center font-body-sm text-body-sm text-outline">
                            Belum ada data nilai siswa.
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
                <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">Tren evaluasi dan progres pengerjaan kuis siswa per percobaan.</p>
            </div>
            <div class="flex flex-wrap items-center gap-space-sm">
                <div class="flex items-center gap-2">
                    <label for="materiSelect" class="font-body-sm text-body-sm font-medium text-on-surface-variant">Materi:</label>
                    <select id="materiSelect" class="bg-surface px-space-sm py-1.5 rounded-lg border border-outline-variant text-body-sm font-medium focus:ring-2 focus:ring-primary outline-none">
                        @forelse($materiList ?? [] as $m)
                            <option value="{{ $m->id }}">{{ $m->judul }}</option>
                        @empty
                            <option value="">Belum ada materi</option>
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
            <div id="chartEmptyState" class="hidden absolute inset-0 flex flex-col items-center justify-center bg-surface-container-lowest/90 text-outline font-body-sm rounded-lg">
                <span class="material-symbols-outlined text-4xl mb-2 text-outline/40">query_stats</span>
                <p class="font-medium text-on-surface-variant">Belum ada data evaluasi kuis</p>
                <p class="text-xs text-outline mt-1">Siswa belum melakukan percobaan pengerjaan kuis pada materi ini.</p>
            </div>
        </div>
    </div>

</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="{{ asset('js/pages/rekap-grafik.js') }}"></script>