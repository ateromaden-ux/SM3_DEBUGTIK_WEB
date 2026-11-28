<!-- Progres Siswa Terkini — Crisp Light Linear-Style -->
<div class="xl:col-span-7">
    <div class="bg-white rounded-xl border border-zinc-200/80 overflow-hidden">
        <div class="px-5 py-3.5 flex items-center justify-between border-b border-zinc-200/70">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-zinc-700 text-[19px]">trending_up</span>
                <h2 class="text-[15px] font-semibold tracking-tight text-zinc-900">Progres Siswa Terkini</h2>
            </div>
            <button type="button" onclick="switchTab('rekap')"
                    class="text-[12.5px] font-medium text-blue-600 hover:text-blue-700 transition-colors">
                Lihat semua →
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-zinc-50/70 border-b border-zinc-200/70 text-[11.5px] font-medium uppercase tracking-wider text-zinc-500">
                        <th class="px-5 py-2.5">Siswa</th>
                        <th class="px-4 py-2.5">Materi</th>
                        <th class="px-4 py-2.5">Progres</th>
                        <th class="px-5 py-2.5 text-right">Nilai</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse($progressSiswa->take(5) as $progress)
                        <tr class="hover:bg-zinc-50/80 transition-colors">
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-7 h-7 rounded-full bg-zinc-100 border border-zinc-200/80 flex items-center justify-center text-zinc-700 font-semibold text-xs shrink-0">
                                        {{ strtoupper(substr($progress->user->name ?? '?', 0, 1)) }}
                                    </div>
                                    <div class="flex flex-col min-w-0">
                                        <span class="text-[13.5px] font-medium text-zinc-900 truncate">{{ $progress->user->name ?? 'Siswa' }}</span>
                                        <span class="font-code-inline text-[11px] text-zinc-400">{{ $progress->user->kelas ?? '-' }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="text-[13px] text-zinc-600 line-clamp-1">{{ $progress->materi->judul ?? '-' }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-20 h-1.5 bg-zinc-100 rounded-full overflow-hidden">
                                        <div class="h-full bg-blue-600 rounded-full" style="width: {{ min(100, max(0, $progress->persentase_selesai)) }}%"></div>
                                    </div>
                                    <span class="font-code-inline text-[11.5px] text-zinc-500 tabular-nums">{{ $progress->persentase_selesai }}%</span>
                                </div>
                            </td>
                            <td class="px-5 py-3 text-right">
                                <span class="font-code-inline text-[13.5px] font-semibold text-zinc-900 tabular-nums">{{ $progress->nilai_akhir ?? '-' }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-12 text-center text-[13px] text-zinc-400">
                                Belum ada aktivitas siswa.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>