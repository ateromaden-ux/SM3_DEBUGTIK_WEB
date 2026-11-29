<!-- Profile Banner Section — Crisp Light Linear-Style -->
<div data-mobile-profile class="bg-white rounded-xl border border-zinc-200/80 px-5 py-4 mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div class="flex items-center gap-3.5">
        <div class="w-11 h-11 rounded-xl bg-zinc-900 text-white flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[22px]">school</span>
        </div>
        <div class="flex flex-col">
            <div class="flex items-center gap-2 flex-wrap">
                <h1 class="text-[18px] font-semibold tracking-tight text-zinc-900">Selamat Datang, {{ $guru->name }}</h1>
                <span class="font-code-inline text-[10.5px] px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 border border-blue-200/70">
                    Portal Pengajar
                </span>
            </div>
            <span class="text-[13px] text-zinc-500 mt-0.5">{{ $guru->email }} · {{ $guru->sekolah ?? 'SMAN 1 Kencong' }}</span>
        </div>
    </div>

    <div class="hidden lg:flex items-center gap-2 px-3 py-1.5 rounded-lg bg-zinc-50 border border-zinc-200/80 text-zinc-600 shrink-0">
        <span class="material-symbols-outlined text-[16px] text-zinc-400">calendar_today</span>
        <span class="font-code-inline text-[12px]">{{ now()->isoFormat('dddd, D MMMM YYYY') }}</span>
    </div>
</div>