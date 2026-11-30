{{--
    Panel Kanan — Editor Soal (Crisp Light Linear-Style)
--}}

{{-- ── Editor area ── --}}
<div class="flex-1 overflow-y-auto">

    {{-- State kosong --}}
    <div id="form-empty-state"
        class="flex flex-col items-center justify-center h-full min-h-96 gap-4 text-center p-8">
        <div class="w-14 h-14 rounded-2xl bg-white border border-zinc-200/80 flex items-center justify-center text-zinc-500">
            <span class="material-symbols-outlined text-[28px]">quiz</span>
        </div>
        <div>
            <p class="text-[16px] font-semibold text-zinc-900">Pilih soal atau buat baru</p>
            <p class="text-[13px] text-zinc-500 mt-1 max-w-xs mx-auto">
                Klik soal di panel kiri untuk mengeditnya, atau mulai tambahkan soal baru.
            </p>
        </div>
        <button type="button" data-add-soal onclick="newSoal()"
            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white text-[13px] font-medium transition-all">
            <span class="material-symbols-outlined text-[17px]">add</span>
            <span>Buat Soal Pertama</span>
        </button>
    </div>

    {{-- Form editor aktif --}}
    <div id="soal-form-wrapper" class="hidden flex-col h-full">
        {{-- Toolbar tipe soal mengikuti visibilitas form editor. --}}
        <div id="type-toolbar"
            class="shrink-0 flex bg-white border-b border-zinc-200/80 px-6 py-2.5 items-center gap-2 overflow-x-auto">
            <span class="font-code-inline text-[11px] uppercase tracking-wider text-zinc-400 mr-1 whitespace-nowrap">Tipe Soal:</span>
            @foreach([
                    ['pilihan_ganda', 'radio_button_checked', 'Pilihan Ganda'],
                    ['multiple_answer', 'checklist', 'Multi Jawaban'],
                    ['essay', 'edit_note', 'Essay'],
                ] as [$val, $icon, $label])
                <button type="button" onclick="setTipe('{{ $val }}')" data-tipe="{{ $val }}"
                    class="tipe-btn flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-zinc-200 text-zinc-600 hover:border-zinc-400 hover:text-zinc-900 text-[12.5px] font-medium transition-colors whitespace-nowrap">
                    <span class="material-symbols-outlined text-[15px]">{{ $icon }}</span>
                    {{ $label }}
                </button>
            @endforeach

            <div class="ml-auto flex items-center gap-2">
                <label for="f-poin" class="font-code-inline text-[11px] uppercase tracking-wider text-zinc-400 whitespace-nowrap">Poin:</label>
                <input id="f-poin" type="number" min="1" max="100" value="25"
                    oninput="if(this.value > 100) this.value = 100; if(this.value < 1 && this.value !== '') this.value = 1;"
                    class="w-16 h-8 px-2 rounded-lg bg-zinc-50 border border-zinc-200 font-code-inline text-[12.5px] font-semibold text-zinc-900 text-center focus:outline-none focus:border-zinc-900 focus:bg-white" />
            </div>
        </div>

        <form id="soal-form" onsubmit="handleSimpan(event)" class="flex flex-col h-full">
            <input type="hidden" id="f-db-id" value="" />
            <input type="hidden" id="f-kuis-settings-id" value="{{ $settings->id }}" />
            <input type="hidden" id="f-tipe" value="pilihan_ganda" />
            <input type="hidden" id="f-kunci" value="" />

            {{-- Zona pertanyaan --}}
            <div class="shrink-0 bg-white border-b border-zinc-200/80 px-6 lg:px-8 py-5">
                <div class="max-w-3xl mx-auto">
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center gap-1">
                            <span class="text-[12px] font-semibold text-zinc-700">Pertanyaan</span>
                            <span class="text-rose-600 text-[12px]">*</span>
                        </div>
                        <div class="flex items-center gap-1.5 text-zinc-400">
                            <span class="font-code-inline text-[11px]">ID:</span>
                            <span class="font-code-inline text-[11px] text-zinc-600" id="f-id-soal-display">auto</span>
                            <input id="f-id-soal" type="hidden" value="" />
                        </div>
                    </div>

                    <textarea id="f-pertanyaan" required rows="3" placeholder="Tulis pertanyaan di sini..."
                        class="w-full px-3.5 py-2.5 rounded-xl bg-zinc-50/70 border border-zinc-200 focus:bg-white focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10 focus:outline-none text-[14.5px] text-zinc-900 resize-none transition-all placeholder:text-zinc-400"></textarea>

                    <div class="flex flex-wrap items-center justify-between gap-3 mt-3">
                        {{-- Attachment trigger --}}
                        <div class="flex items-center gap-2">
                            <button type="button"
                                onclick="document.getElementById('soal-file-input').click()"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-zinc-200 bg-white hover:bg-zinc-50 text-zinc-700 text-[12px] font-medium transition-colors">
                                <span class="material-symbols-outlined text-[15px] text-zinc-500">attach_file</span>
                                <span>Lampirkan Gambar / PDF</span>
                            </button>
                            <span class="text-[11px] text-zinc-400 hidden sm:inline">Maks 5 MB</span>
                        </div>

                        {{-- Pengaturan waktu --}}
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" id="f-waktu-aktif" checked onchange="toggleWaktuField(this.checked)"
                                class="w-3.5 h-3.5 rounded border-zinc-300 text-zinc-900 focus:ring-0 cursor-pointer" />
                            <span class="material-symbols-outlined text-zinc-400 text-[15px]">timer</span>
                            <span class="text-[12px] text-zinc-600">Batas waktu:</span>
                            <input id="f-waktu" type="number" min="1" max="3600" value="30"
                                class="w-16 h-7 px-2 rounded-md bg-zinc-50 border border-zinc-200 font-code-inline text-[12px] text-zinc-900 text-center focus:outline-none focus:border-zinc-900" />
                            <span class="text-[12px] text-zinc-500">detik</span>
                        </label>
                    </div>

                    {{-- Attachment zone --}}
                    <div class="mt-2.5 flex flex-col gap-2" id="soal-attachment-zone">
                        <div id="soal-saved-attachments" class="hidden flex-col gap-1.5"></div>
                        <div id="soal-drop-zone" class="hidden"></div>
                        <input type="file" id="soal-file-input" class="hidden" multiple
                            accept=".jpg,.jpeg,.png,.gif,.webp,.pdf" onchange="handleSoalFileSelect(this.files)" />
                        <div id="soal-file-preview" class="hidden flex-col gap-1.5"></div>
                    </div>
                </div>
            </div>

            {{-- Zona opsi jawaban (Dinamis bertahap mulai dari A) --}}
            <div id="opsi-section" class="flex-1 px-6 lg:px-8 py-5">
                <div class="max-w-3xl mx-auto flex flex-col gap-3.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[12px] font-medium text-zinc-500" id="opsi-hint">
                            Klik kartu opsi untuk menandai jawaban benar
                        </span>
                        <span class="font-code-inline text-[11px] text-zinc-400" id="opsi-count-label">4 dari 6 opsi</span>
                    </div>

                    {{-- Grid opsi jawaban --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5" id="opsi-grid">
                        @foreach(['A', 'B', 'C', 'D', 'E', 'F'] as $huruf)
                            @php $hl = strtolower($huruf); @endphp
                            <div class="opsi-tile group relative {{ $loop->index < 4 ? 'flex' : 'hidden' }} flex-col rounded-xl border border-zinc-200/90 bg-white hover:border-zinc-300 transition-all cursor-pointer overflow-hidden"
                                id="tile-{{ $hl }}" onclick="toggleOpsiKunci('{{ $huruf }}')">

                                {{-- Header Tile: Badge huruf + tombol hapus opsi terakhir --}}
                                <div class="flex items-center justify-between px-3.5 pt-3 pb-1.5 shrink-0">
                                    <div class="flex items-center gap-2">
                                        <div class="w-7 h-7 rounded-lg border border-zinc-200 bg-zinc-50 flex items-center justify-center transition-all opsi-badge-wrap"
                                            id="badge-{{ $hl }}">
                                            <span class="font-code-inline text-[12px] font-bold text-zinc-700 opsi-badge-letter">{{ $huruf }}</span>
                                            <span class="material-symbols-outlined text-white text-[15px] opsi-badge-check hidden">check</span>
                                        </div>
                                        <span class="text-[11.5px] font-medium text-zinc-400 opsi-status-text" id="status-text-{{ $hl }}">Pilihan {{ $huruf }}</span>
                                    </div>

                                    {{-- Tombol hapus opsi (muncul hanya pada opsi E/F yang terakhir) --}}
                                    <button type="button"
                                        id="remove-opsi-{{ $hl }}"
                                        onclick="event.stopPropagation(); hapusOpsiTerakhir()"
                                        title="Hapus opsi {{ $huruf }}"
                                        class="hidden w-6 h-6 rounded-md items-center justify-center text-zinc-400 hover:text-rose-600 hover:bg-rose-50 transition-colors">
                                        <span class="material-symbols-outlined text-[15px]">close</span>
                                    </button>
                                </div>

                                {{-- Preview gambar opsi --}}
                                <div id="opsi-img-preview-{{ $hl }}" class="hidden px-3.5 pb-2"
                                    onclick="event.stopPropagation()">
                                    <div class="relative rounded-lg overflow-hidden bg-zinc-100 border border-zinc-200/70" style="max-height:110px">
                                        <img id="opsi-img-{{ $hl }}" src="" alt="" class="w-full object-cover" style="max-height:110px" />
                                        <button type="button" onclick="removeOpsiImage('{{ $hl }}')"
                                            class="absolute top-1.5 right-1.5 w-6 h-6 rounded-full bg-zinc-900/70 text-white flex items-center justify-center hover:bg-rose-600 transition-colors">
                                            <span class="material-symbols-outlined text-[13px]">close</span>
                                        </button>
                                    </div>
                                </div>

                                {{-- Input teks opsi --}}
                                <div class="flex-1 px-3.5 pb-2.5" onclick="event.stopPropagation()">
                                    <input type="text" id="opsi-{{ $hl }}" placeholder="Tulis jawaban opsi {{ $huruf }}..."
                                        class="w-full bg-transparent text-[13.5px] font-medium text-zinc-900 focus:outline-none placeholder:text-zinc-400" />
                                </div>

                                {{-- Penjelasan & Upload Foto --}}
                                <div class="px-3.5 py-2 border-t border-zinc-100 bg-zinc-50/50 flex items-center gap-2"
                                    onclick="event.stopPropagation()">
                                    <input type="text" id="penj-{{ $hl }}"
                                        placeholder="+ Penjelasan (opsional)..."
                                        class="flex-1 min-w-0 bg-transparent text-[12px] text-zinc-600 focus:outline-none placeholder:text-zinc-400" />

                                    <button type="button"
                                        onclick="document.getElementById('opsi-file-{{ $hl }}').click()"
                                        class="inline-flex items-center gap-1 px-2 py-1 rounded-md border border-zinc-200/80 bg-white text-zinc-500 hover:text-zinc-900 hover:border-zinc-300 transition-colors shrink-0">
                                        <span class="material-symbols-outlined text-[13px]">image</span>
                                        <span id="opsi-foto-label-{{ $hl }}" class="text-[11px] font-medium">Foto</span>
                                    </button>
                                    <input type="file" id="opsi-file-{{ $hl }}" class="hidden"
                                        accept="image/*" onchange="handleOpsiImage('{{ $hl }}', this)" />
                                </div>
                            </div>
                        @endforeach

                        {{-- Tombol Tambah Opsi Dinamis --}}
                        <button type="button"
                            id="btn-tambah-opsi"
                            onclick="tambahOpsi()"
                            class="flex flex-col items-center justify-center gap-1.5 min-h-[126px] rounded-xl border border-dashed border-zinc-300 bg-white/60 hover:bg-white hover:border-blue-500 text-zinc-500 hover:text-blue-600 transition-all cursor-pointer p-4">
                            <div class="w-8 h-8 rounded-lg bg-zinc-100 flex items-center justify-center">
                                <span class="material-symbols-outlined text-[18px]">add</span>
                            </div>
                            <span id="btn-tambah-opsi-label" class="text-[13px] font-semibold">Tambah Opsi E</span>
                            <span class="text-[11px] text-zinc-400">Maksimal hingga opsi F</span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Zona essay --}}
            <div id="essay-section" class="hidden flex-1 px-6 lg:px-8 py-5">
                <div class="max-w-3xl mx-auto">
                    <div class="rounded-xl border border-zinc-200/80 bg-white p-6 flex flex-col items-center justify-center gap-3 text-center">
                        <div class="w-10 h-10 rounded-lg bg-zinc-50 border border-zinc-200 flex items-center justify-center text-zinc-600">
                            <span class="material-symbols-outlined text-[20px]">edit_note</span>
                        </div>
                        <div>
                            <p class="text-[14.5px] font-semibold text-zinc-900">Jawaban Terbuka (Essay)</p>
                            <p class="text-[12.5px] text-zinc-500 mt-0.5">Siswa mengetik jawaban secara bebas dan dinilai secara manual.</p>
                        </div>
                        <div class="flex flex-col gap-1.5 w-full max-w-md mt-2">
                            <label class="text-[12px] font-medium text-zinc-700 text-left">Panduan / Kunci Jawaban (opsional)</label>
                            <textarea id="f-essay-panduan" rows="3" placeholder="Contoh: Sebutkan 3 tag HTML dasar..."
                                class="w-full px-3 py-2 rounded-lg bg-zinc-50 border border-zinc-200 text-[13px] text-zinc-900 focus:bg-white focus:border-zinc-900 focus:outline-none resize-none"></textarea>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Footer actions --}}
            <div class="shrink-0 bg-white border-t border-zinc-200/80 px-6 lg:px-8 py-3.5 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <button type="button" onclick="resetForm()"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-zinc-200 bg-white hover:bg-zinc-50 text-zinc-700 text-[12.5px] font-medium transition-colors">
                        <span class="material-symbols-outlined text-[15px]">refresh</span>
                        <span>Reset</span>
                    </button>
                    <button type="button" id="btn-hapus" onclick="deleteSoalFromForm()"
                        class="hidden items-center gap-1.5 px-3 py-1.5 rounded-lg border border-rose-200 bg-rose-50/70 hover:bg-rose-100 text-rose-700 text-[12.5px] font-medium transition-colors">
                        <span class="material-symbols-outlined text-[15px]">delete</span>
                        <span>Hapus</span>
                    </button>
                </div>
                <button type="submit" id="btn-simpan"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white text-[13px] font-medium transition-all active:scale-[0.99]">
                    <span class="material-symbols-outlined text-[16px]">check</span>
                    <span>Simpan Soal</span>
                </button>
            </div>
        </form>
    </div>
</div>