<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <meta name="csrf-token" content="{{ csrf_token() }}"/>
    <title>Super Admin — Kelola Guru | DebugTIK</title>

    {{-- Fonts & Icons --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" rel="stylesheet" />

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'monospace'],
                    },
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-[#0b0f19] text-slate-100 min-h-screen flex flex-col antialiased selection:bg-sky-500/30 selection:text-sky-300">

    <!-- Top Navigation Header -->
    <header class="sticky top-0 z-40 bg-[#0f172a]/80 backdrop-blur-md border-b border-slate-800/80 px-6 lg:px-10 py-3.5">
        <div class="max-w-7xl mx-auto flex items-center justify-between">
            <div class="flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-sky-500 to-indigo-600 flex items-center justify-center text-white shadow-md shadow-sky-500/20 font-mono font-bold text-sm tracking-wider">
                    TIK
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="font-bold text-base tracking-tight text-white">DebugTIK</span>
                        <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-sky-500/10 text-sky-400 border border-sky-500/20">Control Center</span>
                    </div>
                    <p class="text-xs text-slate-400 font-normal">Super Admin Workspace</p>
                </div>
            </div>

            <div class="flex items-center gap-4">
                <div class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-lg bg-slate-900 border border-slate-800 text-xs text-slate-400">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Admin Active</span>
                </div>
                <form action="{{ route('admin.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-slate-800/80 hover:bg-rose-500/15 text-slate-300 hover:text-rose-400 border border-slate-700/60 hover:border-rose-500/30 text-xs font-semibold transition">
                        <span class="material-symbols-outlined text-[16px]">logout</span>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </div>
    </header>

    <!-- Main Container -->
    <main class="flex-1 max-w-7xl w-full mx-auto p-6 lg:p-10 space-y-8">

        {{-- Toast / Alert Notifikasi --}}
        @if(session('success'))
            <div class="flex items-center gap-3 p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-sm shadow-sm">
                <span class="material-symbols-outlined text-lg">check_circle</span>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        {{-- Page Heading & Summary Stats --}}
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 pb-2 border-b border-slate-800/80">
            <div>
                <h2 class="text-2xl font-extrabold text-white tracking-tight">Manajemen Akun Guru</h2>
                <p class="text-sm text-slate-400 mt-1">Kelola hak akses pengajar untuk kurikulum, bank soal, dan lab interaktif.</p>
            </div>
            <div class="flex items-center gap-3">
                <div class="px-4 py-2.5 rounded-xl bg-slate-900 border border-slate-800 flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-sky-500/10 flex items-center justify-center text-sky-400">
                        <span class="material-symbols-outlined text-lg">school</span>
                    </div>
                    <div>
                        <div class="text-[11px] uppercase tracking-wider text-slate-400 font-semibold">Total Pengajar</div>
                        <div class="text-base font-bold text-white leading-none">{{ $gurus->count() }} Guru</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Grid Content --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            
            {{-- Form Tambah Guru (4 Kolom) --}}
            <div class="lg:col-span-4 bg-[#111827] rounded-2xl border border-slate-800/90 p-6 shadow-xl relative overflow-hidden">
                <div class="flex items-center gap-2.5 pb-4 mb-5 border-b border-slate-800">
                    <span class="material-symbols-outlined text-sky-400 text-xl">person_add</span>
                    <h3 class="font-bold text-base text-white">Tambah Pengajar Baru</h3>
                </div>

                <form action="{{ route('admin.store-guru') }}" method="POST" class="space-y-4">
                    @csrf

                    @if ($errors->any())
                        <div class="p-3.5 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-300 text-xs space-y-1">
                            @foreach ($errors->all() as $error)
                                <div class="flex items-start gap-1.5">
                                    <span class="material-symbols-outlined text-xs mt-0.5">error</span>
                                    <span>{{ $error }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1.5">Nama Lengkap & Gelar</label>
                        <input type="text" name="name" required placeholder="Contoh: Budi Santoso, S.Kom"
                            value="{{ old('name') }}"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900/90 border border-slate-700/80 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-sky-500 focus:ring-1 focus:ring-sky-500 transition">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1.5">Alamat Email Resmi</label>
                        <input type="email" name="email" required placeholder="guru@sekolah.sch.id"
                            value="{{ old('email') }}"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900/90 border border-slate-700/80 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-sky-500 focus:ring-1 focus:ring-sky-500 transition">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1.5">Kata Sandi Awal</label>
                        <div class="relative">
                            <input type="password" id="inputPassword" name="password" required placeholder="Minimal 8 karakter"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900/90 border border-slate-700/80 text-sm text-white placeholder-slate-500 pr-10 focus:outline-none focus:border-sky-500 focus:ring-1 focus:ring-sky-500 transition">
                            <button type="button" onclick="togglePasswordVisibility()" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-200">
                                <span class="material-symbols-outlined text-[18px]" id="eyeIcon">visibility</span>
                            </button>
                        </div>
                    </div>

                    <p class="text-xs text-slate-400">
                        Instansi: {{ \App\Models\Guru::FIXED_SCHOOL }} · Mata pelajaran: {{ \App\Models\Guru::FIXED_SUBJECT }}
                    </p>

                    <button type="submit" class="w-full mt-2 py-3 px-4 rounded-xl bg-gradient-to-r from-sky-500 to-indigo-600 hover:from-sky-400 hover:to-indigo-500 text-white font-semibold text-sm shadow-md shadow-sky-500/20 active:scale-[0.99] transition flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined text-lg">add_circle</span>
                        <span>Buat Akun Guru</span>
                    </button>
                </form>
            </div>

            {{-- Tabel Daftar Guru (8 Kolom) --}}
            <div class="lg:col-span-8 bg-[#111827] rounded-2xl border border-slate-800/90 shadow-xl overflow-hidden flex flex-col">
                <div class="p-6 border-b border-slate-800 flex items-center justify-between">
                    <div>
                        <h3 class="font-bold text-base text-white">Daftar Tenaga Pengajar</h3>
                        <p class="text-xs text-slate-400 mt-0.5">Guru yang memiliki akses masuk ke platform guru.</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="bg-slate-900/70 border-b border-slate-800 text-[11px] uppercase tracking-wider text-slate-400 font-bold">
                                <th class="px-6 py-3.5">Nama Guru</th>
                                <th class="px-6 py-3.5">Email & Kontak</th>
                                <th class="px-6 py-3.5 text-center">Status</th>
                                <th class="px-6 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/60">
                            @forelse($gurus as $guru)
                                <tr class="hover:bg-slate-800/30 transition-colors">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-9 h-9 rounded-full bg-slate-800 border border-slate-700/80 flex items-center justify-center font-bold text-xs text-sky-400">
                                                {{ strtoupper(substr($guru->name, 0, 1)) }}
                                            </div>
                                            <div>
                                                <div class="font-semibold text-slate-100">{{ $guru->name }}</div>
                                                <div class="text-[11px] text-slate-400 font-mono capitalize">{{ $guru->role ?? 'Guru' }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-slate-300 font-mono text-xs">{{ $guru->email }}</td>
                                    <td class="px-6 py-4 text-center">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                            <span>Aktif</span>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button onclick="openPasswordModal({{ $guru->id }}, '{{ addslashes($guru->name) }}')"
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-slate-800/80 hover:bg-sky-500/20 text-slate-300 hover:text-sky-300 border border-slate-700/60 text-xs font-medium transition"
                                                title="Reset Kata Sandi">
                                                <span class="material-symbols-outlined text-[15px]">lock_reset</span>
                                                <span class="hidden sm:inline">Reset</span>
                                            </button>
                                            <form action="{{ route('admin.guru.destroy', $guru->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun guru ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="p-1.5 rounded-lg bg-slate-800/80 hover:bg-rose-500/20 text-slate-400 hover:text-rose-400 border border-slate-700/60 text-xs transition" title="Hapus Akun">
                                                    <span class="material-symbols-outlined text-[15px]">delete</span>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-12 text-center text-slate-500 text-sm">
                                        <div class="flex flex-col items-center justify-center gap-2">
                                            <span class="material-symbols-outlined text-3xl text-slate-600">group_off</span>
                                            <span>Belum ada data guru yang terdaftar.</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </main>

    <!-- Modal Ganti Password Modern -->
    <div id="passwordModal" class="fixed inset-0 bg-black/70 backdrop-blur-sm hidden items-center justify-center p-4 z-50">
        <div class="bg-[#111827] border border-slate-800 p-6 sm:p-7 rounded-2xl w-full max-w-md shadow-2xl relative">
            <div class="flex items-center justify-between pb-4 mb-5 border-b border-slate-800">
                <div class="flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-sky-400">lock_reset</span>
                    <h3 class="font-bold text-base text-white" id="modalTitle">Ganti Password Guru</h3>
                </div>
                <button type="button" onclick="closeModal()" class="text-slate-400 hover:text-white">
                    <span class="material-symbols-outlined text-xl">close</span>
                </button>
            </div>

            <form id="passwordForm" class="space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" id="guruId">

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">Kata Sandi Baru</label>
                    <input type="password" id="newPassword" required placeholder="Minimal 8 karakter"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-sm text-white focus:outline-none focus:border-sky-500 focus:ring-1 focus:ring-sky-500 transition">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">Konfirmasi Kata Sandi Baru</label>
                    <input type="password" id="newPasswordConfirm" required placeholder="Ulangi kata sandi"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-sm text-white focus:outline-none focus:border-sky-500 focus:ring-1 focus:ring-sky-500 transition">
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-slate-800 mt-6">
                    <button type="button" onclick="closeModal()" class="px-4 py-2 text-xs font-semibold text-slate-400 hover:text-white transition">
                        Batal
                    </button>
                    <button type="submit" id="submitBtn" class="px-5 py-2.5 bg-sky-500 hover:bg-sky-400 text-xs font-bold text-white rounded-xl shadow-md shadow-sky-500/20 transition">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function togglePasswordVisibility() {
            const input = document.getElementById("inputPassword");
            const icon = document.getElementById("eyeIcon");
            if (input.type === "password") {
                input.type = "text";
                icon.textContent = "visibility_off";
            } else {
                input.type = "password";
                icon.textContent = "visibility";
            }
        }

        function openPasswordModal(id, name) {
            document.getElementById('guruId').value = id;
            document.getElementById('modalTitle').innerText = 'Ganti Password: ' + name;
            document.getElementById('newPassword').value = '';
            document.getElementById('newPasswordConfirm').value = '';
            document.getElementById('passwordModal').classList.remove('hidden');
            document.getElementById('passwordModal').classList.add('flex');
        }

        function closeModal() {
            document.getElementById('passwordModal').classList.add('hidden');
            document.getElementById('passwordModal').classList.remove('flex');
        }

        document.getElementById('passwordForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const id = document.getElementById('guruId').value;
            const password = document.getElementById('newPassword').value;
            const password_confirmation = document.getElementById('newPasswordConfirm').value;

            if (password !== password_confirmation) {
                alert('Konfirmasi kata sandi tidak cocok!');
                return;
            }

            const res = await fetch(`/admin/guru/${id}/password`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ password, password_confirmation })
            });

            const data = await res.json();
            if (data.success) {
                alert('Kata sandi berhasil diperbarui.');
                closeModal();
            } else {
                alert(Array.isArray(data.message) ? data.message.join('\n') : data.message);
            }
        });
    </script>
</body>
</html>
