{{--
    Panel Kiri — Bagian Pengaturan Kuis.
    Variabel: $materi, $settings
--}}
<div class="flex-shrink-0 border-b border-outline-variant/20">

    {{-- Toggle header --}}
    <button onclick="toggleSettings()"
        class="w-full flex items-center justify-between px-space-md py-space-sm hover:bg-surface-container-low transition-colors"
        id="btn-settings-toggle">
        <div class="flex items-center gap-space-xs">
            <span class="material-symbols-outlined text-secondary text-[18px]">settings</span>
            <span class="font-title-sm text-title-sm font-semibold text-on-surface">Pengaturan Kuis</span>
        </div>
        <div class="flex items-center gap-space-xs">
            @if($settings && $settings->isPublished())
                <span class="px-2 py-0.5 rounded-full bg-tertiary/10 text-tertiary font-label-badge text-label-badge font-semibold"
                      id="settings-status-badge">Published</span>
            @elseif($settings)
                <span class="px-2 py-0.5 rounded-full bg-outline/10 text-outline font-label-badge text-label-badge font-semibold"
                      id="settings-status-badge">Draft</span>
            @else
                <span class="px-2 py-0.5 rounded-full bg-error/10 text-error font-label-badge text-label-badge font-semibold"
                      id="settings-status-badge">Belum diset</span>
            @endif
            <span class="material-symbols-outlined text-outline text-[18px] transition-transform duration-200"
                  id="settings-chevron"
                  style="{{ !$settings ? '' : 'transform:rotate(180deg)' }}">expand_more</span>
        </div>
    </button>

    {{-- Form pengaturan (collapsed jika sudah ada settings) --}}
    <div id="settings-panel" class="{{ $settings ? 'hidden' : 'flex' }} flex-col gap-space-sm px-space-md pb-space-md pt-space-xs">
        <form id="settings-form" onsubmit="saveSettings(event)">
            <input type="hidden" id="s-settings-id" value="{{ $settings?->id ?? '' }}"/>

            {{-- Lock banner saat published --}}
            @if($settings)
            <div id="settings-published-alert"
                class="{{ $settings->isPublished() ? 'flex' : 'hidden' }} items-center gap-space-xs p-space-sm rounded-xl bg-tertiary/10 border border-tertiary/20 mb-space-sm">
                <span class="material-symbols-outlined text-tertiary text-[18px]">lock</span>
                <div class="flex flex-col">
                    <span class="font-body-sm text-body-sm text-tertiary font-semibold">Kuis sedang aktif</span>
                    <span class="font-label-badge text-label-badge text-tertiary/70">
                        Dipublish {{ $settings->published_at?->format('d M Y, H:i') }}. Tarik ke Draft untuk edit.
                    </span>
                </div>
            </div>
            @endif

            {{-- ID Kuis --}}
            <div class="flex flex-col gap-space-2xs mb-space-sm">
                <label class="font-label-badge text-label-badge uppercase text-outline">ID Kuis</label>
                <div class="flex gap-space-xs">
                    <input id="s-id-kuis" type="text" readonly
                    placeholder="Dibuat otomatis setelah kuis disimpan"
                    value="{{ $settings?->id_kuis ?? '' }}"
                    class="min-w-0 flex-1 h-10 px-space-sm rounded-xl bg-surface-container-low border border-outline-variant/30 font-code-inline text-code-inline text-on-surface"/>
                    @if($settings)
                    <button type="button"
                        class="px-space-sm rounded-xl bg-surface-container hover:bg-surface-container-high text-on-surface transition-colors"
                        data-copy-text="{{ $settings->id_kuis }}" onclick="copyGeneratedId(this)"
                        aria-label="Salin ID kuis">
                        <span class="material-symbols-outlined text-[18px]">content_copy</span>
                    </button>
                    @endif
                </div>
                <p class="font-body-sm text-body-sm text-outline">ID kuis dibuat otomatis, tidak dapat diubah, dan menjadi prefix semua soal.</p>
            </div>

            {{-- Nama Kuis --}}
            <div class="flex flex-col gap-space-2xs mb-space-sm">
                <label class="font-label-badge text-label-badge uppercase text-outline">
                    Nama Kuis <span class="text-error">*</span>
                </label>
                <input id="s-nama-kuis" type="text" required
                    placeholder="Contoh: Kuis HTML Dasar"
                    value="{{ $settings?->nama_kuis ?? '' }}"
                    {{ $settings?->isPublished() ? 'disabled' : '' }}
                    class="h-10 px-space-sm rounded-xl bg-surface-container-low border border-outline-variant/30 font-body-md text-body-md text-on-surface focus:outline-none focus:border-secondary disabled:opacity-50 disabled:cursor-not-allowed"/>
            </div>

            {{-- KKM --}}
            <div class="flex flex-col gap-space-2xs mb-space-md">
                <label class="font-label-badge text-label-badge uppercase text-outline">
                    KKM (%) <span class="text-error">*</span>
                </label>
                <div class="flex items-center gap-space-sm">
                    <input id="s-kkm" type="range" min="0" max="100"
                        value="{{ $settings?->kkm ?? 70 }}"
                        {{ $settings?->isPublished() ? 'disabled' : '' }}
                        class="flex-1 accent-secondary cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                        oninput="document.getElementById('s-kkm-val').textContent = this.value + '%'"/>
                    <span id="s-kkm-val"
                          class="w-12 text-right font-code-inline text-code-inline font-bold text-secondary">
                        {{ ($settings?->kkm ?? 70) }}%
                    </span>
                </div>
                <p class="font-body-sm text-body-sm text-outline">Minimal % jawaban benar untuk lulus.</p>
            </div>

            <div class="flex flex-col gap-space-sm mb-space-md">
                <label for="s-acak-soal" class="flex items-start gap-space-xs cursor-pointer">
                    <input id="s-acak-soal" type="checkbox"
                        {{ $settings?->acak_soal ? 'checked' : '' }}
                        {{ $settings?->isPublished() ? 'disabled' : '' }}
                        class="mt-1 h-4 w-4 shrink-0 accent-secondary focus:ring-2 focus:ring-secondary disabled:opacity-50"/>
                    <span class="flex flex-col">
                        <span class="font-body-sm text-body-sm text-on-surface font-semibold">Acak urutan soal</span>
                        <span class="font-label-badge text-label-badge text-outline">Urutan soal berubah setiap kali kuis dimulai.</span>
                    </span>
                </label>
                <label for="s-acak-jawaban" class="flex items-start gap-space-xs cursor-pointer">
                    <input id="s-acak-jawaban" type="checkbox"
                        {{ $settings?->acak_jawaban ? 'checked' : '' }}
                        {{ $settings?->isPublished() ? 'disabled' : '' }}
                        class="mt-1 h-4 w-4 shrink-0 accent-secondary focus:ring-2 focus:ring-secondary disabled:opacity-50"/>
                    <span class="flex flex-col">
                        <span class="font-body-sm text-body-sm text-on-surface font-semibold">Acak pilihan jawaban</span>
                        <span class="font-label-badge text-label-badge text-outline">Pilihan jawaban berubah tanpa mengubah kunci jawaban.</span>
                    </span>
                </label>
                <label for="s-feedback-langsung" class="flex items-start gap-space-xs cursor-pointer">
                    <input id="s-feedback-langsung" type="checkbox"
                        {{ $settings?->feedback_langsung ? 'checked' : '' }}
                        {{ $settings?->isPublished() ? 'disabled' : '' }}
                        class="mt-1 h-4 w-4 shrink-0 accent-secondary focus:ring-2 focus:ring-secondary disabled:opacity-50"/>
                    <span class="flex flex-col">
                        <span class="font-body-sm text-body-sm text-on-surface font-semibold">Tampilkan jawaban benar saat kuis</span>
                        <span class="font-label-badge text-label-badge text-outline">Siswa langsung mendapat tahu benar atau salah setelah menjawab.</span>
                    </span>
                </label>
                <label for="s-tampilkan-pembahasan" class="flex items-start gap-space-xs cursor-pointer">
                    <input id="s-tampilkan-pembahasan" type="checkbox"
                        {{ $settings?->tampilkan_pembahasan ? 'checked' : '' }}
                        {{ $settings?->isPublished() ? 'disabled' : '' }}
                        class="mt-1 h-4 w-4 shrink-0 accent-secondary focus:ring-2 focus:ring-secondary disabled:opacity-50"/>
                    <span class="flex flex-col">
                        <span class="font-body-sm text-body-sm text-on-surface font-semibold">Tampilkan pembahasan setelah kuis</span>
                        <span class="font-label-badge text-label-badge text-outline">Siswa dapat melihat jawaban yang dipilih dan jawaban benar setelah nilai keluar.</span>
                    </span>
                </label>
            </div>

            <button type="submit" id="btn-save-settings"
                {{ $settings?->isPublished() ? 'disabled' : '' }}
                class="w-full flex items-center justify-center gap-space-xs py-space-sm rounded-xl bg-secondary text-on-secondary font-title-sm text-title-sm font-semibold hover:opacity-90 transition-opacity shadow-sm disabled:opacity-40 disabled:cursor-not-allowed">
                <span class="material-symbols-outlined text-[18px]">save</span>
                Simpan Pengaturan
            </button>
        </form>
    </div>

    {{-- Summary (collapsed state) --}}
    @if($settings)
    <div id="settings-summary" class="flex items-center gap-space-md px-space-md pb-space-sm">
        <div class="flex items-center gap-space-xs">
            <span class="material-symbols-outlined text-outline text-[14px]">badge</span>
            <span class="font-code-inline text-code-inline text-on-surface font-semibold">{{ $settings->id_kuis }}</span>
            <button type="button" class="text-outline hover:text-on-surface"
                data-copy-text="{{ $settings->id_kuis }}" onclick="copyGeneratedId(this)"
                aria-label="Salin ID kuis">
                <span class="material-symbols-outlined text-[16px]">content_copy</span>
            </button>
        </div>
        <div class="flex items-center gap-space-2xs text-on-surface-variant">
            <span class="material-symbols-outlined text-[14px]">school</span>
            <span class="font-body-sm text-body-sm">KKM {{ $settings->kkm }}%</span>
        </div>
    </div>
    @else
    <div id="settings-summary" class="hidden"></div>
    @endif

</div>
