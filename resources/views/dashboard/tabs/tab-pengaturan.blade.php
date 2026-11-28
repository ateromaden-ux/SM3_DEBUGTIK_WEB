{{--
    Tab: Pengaturan — Crisp Light Linear-Style (Full-Width Split Layout)
    Variabel: $guru
--}}
<div id="view-pengaturan" class="view-section hidden">
    <div class="flex flex-col gap-8">

        {{-- Page Header --}}
        <div class="pb-5 border-b border-zinc-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-[20px] font-semibold tracking-tight text-zinc-900">Pengaturan Akun</h1>
                <p class="text-[13px] text-zinc-500 mt-0.5">Kelola profil pengajar dan preferensi tahun ajaran.</p>
            </div>
            <span class="font-code-inline text-[11.5px] px-2.5 py-1 rounded-md bg-white border border-zinc-200/80 text-zinc-600 self-start sm:self-auto">
                ID Akun: #{{ str_pad($guru->id, 3, '0', STR_PAD_LEFT) }}
            </span>
        </div>

        {{-- ── SECTION 1: Profil & Identitas ── --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-4">
                <h2 class="text-[15px] font-semibold text-zinc-900">Profil & Identitas</h2>
                <p class="text-[13px] text-zinc-500 mt-1 leading-relaxed">
                    Informasi dasar pengajar yang ditampilkan pada header portal dan halaman materi siswa.
                </p>
            </div>

            <div class="lg:col-span-8 bg-white rounded-xl border border-zinc-200/80 overflow-hidden">
                <form id="form-profil" onsubmit="simpanProfil(event)" class="p-6 flex flex-col gap-5">

                    {{-- Foto profil --}}
                    <div class="flex items-center justify-between gap-4 pb-5 border-b border-zinc-100">
                        <div class="flex items-center gap-4">
                            <div class="relative shrink-0">
                                <div class="w-16 h-16 rounded-xl bg-zinc-900 flex items-center justify-center overflow-hidden border border-zinc-200" id="foto-wrapper">
                                    @if($guru->foto_profil)
                                        <img src="{{ Storage::disk('public')->url($guru->foto_profil) }}" class="w-full h-full object-cover" id="foto-preview"/>
                                    @else
                                        <span class="material-symbols-outlined text-white text-[28px]" id="foto-icon">person</span>
                                    @endif
                                </div>
                                <input type="file" id="input-foto" class="hidden" accept="image/*" onchange="previewFoto(this)"/>
                            </div>
                            <div class="flex flex-col">
                                <span class="text-[15px] font-semibold text-zinc-900" id="display-name-profil">{{ $guru->name }}</span>
                                <span class="text-[13px] text-zinc-500">{{ $guru->email }}</span>
                                <span class="font-code-inline text-[10.5px] text-zinc-400 uppercase mt-1">JPG, PNG, atau WEBP · Maks 2MB</span>
                            </div>
                        </div>

                        <button type="button" onclick="document.getElementById('input-foto').click()"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-zinc-200 bg-white hover:bg-zinc-50 text-zinc-700 text-[12.5px] font-medium transition-colors shrink-0">
                            <span class="material-symbols-outlined text-[15px] text-zinc-500">upload</span>
                            <span>Ganti Foto</span>
                        </button>
                    </div>

                    {{-- Grid field --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="flex flex-col gap-1.5">
                            <label for="pg-name" class="text-[12px] font-medium text-zinc-700">Nama Lengkap <span class="text-rose-600">*</span></label>
                            <input id="pg-name" name="name" type="text" required value="{{ $guru->name }}"
                                class="h-9 px-3 rounded-lg bg-white border border-zinc-200 text-[13.5px] text-zinc-900 focus:outline-none focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10 transition-all"/>
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label class="text-[12px] font-medium text-zinc-700">Alamat Email</label>
                            <input type="email" value="{{ $guru->email }}" disabled
                                class="h-9 px-3 rounded-lg bg-zinc-50 border border-zinc-200/80 font-code-inline text-[12.5px] text-zinc-500 cursor-not-allowed"/>
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label for="pg-sekolah" class="text-[12px] font-medium text-zinc-700">Instansi / Sekolah</label>
                            <input id="pg-sekolah" name="sekolah" type="text" value="{{ $guru->sekolah }}"
                                placeholder="Nama sekolah"
                                class="h-9 px-3 rounded-lg bg-white border border-zinc-200 text-[13.5px] text-zinc-900 focus:outline-none focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10 transition-all"/>
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label for="pg-mapel" class="text-[12px] font-medium text-zinc-700">Mata Pelajaran</label>
                            <input id="pg-mapel" name="mata_pelajaran" type="text" value="{{ $guru->mata_pelajaran ?? 'Teknologi Informasi & Komunikasi' }}"
                                class="h-9 px-3 rounded-lg bg-white border border-zinc-200 text-[13.5px] text-zinc-900 focus:outline-none focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10 transition-all"/>
                        </div>

                        <div class="flex flex-col gap-1.5 sm:col-span-2">
                            <label for="pg-nohp" class="text-[12px] font-medium text-zinc-700">No. HP / WhatsApp</label>
                            <input id="pg-nohp" name="no_hp" type="text" value="{{ $guru->no_hp }}"
                                inputmode="numeric" pattern="[0-9]*"
                                oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                                placeholder="Contoh: 081234567890"
                                class="h-9 px-3 rounded-lg bg-white border border-zinc-200 font-code-inline text-[13px] text-zinc-900 focus:outline-none focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10 transition-all"/>
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-4 border-t border-zinc-100">
                        <span class="text-[12px] text-zinc-400">Perubahan akan langsung diperbarui di profil.</span>
                        <button type="submit" id="btn-simpan-profil"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white text-[13px] font-medium transition-all active:scale-[0.99]">
                            <span class="material-symbols-outlined text-[16px]">check</span>
                            <span>Simpan Profil</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="h-px bg-zinc-200/70"></div>

        {{-- ── SECTION 2: Pengaturan Akademik ── --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-4">
                <h2 class="text-[15px] font-semibold text-zinc-900">Pengaturan Akademik</h2>
                <p class="text-[13px] text-zinc-500 mt-1 leading-relaxed">
                    Tentukan periode tahun ajaran dan semester berjalan untuk mengelompokkan rekap nilai siswa.
                </p>
            </div>

            <div class="lg:col-span-8 bg-white rounded-xl border border-zinc-200/80 p-6 flex flex-col gap-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="flex flex-col gap-1.5">
                        <label for="pg-tahun" class="text-[12px] font-medium text-zinc-700">Tahun Ajaran <span class="text-rose-600">*</span></label>
                        <select id="pg-tahun" name="tahun_ajaran" form="form-profil"
                            class="h-9 px-3 rounded-lg bg-white border border-zinc-200 font-code-inline text-[13px] text-zinc-900 focus:outline-none focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10 cursor-pointer">
                            @php
                                $tahunSekarang = (int) date('Y');
                                $tahunAjaran   = $guru->tahun_ajaran ?? ($tahunSekarang . '/' . ($tahunSekarang + 1));
                            @endphp
                            @for($y = $tahunSekarang - 2; $y <= $tahunSekarang + 2; $y++)
                                @php $opsi = $y . '/' . ($y + 1); @endphp
                                <option value="{{ $opsi }}" {{ $tahunAjaran === $opsi ? 'selected' : '' }}>
                                    {{ $opsi }}
                                </option>
                            @endfor
                        </select>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="pg-semester" class="text-[12px] font-medium text-zinc-700">Semester Aktif <span class="text-rose-600">*</span></label>
                        <select id="pg-semester" name="semester" form="form-profil"
                            class="h-9 px-3 rounded-lg bg-white border border-zinc-200 text-[13.5px] text-zinc-900 focus:outline-none focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10 cursor-pointer">
                            <option value="Ganjil" {{ ($guru->semester ?? 'Ganjil') === 'Ganjil' ? 'selected' : '' }}>Semester Ganjil</option>
                            <option value="Genap"  {{ ($guru->semester ?? '') === 'Genap'  ? 'selected' : '' }}>Semester Genap</option>
                        </select>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-4 border-t border-zinc-100">
                    <span class="text-[12px] text-zinc-400">Periode saat ini: <strong class="font-medium text-zinc-600">{{ $tahunAjaran }} ({{ $guru->semester ?? 'Ganjil' }})</strong></span>
                    <button type="submit" form="form-profil"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg border border-zinc-200 bg-white hover:bg-zinc-50 text-zinc-800 text-[13px] font-medium transition-colors">
                        <span class="material-symbols-outlined text-[16px] text-zinc-500">save</span>
                        <span>Simpan Akademik</span>
                    </button>
                </div>
            </div>
        </div>

        <div class="h-px bg-zinc-200/70"></div>

        {{-- ── SECTION 3: Sesi & Keluar ── --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-4">
                <h2 class="text-[15px] font-semibold text-zinc-900">Sesi Masuk</h2>
                <p class="text-[13px] text-zinc-500 mt-1 leading-relaxed">
                    Akhiri sesi login Anda pada browser ini jika menggunakan perangkat bersama.
                </p>
            </div>

            <div class="lg:col-span-8 bg-white rounded-xl border border-zinc-200/80 p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex flex-col">
                    <span class="text-[14px] font-semibold text-zinc-900">Keluar dari Portal Guru</span>
                    <span class="text-[12.5px] text-zinc-500 mt-0.5">Anda perlu memasukkan email dan kata sandi kembali untuk masuk.</span>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                    @csrf
                    <button type="submit"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg border border-rose-200 bg-rose-50/70 hover:bg-rose-100/80 text-rose-700 text-[13px] font-medium transition-colors">
                        <span class="material-symbols-outlined text-[16px]">logout</span>
                        <span>Keluar Akun</span>
                    </button>
                </form>
            </div>
        </div>

    </div>
</div>