{{--
    Tab: Rekap Nilai — Crisp Light Linear-Style
    Variabel: $progressSiswa
--}}
<div id="view-rekap" class="view-section hidden">

    <div class="mb-6">
        <h1 class="text-[20px] font-semibold tracking-tight text-zinc-900">Rekap Nilai Kuis</h1>
        <p class="text-[13px] text-zinc-500 mt-0.5">
            Daftar siswa yang telah menyelesaikan kuis beserta skor dan status kelulusan.
        </p>
    </div>

    <div class="bg-white rounded-xl border border-zinc-200/80 overflow-hidden">
        <div class="overflow-x-auto w-full">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-zinc-50/70 border-b border-zinc-200/70 text-[11.5px] font-medium uppercase tracking-wider text-zinc-500">
                        <th class="py-3 px-5">Siswa</th>
                        <th class="py-3 px-4">Kuis</th>
                        <th class="py-3 px-4 text-right">Nilai Kuis</th>
                        <th class="py-3 px-5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 text-zinc-900">
                    @forelse($progressSiswa as $progress)
                    <tr class="hover:bg-zinc-50/80 transition-colors">
                        <td class="py-3.5 px-5">
                            <div class="flex flex-col">
                                <span class="text-[13.5px] font-medium text-zinc-900">{{ $progress->user->name ?? 'Siswa' }}</span>
                                <span class="font-code-inline text-[11px] text-zinc-400 mt-0.5">
                                    {{ $progress->user->kelas ?? '-' }} · SIS-{{ str_pad($progress->user_id, 4, '0', STR_PAD_LEFT) }}
                                </span>
                            </div>
                        </td>
                        <td class="py-3.5 px-4 text-[13px] text-zinc-600">
                            {{ $progress->materi->kuisSettings->nama_kuis ?? $progress->materi->judul ?? 'Kuis Mandiri' }}
                        </td>
                        <td class="py-3.5 px-4 text-right font-code-inline text-[13.5px] font-semibold tabular-nums">
                            <span class="{{ ($progress->status_selesai) ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ $progress->nilai_kuis }}
                            </span>
                        </td>
                        <td class="py-3.5 px-5">
                            @if($progress->status_selesai)
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200/80 font-code-inline text-[11px]">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Lulus
                                </span>
                            @elseif($progress->status === 'selesai')
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-rose-50 text-rose-700 border border-rose-200/80 font-code-inline text-[11px]">
                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Belum lulus
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-zinc-100 text-zinc-600 border border-zinc-200/80 font-code-inline text-[11px]">
                                    <span class="w-1.5 h-1.5 rounded-full bg-zinc-400"></span> Berjalan
                                </span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="py-12 px-5 text-center text-[13px] text-zinc-400">
                            Belum ada siswa yang menyelesaikan kuis.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Grafik Perkembangan Nilai -->
    <div class="mt-6 bg-white p-5 rounded-xl border border-zinc-200/80">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-5 pb-4 border-b border-zinc-100">
            <div>
                <h2 class="text-[16px] font-semibold tracking-tight text-zinc-900">Grafik Perkembangan Nilai</h2>
                <p class="text-[12.5px] text-zinc-500 mt-0.5">Tren evaluasi dan perkembangan nilai kuis siswa setiap minggu.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <div class="flex items-center gap-1.5">
                    <label for="kuisSelect" class="text-[12px] font-medium text-zinc-500">Kuis:</label>
                    <select id="kuisSelect" class="h-8 bg-white px-2.5 rounded-lg border border-zinc-200 text-[12.5px] font-medium text-zinc-800 focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10 outline-none cursor-pointer">
                        <option value="all">Semua Kuis</option>
                        @forelse($kuisList ?? [] as $k)
                            <option value="{{ $k->id }}">{{ $k->nama_kuis }}</option>
                        @empty
                            <option value="">Belum ada kuis</option>
                        @endforelse
                    </select>
                </div>
                <div class="flex items-center gap-1.5">
                    <label for="siswaSelect" class="text-[12px] font-medium text-zinc-500">Siswa:</label>
                    <select id="siswaSelect" class="h-8 bg-white px-2.5 rounded-lg border border-zinc-200 text-[12.5px] font-medium text-zinc-800 focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10 outline-none cursor-pointer">
                        <option value="all">Semua siswa (rata-rata)</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="relative w-full" style="min-height: 320px;">
            <canvas id="nilaiChart" height="320"></canvas>
            <div id="chartEmptyState" class="hidden absolute inset-0 flex flex-col items-center justify-center bg-white/95 text-zinc-400 rounded-lg">
                <span class="material-symbols-outlined text-3xl mb-1.5 text-zinc-300">query_stats</span>
                <p class="text-[13px] font-medium text-zinc-600">Belum ada data evaluasi kuis</p>
                <p class="text-[12px] text-zinc-400 mt-0.5">Siswa belum melakukan pengerjaan kuis pada periode ini.</p>
            </div>
        </div>
    </div>

</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="{{ asset('js/pages/rekap-grafik.js') }}?v={{ time() }}"></script>