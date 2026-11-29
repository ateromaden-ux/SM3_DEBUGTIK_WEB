<!-- Stats Grid — Crisp Light Linear-Style -->
<div data-mobile-stats-grid class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-3.5 mb-6">
    @php
        $stats = [
            [
                'icon'      => 'menu_book',
                'label'     => 'Total Modul',
                'value'     => $totalModul,
                'sub'       => 'Materi aktif',
                'accent'    => 'text-blue-600 bg-blue-50 border-blue-200/70',
                'dot'       => 'bg-blue-600',
            ],
            [
                'icon'      => 'assignment_turned_in',
                'label'     => 'Penugasan Aktif',
                'value'     => $totalPenugasan,
                'sub'       => $totalPenugasan === 1 ? '1 kuis dipublish' : "$totalPenugasan kuis dipublish",
                'accent'    => 'text-indigo-600 bg-indigo-50 border-indigo-200/70',
                'dot'       => 'bg-indigo-600',
            ],
            [
                'icon'      => 'monitoring',
                'label'     => 'Rata-rata Kuis',
                'value'     => number_format($rataRataNilaiKuis, 1),
                'sub'       => 'Skor keseluruhan',
                'accent'    => 'text-emerald-600 bg-emerald-50 border-emerald-200/70',
                'dot'       => 'bg-emerald-600',
            ],
            [
                'icon'      => 'group',
                'label'     => 'Total Siswa',
                'value'     => $totalSiswa ?? 0,
                'sub'       => 'Akun terdaftar',
                'accent'    => 'text-zinc-700 bg-zinc-100 border-zinc-200/80',
                'dot'       => 'bg-zinc-700',
            ],
            [
                'icon'      => 'assignment',
                'label'     => 'Total Percobaan',
                'value'     => $metrics['total_percobaan'],
                'sub'       => $metrics['total_percobaan'] === 1
                    ? '1 pengerjaan tersimpan'
                    : $metrics['total_percobaan'].' pengerjaan tersimpan',
                'accent'    => 'text-rose-600 bg-rose-50 border-rose-200/70',
                'dot'       => 'bg-rose-600',
            ],
        ];
    @endphp

    @foreach($stats as $stat)
        <div class="bg-white rounded-xl border border-zinc-200/80 p-4 hover:border-zinc-300 transition-colors flex flex-col justify-between">
            <div class="flex items-center justify-between mb-3">
                <span class="text-[12.5px] font-medium text-zinc-500">{{ $stat['label'] }}</span>
                <div class="w-7 h-7 rounded-lg border flex items-center justify-center {{ $stat['accent'] }}">
                    <span class="material-symbols-outlined text-[16px]">{{ $stat['icon'] }}</span>
                </div>
            </div>
            <div>
                <div class="text-[26px] font-semibold tracking-tight text-zinc-900 leading-none tabular-nums">
                    {{ $stat['value'] }}
                </div>
                <div class="flex items-center gap-1.5 mt-2">
                    <span class="w-1.5 h-1.5 rounded-full {{ $stat['dot'] }}"></span>
                    <span class="text-[11.5px] text-zinc-400">{{ $stat['sub'] }}</span>
                </div>
            </div>
        </div>
    @endforeach
</div>