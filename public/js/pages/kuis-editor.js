/**
 * kuis-editor.js — DebugTIK Kelola Soal Kuis
 */

const ALL_HURUF = ["a", "b", "c", "d", "e", "f"];
const MIN_VISIBLE_OPSI_COUNT = 4;
let visibleOpsiCount = MIN_VISIBLE_OPSI_COUNT;

// Event listener pembatas input poin otomatis ke max 100
document.addEventListener("DOMContentLoaded", () => {
    const poinInput = document.getElementById("f-poin");
    if (poinInput) {
        poinInput.addEventListener("input", function () {
            if (parseInt(this.value) > 100) this.value = 100;
            if (parseInt(this.value) < 1 && this.value !== "") this.value = 1;
        });
    }
    renderOpsiVisibility();
});

// ─── MANAJEMEN OPSI DINAMIS (A -> B -> C -> D -> E -> F) ─────────────────────
function tambahOpsi() {
    if (typeof isKuisPublished !== "undefined" && isKuisPublished) return;
    if (visibleOpsiCount >= ALL_HURUF.length) return;
    visibleOpsiCount++;
    renderOpsiVisibility();

    // Auto-fokus ke input opsi yang baru ditambahkan
    const baruHuruf = ALL_HURUF[visibleOpsiCount - 1];
    document.getElementById(`opsi-${baruHuruf}`)?.focus();
}

function hapusOpsiTerakhir() {
    if (typeof isKuisPublished !== "undefined" && isKuisPublished) return;
    if (visibleOpsiCount <= MIN_VISIBLE_OPSI_COUNT) return;
    const hurufDihapus = ALL_HURUF[visibleOpsiCount - 1];

    // Bersihkan isi, penjelasan, gambar, dan status kunci dari opsi yang dihapus
    const oEl = document.getElementById(`opsi-${hurufDihapus}`);
    const pEl = document.getElementById(`penj-${hurufDihapus}`);
    if (oEl) oEl.value = "";
    if (pEl) pEl.value = "";
    removeOpsiImage(hurufDihapus);
    _deselect(hurufDihapus);

    // Perbarui nilai f-kunci jika opsi yang dihapus sebelumnya terpilih sebagai kunci
    const selected = ALL_HURUF.map((h) => h.toUpperCase()).filter((h) => {
        const t = document.getElementById(`tile-${h.toLowerCase()}`);
        return t && t.classList.contains("border-emerald-500");
    });
    document.getElementById("f-kunci").value = selected.length
        ? JSON.stringify(selected)
        : "";

    visibleOpsiCount--;
    renderOpsiVisibility();
}

function renderOpsiVisibility() {
    ALL_HURUF.forEach((h, idx) => {
        const tile = document.getElementById(`tile-${h}`);
        const removeBtn = document.getElementById(`remove-opsi-${h}`);
        if (!tile) return;

        if (idx < visibleOpsiCount) {
            tile.classList.remove("hidden");
            tile.classList.add("flex");
        } else {
            tile.classList.add("hidden");
            tile.classList.remove("flex");
        }

        // Tombol hapus (x) hanya muncul pada opsi terakhir jika jumlah opsi > 1
        if (removeBtn) {
            const isLastRemovable =
                idx === visibleOpsiCount - 1 &&
                visibleOpsiCount > MIN_VISIBLE_OPSI_COUNT;
            removeBtn.classList.toggle("hidden", !isLastRemovable);
            removeBtn.classList.toggle("flex", isLastRemovable);
        }
    });

    // Atur tombol "+ Tambah Opsi"
    const btnTambah = document.getElementById("btn-tambah-opsi");
    const labelTambah = document.getElementById("btn-tambah-opsi-label");
    const countLabel = document.getElementById("opsi-count-label");

    if (countLabel) {
        countLabel.textContent = `${visibleOpsiCount} dari ${ALL_HURUF.length} opsi`;
    }

    if (btnTambah) {
        if (visibleOpsiCount >= ALL_HURUF.length) {
            btnTambah.classList.add("hidden");
            btnTambah.classList.remove("flex");
        } else {
            btnTambah.classList.remove("hidden");
            btnTambah.classList.add("flex");
            const nextLetter = ALL_HURUF[visibleOpsiCount].toUpperCase();
            if (labelTambah) {
                labelTambah.textContent = `Tambah Opsi ${nextLetter}`;
            }
        }
    }
}

function setTipe(tipe) {
    document.getElementById("f-tipe").value = tipe;

    document.querySelectorAll(".tipe-btn").forEach((btn) => {
        const isActive = btn.dataset.tipe === tipe;
        btn.classList.toggle("bg-zinc-900", isActive);
        btn.classList.toggle("text-white", isActive);
        btn.classList.toggle("border-zinc-900", isActive);
        btn.classList.toggle("font-semibold", isActive);
        btn.classList.toggle("text-zinc-600", !isActive);
        btn.classList.toggle("border-zinc-200", !isActive);
    });

    const opsiSection = document.getElementById("opsi-section");
    const essaySection = document.getElementById("essay-section");
    const hint = document.getElementById("opsi-hint");
    const isMulti = tipe === "multiple_answer";
    const isEssay = tipe === "essay";

    opsiSection.classList.toggle("hidden", isEssay);
    opsiSection.classList.toggle("flex", !isEssay);
    essaySection.classList.toggle("hidden", !isEssay);
    essaySection.classList.toggle("flex", isEssay);

    ALL_HURUF.forEach((h) => {
        const badge = document.getElementById(`badge-${h}`);
        if (!badge) return;
        if (isMulti) {
            badge.classList.remove("rounded-lg");
            badge.classList.add("rounded-md");
        } else {
            badge.classList.add("rounded-lg");
            badge.classList.remove("rounded-md");
        }
    });

    if (hint) {
        hint.innerText = isMulti
            ? "Klik kartu opsi untuk memilih satu atau lebih jawaban benar"
            : "Klik kartu opsi untuk menandai jawaban benar";
    }

    clearKunci();
}

function onTipeChange() {
    setTipe(document.getElementById("f-tipe").value);
}

function clearKunci() {
    ALL_HURUF.forEach((h) => _deselect(h));
    document.getElementById("f-kunci").value = "";
}

function _select(hl) {
    const tile = document.getElementById(`tile-${hl}`);
    const badge = document.getElementById(`badge-${hl}`);
    const statusText = document.getElementById(`status-text-${hl}`);
    if (!tile || !badge) return;

    const letter = badge.querySelector(".opsi-badge-letter");
    const check = badge.querySelector(".opsi-badge-check");

    tile.classList.add(
        "border-emerald-500",
        "bg-emerald-50/30",
        "ring-2",
        "ring-emerald-500/15",
    );
    tile.classList.remove("border-zinc-200/90");
    badge.classList.add("bg-emerald-600", "border-emerald-600");
    badge.classList.remove("border-zinc-200", "bg-zinc-50");
    if (letter) letter.classList.add("hidden");
    if (check) check.classList.remove("hidden");
    if (statusText) {
        statusText.textContent = "Jawaban Benar";
        statusText.classList.remove("text-zinc-400");
        statusText.classList.add("text-emerald-600", "font-semibold");
    }
}

function _deselect(hl) {
    const tile = document.getElementById(`tile-${hl}`);
    const badge = document.getElementById(`badge-${hl}`);
    const statusText = document.getElementById(`status-text-${hl}`);
    if (!tile || !badge) return;

    const letter = badge.querySelector(".opsi-badge-letter");
    const check = badge.querySelector(".opsi-badge-check");

    tile.classList.remove(
        "border-emerald-500",
        "bg-emerald-50/30",
        "ring-2",
        "ring-emerald-500/15",
    );
    tile.classList.add("border-zinc-200/90");
    badge.classList.remove("bg-emerald-600", "border-emerald-600");
    badge.classList.add("border-zinc-200", "bg-zinc-50");
    if (letter) letter.classList.remove("hidden");
    if (check) check.classList.add("hidden");
    if (statusText) {
        statusText.textContent = `Pilihan ${hl.toUpperCase()}`;
        statusText.classList.add("text-zinc-400");
        statusText.classList.remove("text-emerald-600", "font-semibold");
    }
}

function toggleOpsiKunci(huruf) {
    if (typeof isKuisPublished !== "undefined" && isKuisPublished) return;
    const tipe = document.getElementById("f-tipe").value;
    const hl = huruf.toLowerCase();
    const tile = document.getElementById(`tile-${hl}`);
    const isOn = tile.classList.contains("border-emerald-500");

    if (tipe !== "multiple_answer") {
        clearKunci();
        _select(hl);
        document.getElementById("f-kunci").value = JSON.stringify([huruf]);
    } else {
        if (isOn) {
            _deselect(hl);
        } else {
            _select(hl);
        }
        const selected = ALL_HURUF.map((h) => h.toUpperCase()).filter((h) => {
            const t = document.getElementById(`tile-${h.toLowerCase()}`);
            return t && t.classList.contains("border-emerald-500");
        });
        document.getElementById("f-kunci").value = JSON.stringify(selected);
    }
}

function toggleWaktuField(enabled) {
    const waktuInput = document.getElementById("f-waktu");
    if (enabled) {
        if (Number(waktuInput.value) <= 0) waktuInput.value = 30;
        waktuInput.disabled = false;
        waktuInput.classList.remove("opacity-50", "cursor-not-allowed");
    } else {
        waktuInput.disabled = true;
        waktuInput.classList.add("opacity-50", "cursor-not-allowed");
        waktuInput.value = 0;
    }
}

// ─── PANEL KIRI: highlight soal aktif ─────────────────────────────────────────
function setActiveCard(id) {
    document.querySelectorAll(".soal-item").forEach((el) => {
        el.classList.remove("border-secondary", "bg-secondary/5", "active");
        el.classList.add("border-transparent");
    });
    if (id) {
        const el = document.querySelector(`.soal-item[data-id="${id}"]`);
        if (el) {
            el.classList.remove("border-transparent");
            el.classList.add("border-secondary", "bg-secondary/5", "active");
        }
    }
}

// ─── LOAD SOAL KE FORM ────────────────────────────────────────────────────────
function loadSoalToForm(id) {
    const soal = soalData[id];
    if (!soal) {
        return;
    }

    showFormWrapper();
    setActiveCard(id);

    document.getElementById("f-db-id").value = soal.id;
    document.getElementById("f-id-soal").value = soal.id_soal;
    const disp = document.getElementById("f-id-soal-display");
    if (disp) {
        disp.textContent = soal.id_soal;
    }
    document.getElementById("f-pertanyaan").value = soal.pertanyaan;
    document.getElementById("f-poin").value = soal.poin;
    const waktuAktif = Number(soal.waktu) > 0;
    document.getElementById("f-waktu").value = waktuAktif ? soal.waktu : 30;
    const waktuAktifCheckbox = document.getElementById("f-waktu-aktif");
    const waktuInput = document.getElementById("f-waktu");
    waktuAktifCheckbox.checked = waktuAktif;
    waktuInput.disabled = !waktuAktif;
    waktuInput.classList.toggle("opacity-50", !waktuAktif);
    waktuInput.classList.toggle("cursor-not-allowed", !waktuAktif);
    document.getElementById("btn-hapus").classList.remove("hidden");
    document.getElementById("btn-hapus").classList.add("inline-flex");

    setTipe(soal.tipe);
    loadSoalAttachments(soal.id);
    loadOpsiImages(soal.id);

    if (soal.tipe !== "essay") {
        const opsi = Array.isArray(soal.opsi_jawaban)
            ? soal.opsi_jawaban
            : soal.opsi_jawaban
              ? JSON.parse(soal.opsi_jawaban)
              : [];
        const penj = Array.isArray(soal.penjelasan_opsi)
            ? soal.penjelasan_opsi
            : soal.penjelasan_opsi
              ? JSON.parse(soal.penjelasan_opsi)
              : [];
        // Tampilkan jumlah opsi sesuai yang tersimpan pada soal
        visibleOpsiCount = Math.max(
            MIN_VISIBLE_OPSI_COUNT,
            Math.min(ALL_HURUF.length, opsi.length),
        );
        renderOpsiVisibility();

        ALL_HURUF.forEach((h, i) => {
            const oEl = document.getElementById(`opsi-${h}`);
            const pEl = document.getElementById(`penj-${h}`);
            if (oEl) oEl.value = opsi[i] || "";
            if (pEl) pEl.value = penj[i] || "";
        });

        const kunci = Array.isArray(soal.kunci_jawaban)
            ? soal.kunci_jawaban
            : soal.kunci_jawaban
              ? JSON.parse(soal.kunci_jawaban)
              : [];
        const hurufIdx = { A: 0, B: 1, C: 2, D: 3, E: 4, F: 5 };
        kunci.forEach((k) => {
            const huruf = Object.keys(hurufIdx).find(
                (h) => h === k || opsi[hurufIdx[h]] === k,
            );
            if (huruf) {
                _select(huruf.toLowerCase());
            }
        });
        document.getElementById("f-kunci").value = JSON.stringify(kunci);
    } else {
        visibleOpsiCount = MIN_VISIBLE_OPSI_COUNT;
        renderOpsiVisibility();
        document.getElementById("f-essay-panduan").value =
            soal.kunci_jawaban?.[0] || "";
    }
}

function newSoal() {
    resetForm();
    showFormWrapper();
    setActiveCard(null);
    document.getElementById("f-pertanyaan").focus();
}

function resetForm() {
    document.getElementById("soal-form").reset();
    document.getElementById("f-db-id").value = "";
    document.getElementById("f-id-soal").value = "";
    const disp = document.getElementById("f-id-soal-display");
    if (disp) {
        disp.textContent = "auto";
    }
    document.getElementById("f-kunci").value = "";
    document.getElementById("f-poin").value = "25";
    document.getElementById("f-waktu").value = "30";
    document.getElementById("btn-hapus").classList.add("hidden");
    document.getElementById("btn-hapus").classList.remove("inline-flex");
    document.querySelectorAll(".dup-hint").forEach((el) => {
        el.textContent = "";
    });

    // Kembalikan ke Opsi A saja
    visibleOpsiCount = MIN_VISIBLE_OPSI_COUNT;
    renderOpsiVisibility();

    clearSoalAttachments();
    clearOpsiImages();
    setTipe("pilihan_ganda");
}

function showFormWrapper() {
    document.getElementById("form-empty-state").classList.add("hidden");
    const w = document.getElementById("soal-form-wrapper");
    w.classList.remove("hidden");
    w.classList.add("flex");
}

// ─── SIMPAN SOAL ──────────────────────────────────────────────────────────────
function handleSimpan(e) {
    e.preventDefault();
    if (typeof isKuisPublished !== "undefined" && isKuisPublished) {
        showToast("Kuis aktif. Tarik ke Draft untuk mengubah soal.", "error");
        return;
    }
    const dbId = document.getElementById("f-db-id").value;
    const isEdit = dbId !== "";
    const tipe = document.getElementById("f-tipe").value;

    let opsi = null,
        penj = null,
        kunci = [""];

    if (tipe !== "essay") {
        const opsiByHuruf = ALL_HURUF.slice(0, visibleOpsiCount).map((h) => ({
            huruf: h.toUpperCase(),
            teks: document.getElementById(`opsi-${h}`)?.value.trim() || "",
            penjelasan:
                document.getElementById(`penj-${h}`)?.value.trim() || "",
            hasImage: Boolean(_opsiPendingImages[h] || _opsiSavedImages[h]),
            isSelected:
                document
                    .getElementById(`tile-${h}`)
                    ?.classList.contains("border-emerald-500") || false,
        }));
        const opsiAktif = opsiByHuruf.filter(
            (o) => o.teks !== "" || o.hasImage,
        );
        const opsiTerpilih = opsiByHuruf.filter((o) => o.isSelected);

        if (!opsiTerpilih.length) {
            showToast("Pilih minimal satu jawaban benar", "error");
            return;
        }
        if (opsiAktif.length < 2) {
            showToast(
                "Isi atau tambahkan gambar pada minimal 2 opsi jawaban",
                "error",
            );
            return;
        }
        if (opsiTerpilih.some((o) => !opsiAktif.includes(o))) {
            showToast(
                "Opsi yang ditandai benar harus berisi teks atau gambar",
                "error",
            );
            return;
        }

        opsi = opsiAktif.map((o) => o.teks);
        penj = opsiAktif.map((o) => o.penjelasan);
        kunci = opsiTerpilih.map((o) => {
            const index = opsiAktif.indexOf(o);
            return o.teks || String.fromCharCode(65 + index);
        });

        // Validasi poin maksimal 100
        const poin = parseInt(document.getElementById("f-poin").value);
        if (poin < 1 || poin > 100) {
            showToast("Poin harus antara 1 – 100", "error");
            return;
        }
    } else {
        const panduan = document.getElementById("f-essay-panduan").value.trim();
        kunci = panduan ? [panduan] : [""];
    }

    const body = {
        kuis_settings_id:
            document.getElementById("f-kuis-settings-id")?.value || "",
        tipe,
        pertanyaan: document.getElementById("f-pertanyaan").value,
        opsi_jawaban: opsi,
        kunci_jawaban: kunci,
        penjelasan_opsi: penj,
        poin: document.getElementById("f-poin").value,
        waktu: document.getElementById("f-waktu-aktif").checked
            ? document.getElementById("f-waktu").value
            : null,
    };

    const url = isEdit ? `/api/kuis/${dbId}` : "/api/kuis";
    const method = isEdit ? "PUT" : "POST";
    const btn = document.getElementById("btn-simpan");
    btn.disabled = true;

    fetch(url, {
        method,
        headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": CSRF },
        body: JSON.stringify(body),
    })
        .then(async (r) => {
            if (checkSession(r)) return;
            const data = await r.json();
            if (!r.ok) {
                const err = data.errors
                    ? Object.values(data.errors).flat().join(", ")
                    : data.message || `HTTP ${r.status}`;
                showToast(err, "error");
                return;
            }
            if (data.success) {
                showToast(
                    isEdit
                        ? "Soal diperbarui"
                        : "Soal disimpan: " + data.data.id_soal,
                );
                if (_soalPendingFiles.length) {
                    await uploadSoalAttachments(data.data.id);
                }
                if (ALL_HURUF.some((h) => _opsiPendingImages[h])) {
                    await uploadOpsiImages(data.data.id);
                }
                updateSoalData(data.data, isEdit);
                if (!isEdit) {
                    const disp = document.getElementById("f-id-soal-display");
                    if (disp) {
                        disp.textContent = data.data.id_soal;
                    }
                    newSoal();
                }
            } else {
                const err = data.errors
                    ? Object.values(data.errors).flat().join(", ")
                    : data.message || "Gagal";
                showToast(err, "error");
            }
        })
        .catch((err) => showToast("Error: " + err.message, "error"))
        .finally(() => {
            btn.disabled = false;
        });
}

// ─── UPDATE PANEL KIRI ────────────────────────────────────────────────────────
function updateSoalData(soal, isEdit) {
    soalData[soal.id] = soal;

    const tipeBadge = {
        pilihan_ganda: ["bg-primary/10 text-primary", "PG"],
        multiple_answer: ["bg-secondary/10 text-secondary", "Multi"],
        essay: ["bg-tertiary/10 text-tertiary", "Essay"],
    };
    const [badgeClass, badgeLabel] =
        tipeBadge[soal.tipe] ?? tipeBadge["pilihan_ganda"];

    if (isEdit) {
        const card = document.querySelector(`.soal-item[data-id="${soal.id}"]`);
        if (card) {
            card.querySelector("p").innerText = soal.pertanyaan;
            const codeInlines = card.querySelectorAll(".font-code-inline");
            if (codeInlines[1]) {
                codeInlines[1].innerText = soal.id_soal;
            }
            const allBadges = card.querySelectorAll(".font-label-badge");
            let timerBadge = null;
            allBadges.forEach((b) => {
                if (b.querySelector(".material-symbols-outlined"))
                    timerBadge = b;
            });

            if (timerBadge) {
                const waktuText =
                    Number(soal.waktu) > 0 ? `${soal.waktu}s` : "Nonaktif";
                timerBadge.innerHTML = `<span class="material-symbols-outlined text-[12px]">timer</span> ${waktuText}`;
            }
            const poinBadges = card.querySelectorAll(".font-label-badge");
            poinBadges[poinBadges.length - 1].innerText = soal.poin + " poin";
        }
    } else {
        document.getElementById("empty-state")?.remove();
        const list = document.getElementById("soal-list");
        const count = list.querySelectorAll(".soal-item").length + 1;
        const div = document.createElement("div");
        div.className =
            "soal-item rounded-xl p-space-sm bg-surface-container-low hover:bg-surface-container cursor-pointer transition-colors border-2 border-transparent";
        div.setAttribute("data-id", soal.id);
        div.setAttribute("onclick", `loadSoalToForm(${soal.id})`);
        div.innerHTML = `
            <div class="flex items-start justify-between gap-2">
                <div class="flex items-center gap-space-xs flex-shrink-0">
                    <span class="w-6 h-6 rounded-md bg-surface-container-high flex items-center justify-center font-code-inline text-code-inline font-bold text-on-surface-variant">${count}</span>
                    <span class="px-1.5 py-0.5 rounded-md ${badgeClass} font-label-badge text-label-badge font-bold">${badgeLabel}</span>
                </div>
                <button onclick="event.stopPropagation(); deleteSoal(${soal.id}, this)"
                    class="w-6 h-6 rounded-lg flex items-center justify-center text-on-surface-variant hover:bg-error-container hover:text-error transition-colors flex-shrink-0">
                    <span class="material-symbols-outlined text-[14px]">delete</span>
                </button>
            </div>
            <p class="font-body-sm text-body-sm text-on-surface mt-space-xs line-clamp-2">${soal.pertanyaan}</p>
            <div class="flex items-center justify-between mt-space-xs">
                <span class="font-code-inline text-code-inline text-outline">${soal.id_soal}</span>
                <div class="flex items-center gap-space-md">
                    <span class="font-label-badge text-label-badge text-on-surface-variant flex items-center gap-space-2xs">
                        <span class="material-symbols-outlined text-[12px]">timer</span>
                        ${Number(soal.waktu) > 0 ? `${soal.waktu}s` : "Nonaktif"}
                    </span>
                    <span class="font-label-badge text-label-badge text-on-surface-variant">${soal.poin} poin</span>
                </div>
            </div>`;
        list.appendChild(div);
    }

    updateCounter();
}

function updateCounter() {
    const count = document.querySelectorAll(".soal-item").length;
    const totalPoin = Object.values(soalData).reduce(
        (s, d) => s + (parseInt(d.poin) || 0),
        0,
    );
    document.getElementById("soal-counter").innerText = count + " soal";
    document.getElementById("total-poin").innerText = totalPoin;

    const kkmRow = document.getElementById("kkm-row");
    const poinEl = document.getElementById("poin-kkm");
    const kkmVal = parseInt(document.getElementById("s-kkm")?.value) || 0;
    if (poinEl && kkmRow && !kkmRow.classList.contains("hidden")) {
        poinEl.textContent =
            "≥ " + Math.round((totalPoin * kkmVal) / 100) + " poin";
    }
}

// ─── HAPUS SOAL ───────────────────────────────────────────────────────────────
function deleteSoal(id) {
    if (typeof isKuisPublished !== "undefined" && isKuisPublished) {
        showToast("Kuis aktif. Tarik ke Draft untuk menghapus soal.", "error");
        return;
    }
    if (!confirm("Hapus soal ini?")) {
        return;
    }
    fetch(`/api/kuis/${id}`, {
        method: "DELETE",
        headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": CSRF },
    })
        .then(async (r) => {
            if (checkSession(r)) return;
            const data = await r.json();
            if (data.success) {
                showToast("Soal dihapus");
                delete soalData[id];
                document.querySelector(`.soal-item[data-id="${id}"]`)?.remove();
                updateCounter();
                renumberCards();
                if (document.getElementById("f-db-id").value == id) {
                    resetForm();
                }
            } else {
                showToast(data.message || "Gagal menghapus", "error");
            }
        })
        .catch((err) => showToast("Error: " + err.message, "error"));
}

function deleteSoalFromForm() {
    const id = document.getElementById("f-db-id").value;
    if (!id) {
        return;
    }
    deleteSoal(id);
}

function renumberCards() {
    document.querySelectorAll(".soal-item").forEach((el, i) => {
        const numEl = el.querySelector(".w-6.h-6");
        if (numEl) {
            numEl.innerText = i + 1;
        }
    });
}

// ─── SETTINGS PANEL ───────────────────────────────────────────────────────────
function toggleSettings() {
    const panel = document.getElementById("settings-panel");
    const summary = document.getElementById("settings-summary");
    const chevron = document.getElementById("settings-chevron");
    const isOpen = panel.classList.contains("flex");

    if (isOpen) {
        panel.classList.replace("flex", "hidden");
        summary?.classList.remove("hidden");
        chevron.style.transform = "rotate(180deg)";
    } else {
        panel.classList.replace("hidden", "flex");
        summary?.classList.add("hidden");
        chevron.style.transform = "";
    }
}

function saveSettings(e) {
    e.preventDefault();
    if (typeof isKuisPublished !== "undefined" && isKuisPublished) {
        showToast("Kuis aktif. Tarik ke Draft untuk mengubah pengaturan.", "error");
        return;
    }
    const btn = document.getElementById("btn-save-settings");
    btn.disabled = true;
    btn.innerHTML =
        '<span class="material-symbols-outlined text-[18px] animate-spin">sync</span> Menyimpan...';

    const body = {
        settings_id: document.getElementById("s-settings-id")?.value || "",
        nama_kuis: document.getElementById("s-nama-kuis").value.trim(),
        kkm: document.getElementById("s-kkm").value,
        acak_soal: document.getElementById("s-acak-soal").checked,
        acak_jawaban: document.getElementById("s-acak-jawaban").checked,
        feedback_langsung: document.getElementById("s-feedback-langsung").checked,
        tampilkan_pembahasan: document.getElementById("s-tampilkan-pembahasan").checked,
    };

    fetch("/api/kuis/settings", {
        method: "POST",
        headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": CSRF },
        body: JSON.stringify(body),
    })
        .then(async (r) => {
            if (checkSession(r)) return;
            const data = await r.json();
            if (data.success) {
                showToast("Pengaturan kuis disimpan");
                const s = data.data;
                const idGroup = document.createElement("div");
                idGroup.className = "flex items-center gap-space-xs";
                const idIcon = document.createElement("span");
                idIcon.className = "material-symbols-outlined text-outline text-[14px]";
                idIcon.textContent = "badge";
                const idText = document.createElement("span");
                idText.className =
                    "font-code-inline text-code-inline text-on-surface font-semibold";
                idText.textContent = s.id_kuis;
                const copyButton = document.createElement("button");
                copyButton.type = "button";
                copyButton.className = "text-outline hover:text-on-surface";
                copyButton.dataset.copyText = s.id_kuis;
                copyButton.setAttribute("aria-label", "Salin ID kuis");
                copyButton.addEventListener("click", () =>
                    copyGeneratedId(copyButton),
                );
                copyButton.innerHTML =
                    '<span class="material-symbols-outlined text-[16px]">content_copy</span>';
                idGroup.append(idIcon, idText, copyButton);

                const kkmGroup = document.createElement("div");
                kkmGroup.className =
                    "flex items-center gap-space-2xs text-on-surface-variant";
                const kkmIcon = document.createElement("span");
                kkmIcon.className =
                    "material-symbols-outlined text-[14px]";
                kkmIcon.textContent = "school";
                const kkmText = document.createElement("span");
                kkmText.className = "font-body-sm text-body-sm";
                kkmText.textContent = `KKM ${s.kkm}%`;
                kkmGroup.append(kkmIcon, kkmText);

                const summary = document.getElementById("settings-summary");
                summary.replaceChildren(idGroup, kkmGroup);
                summary.className =
                    "flex items-center gap-space-md px-space-md pb-space-sm";

                const statusBadge = document.querySelector(
                    "#btn-settings-toggle .rounded-full",
                );
                if (statusBadge) {
                    statusBadge.textContent = "Tersimpan";
                    statusBadge.className =
                        "px-2 py-0.5 rounded-full bg-tertiary/10 text-tertiary font-label-badge text-label-badge font-semibold";
                }

                const poinEl = document.getElementById("poin-kkm");
                const kkmRow = document.getElementById("kkm-row");
                const kkmLabel = document.getElementById("kkm-label");
                if (poinEl) {
                    const totalPoin =
                        parseInt(
                            document.getElementById("total-poin").textContent,
                        ) || 0;
                    poinEl.textContent =
                        "≥ " + Math.round((totalPoin * s.kkm) / 100) + " poin";
                }
                if (kkmLabel) {
                    kkmLabel.textContent = "Lulus jika ≥ KKM " + s.kkm + "%";
                }
                if (kkmRow) {
                    kkmRow.classList.remove("hidden");
                }

                document.querySelectorAll("[data-add-soal]").forEach((btnSoal) => {
                    btnSoal.disabled = false;
                    btnSoal.classList.remove(
                        "opacity-50",
                        "cursor-not-allowed",
                    );
                    btnSoal.title = "";
                });

                toggleSettings();
            } else {
                const err = data.errors
                    ? Object.values(data.errors).flat().join(", ")
                    : data.message || "Gagal";
                showToast(err, "error");
            }
        })
        .catch((err) => showToast("Error: " + err.message, "error"))
        .finally(() => {
            btn.disabled = false;
            btn.innerHTML =
                '<span class="material-symbols-outlined text-[18px]">save</span> Simpan Pengaturan';
        });
}

// ─── PUBLISH / UNPUBLISH ──────────────────────────────────────────────────────
function publishKuis() {
    if (
        !confirm(
            "Publish kuis ini? Siswa akan bisa mengerjakan kuis setelah dipublish.",
        )
    ) {
        return;
    }
    const btn = document.getElementById("btn-publish");
    btn.disabled = true;
    btn.innerHTML =
        '<span class="material-symbols-outlined text-[16px]">sync</span><span class="hidden sm:inline">Memproses...</span>';

    fetch(`/api/kuis/publish/${MATERI_ID_PAGE}`, {
        method: "POST",
        headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": CSRF },
    })
        .then(async (r) => {
            if (checkSession(r)) return;
            const data = await r.json();
            if (data.success) {
                showToast(data.message, "success");
                _updatePublishUI("published", data.published_at);
            } else {
                showToast(data.message || "Gagal publish", "error");
                btn.disabled = false;
                btn.innerHTML =
                    '<span class="material-symbols-outlined text-[16px]">publish</span><span class="hidden sm:inline">Publish Kuis</span>';
            }
        })
        .catch((err) => {
            showToast("Error: " + err.message, "error");
            btn.disabled = false;
            btn.innerHTML =
                '<span class="material-symbols-outlined text-[16px]">publish</span><span class="hidden sm:inline">Publish Kuis</span>';
        });
}

function unpublishKuis() {
    if (
        !confirm(
            "Tarik kuis ke Draft? Siswa tidak akan bisa mengerjakan kuis selama dalam Draft.",
        )
    ) {
        return;
    }
    const btn = document.getElementById("btn-publish");
    btn.disabled = true;
    btn.innerHTML =
        '<span class="material-symbols-outlined text-[16px]">sync</span><span class="hidden sm:inline">Memproses...</span>';

    fetch(`/api/kuis/unpublish/${MATERI_ID_PAGE}`, {
        method: "POST",
        headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": CSRF },
    })
        .then(async (r) => {
            if (checkSession(r)) return;
            const data = await r.json();
            if (data.success) {
                showToast(data.message, "success");
                _updatePublishUI("draft", null);
            } else {
                showToast(data.message || "Gagal", "error");
                btn.disabled = false;
                btn.innerHTML =
                    '<span class="material-symbols-outlined text-[16px]">unpublished</span><span class="hidden sm:inline">Tarik ke Draft</span>';
            }
        })
        .catch((err) => {
            showToast("Error: " + err.message, "error");
            btn.disabled = false;
            btn.innerHTML =
                '<span class="material-symbols-outlined text-[16px]">unpublished</span><span class="hidden sm:inline">Tarik ke Draft</span>';
        });
}

function _updatePublishUI(status) {
    const isPublished = status === "published";
    if (typeof isKuisPublished !== "undefined") {
        isKuisPublished = isPublished;
    }
    const btn = document.getElementById("btn-publish");
    const badge = document.getElementById("status-badge");
    const settingsBadge = document.getElementById("settings-status-badge");
    const btnSoal = document.querySelectorAll("[data-add-soal]");
    const btnSave = document.getElementById("btn-save-settings");
    const inputs = document.querySelectorAll(
        "#s-nama-kuis, #s-waktu, #s-satuan, #s-kkm, #s-acak-soal, #s-acak-jawaban, #s-feedback-langsung, #s-tampilkan-pembahasan",
    );

    if (isPublished) {
        btn.className =
            "flex shrink-0 items-center gap-space-xs px-space-md py-space-xs rounded-xl border-2 border-error/40 text-error hover:bg-error-container font-body-sm text-body-sm font-semibold transition-all whitespace-nowrap";
        btn.setAttribute("onclick", "unpublishKuis()");
        btn.setAttribute("aria-label", "Tarik kuis ke Draft");
        btn.title = "Tarik ke Draft";
        btn.innerHTML =
            '<span class="material-symbols-outlined text-[16px]">unpublished</span><span class="hidden sm:inline">Tarik ke Draft</span>';
    } else {
        btn.className =
            "flex shrink-0 items-center gap-space-xs px-space-md py-space-xs rounded-xl bg-tertiary text-on-tertiary font-body-sm text-body-sm font-semibold hover:opacity-90 transition-opacity shadow-sm whitespace-nowrap";
        btn.setAttribute("onclick", "publishKuis()");
        btn.setAttribute("aria-label", "Publish Kuis");
        btn.title = "Publish Kuis";
        btn.innerHTML =
            '<span class="material-symbols-outlined text-[16px]">publish</span><span class="hidden sm:inline">Publish Kuis</span>';
    }
    btn.disabled = false;

    if (badge) {
        badge.innerHTML = isPublished
            ? '<span class="w-2 h-2 rounded-full bg-tertiary animate-pulse"></span><span class="font-label-badge text-label-badge text-tertiary font-bold">PUBLISHED</span>'
            : '<span class="w-2 h-2 rounded-full bg-outline"></span><span class="font-label-badge text-label-badge text-outline font-bold">DRAFT</span>';
        badge.className = isPublished
            ? "hidden lg:flex shrink-0 items-center gap-space-xs px-space-sm py-space-2xs rounded-full bg-tertiary/10 border border-tertiary/30 whitespace-nowrap"
            : "hidden lg:flex shrink-0 items-center gap-space-xs px-space-sm py-space-2xs rounded-full bg-outline/10 border border-outline/20 whitespace-nowrap";
    }

    if (settingsBadge) {
        settingsBadge.textContent = isPublished ? "Published" : "Draft";
        settingsBadge.className = isPublished
            ? "px-2 py-0.5 rounded-full bg-tertiary/10 text-tertiary font-label-badge text-label-badge font-semibold"
            : "px-2 py-0.5 rounded-full bg-outline/10 text-outline font-label-badge text-label-badge font-semibold";
    }

    const publishedAlert = document.getElementById("published-alert");
    if (publishedAlert) {
        publishedAlert.classList.toggle("hidden", !isPublished);
    }

    const settingsPublishedAlert = document.getElementById(
        "settings-published-alert",
    );
    if (settingsPublishedAlert) {
        settingsPublishedAlert.classList.toggle("hidden", !isPublished);
        settingsPublishedAlert.classList.toggle("flex", isPublished);
    }

    inputs.forEach((el) => {
        el.disabled = isPublished;
    });
    if (btnSave) {
        btnSave.disabled = isPublished;
    }

    btnSoal.forEach((button) => {
        button.disabled = isPublished;
        button.classList.toggle("opacity-50", isPublished);
        button.classList.toggle("cursor-not-allowed", isPublished);
        button.title = isPublished ? "Tarik ke Draft untuk menambah soal" : "";
    });

    document.querySelectorAll(".soal-item button").forEach((b) => {
        b.disabled = isPublished;
        b.classList.toggle("opacity-30", isPublished);
    });

    const btnHapus = document.getElementById("btn-hapus");
    const btnSimpan = document.getElementById("btn-simpan");
    if (btnHapus) {
        btnHapus.disabled = isPublished;
    }
    if (btnSimpan) {
        btnSimpan.disabled = isPublished;
    }

    const readOnlySelectors = [
        "#f-pertanyaan",
        "#f-poin",
        "#f-waktu",
        "#f-waktu-aktif",
        "#f-essay-panduan",
        "#soal-file-input",
        "#opsi-grid input",
        "#opsi-grid button",
        "#type-toolbar button",
        "#type-toolbar input",
    ];
    document.querySelectorAll(readOnlySelectors.join(",")).forEach((el) => {
        el.disabled = isPublished;
        el.classList.toggle("opacity-50", isPublished);
        el.classList.toggle("cursor-not-allowed", isPublished);
    });

    document.querySelectorAll(".opsi-tile").forEach((tile) => {
        tile.classList.toggle("pointer-events-none", isPublished);
        tile.classList.toggle("cursor-not-allowed", isPublished);
    });

    const attachmentButton = document.querySelector(
        '#soal-form-wrapper button[onclick*="soal-file-input"]',
    );
    if (attachmentButton) {
        attachmentButton.disabled = isPublished;
        attachmentButton.classList.toggle("opacity-50", isPublished);
        attachmentButton.classList.toggle("cursor-not-allowed", isPublished);
    }
}

// ─── DROPDOWN SIDEBAR ─────────────────────────────────────────────────────────
function toggleKuisDropdown() {
    const dropdown = document.getElementById("kuis-nav-dropdown");
    const chevron = document.getElementById("kuis-nav-chevron");
    if (!dropdown) return;
    const isOpen = dropdown.classList.contains("flex");
    if (isOpen) {
        dropdown.classList.replace("flex", "hidden");
        if (chevron) chevron.style.transform = "";
    } else {
        dropdown.classList.replace("hidden", "flex");
        if (chevron) chevron.style.transform = "rotate(180deg)";
    }
}

function toggleMateriDropdown() {}
function toggleMateriSub() {}

// ─── GAMBAR OPSI JAWABAN ──────────────────────────────────────────────────────
const _opsiPendingImages = {
    a: null,
    b: null,
    c: null,
    d: null,
    e: null,
    f: null,
};
const _opsiSavedImages = {
    a: null,
    b: null,
    c: null,
    d: null,
    e: null,
    f: null,
};

function handleOpsiImage(huruf, input) {
    const file = input.files[0];
    if (!file) {
        return;
    }
    if (!file.type.startsWith("image/")) {
        showToast("Hanya file gambar yang diizinkan", "error");
        return;
    }
    if (file.size > 5 * 1024 * 1024) {
        showToast("Ukuran gambar maksimal 5 MB", "error");
        return;
    }
    _opsiPendingImages[huruf] = file;
    const reader = new FileReader();
    reader.onload = (e) => _showOpsiImagePreview(huruf, e.target.result);
    reader.readAsDataURL(file);
}

function _showOpsiImagePreview(huruf, src) {
    const wrapper = document.getElementById(`opsi-img-preview-${huruf}`);
    const img = document.getElementById(`opsi-img-${huruf}`);
    const label = document.getElementById(`opsi-foto-label-${huruf}`);
    if (img) img.src = src;
    if (wrapper) wrapper.classList.remove("hidden");
    if (label) {
        label.textContent = "Ganti";
    }
}

function removeOpsiImage(huruf) {
    _opsiPendingImages[huruf] = null;
    _opsiSavedImages[huruf] = null;
    const wrapper = document.getElementById(`opsi-img-preview-${huruf}`);
    const img = document.getElementById(`opsi-img-${huruf}`);
    const label = document.getElementById(`opsi-foto-label-${huruf}`);
    const input = document.getElementById(`opsi-file-${huruf}`);
    if (img) img.src = "";
    if (wrapper) wrapper.classList.add("hidden");
    if (label) {
        label.textContent = "Foto";
    }
    if (input) {
        input.value = "";
    }
}

async function uploadOpsiImages(soalId) {
    const populatedOptions = ALL_HURUF.filter(
        (h) =>
            document.getElementById(`opsi-${h}`)?.value.trim() ||
            _opsiPendingImages[h] ||
            _opsiSavedImages[h],
    );
    for (const huruf of ALL_HURUF) {
        const file = _opsiPendingImages[huruf];
        if (!file) {
            continue;
        }
        const ext = file.name.split(".").pop();
        const optionIndex = populatedOptions.indexOf(huruf);
        const optionLetter =
            optionIndex >= 0
                ? String.fromCharCode(65 + optionIndex)
                : huruf.toUpperCase();
        const renamed = new File(
            [file],
            `opsi-${optionLetter}-${Date.now()}.${ext}`,
            { type: file.type },
        );
        const fd = new FormData();
        fd.append("files[]", renamed);
        fd.append("_token", CSRF);
        const response = await fetch(`/api/attachment/soal/${soalId}`, {
            method: "POST",
            body: fd,
        });
        if (!response.ok) {
            const result = await response.json().catch(() => ({}));
            throw new Error(
                result.message ||
                    `Gagal mengunggah gambar opsi ${optionLetter}`,
            );
        }
        _opsiPendingImages[huruf] = null;
    }
}

function loadOpsiImages(soalId) {
    ALL_HURUF.forEach((h) => {
        _opsiSavedImages[h] = null;
        removeOpsiImage(h);
    });
    fetch(`/api/attachment/soal/${soalId}`, {
        headers: { "X-CSRF-TOKEN": CSRF },
    })
        .then((r) => r.json())
        .then((data) => {
            if (!data.success) {
                return;
            }
            data.data.forEach((att) => {
                const match = att.nama_file.match(/^opsi-([A-F])-/i);
                if (match) {
                    const huruf = match[1].toLowerCase();
                    if (
                        document
                            .getElementById(`tile-${huruf}`)
                            ?.classList.contains("hidden")
                    ) {
                        return;
                    }
                    _opsiSavedImages[huruf] = att.url;
                    _showOpsiImagePreview(huruf, att.url);
                }
            });
        });
}

function clearOpsiImages() {
    ALL_HURUF.forEach((h) => removeOpsiImage(h));
}

// ─── ATTACHMENT SOAL ──────────────────────────────────────────────────────────
let _soalPendingFiles = [];

function handleSoalDrop(e) {
    e.preventDefault();
    handleSoalFileSelect(e.dataTransfer.files);
}

function handleSoalFileSelect(files) {
    const allowedExtensions = ["jpg", "jpeg", "png", "gif", "webp", "pdf"];
    const maxSize = 5 * 1024 * 1024;

    const validFiles = Array.from(files).filter((f) => {
        const ext = f.name.split(".").pop().toLowerCase();
        if (!allowedExtensions.includes(ext)) {
            showToast(
                `File "${f.name}" tidak diizinkan. Gunakan JPG, PNG, GIF, WEBP, atau PDF.`,
                "error",
            );
            return false;
        }
        if (f.size > maxSize) {
            showToast(
                `File "${f.name}" terlalu besar. Maksimal 5 MB.`,
                "error",
            );
            return false;
        }
        return true;
    });

    validFiles.forEach((f) => _soalPendingFiles.push(f));
    renderSoalFilePreview();
}

function renderSoalFilePreview() {
    const container = document.getElementById("soal-file-preview");
    if (!_soalPendingFiles.length) {
        container.classList.add("hidden");
        return;
    }
    container.classList.remove("hidden");
    container.classList.add("flex");
    container.innerHTML = _soalPendingFiles
        .map(
            (f, i) => `
        <div class="flex items-center gap-2 px-3 py-2 rounded-lg bg-zinc-50 border border-zinc-200/80">
            ${
                f.type.startsWith("image/")
                    ? `<img src="${URL.createObjectURL(f)}" class="w-9 h-9 rounded-md object-cover shrink-0"/>`
                    : `<span class="material-symbols-outlined text-rose-600 text-[20px] shrink-0">picture_as_pdf</span>`
            }
            <span class="text-[12.5px] text-zinc-800 flex-1 truncate">${f.name}</span>
            <span class="font-code-inline text-[11px] text-zinc-400 shrink-0">${(f.size / 1024 / 1024).toFixed(1)} MB</span>
            <button type="button" onclick="removeSoalFile(${i})"
                class="w-6 h-6 rounded-md flex items-center justify-center text-zinc-400 hover:bg-rose-50 hover:text-rose-600 transition-colors shrink-0">
                <span class="material-symbols-outlined text-[14px]">close</span>
            </button>
        </div>`,
        )
        .join("");
}

function removeSoalFile(idx) {
    _soalPendingFiles.splice(idx, 1);
    renderSoalFilePreview();
}

function renderSoalSavedAttachments(attachments) {
    const container = document.getElementById("soal-saved-attachments");
    if (!attachments?.length) {
        container.classList.add("hidden");
        return;
    }
    container.classList.remove("hidden");
    container.classList.add("flex");
    container.innerHTML = attachments
        .map(
            (a) => `
        <div class="flex items-center gap-2 px-3 py-2 rounded-lg bg-zinc-50 border border-zinc-200/80 group" id="soal-att-${a.id}">
            ${
                a.is_image
                    ? `<img src="${a.url}" class="w-9 h-9 rounded-md object-cover shrink-0 cursor-pointer" onclick="window.open('${a.url}','_blank')"/>`
                    : `<span class="material-symbols-outlined text-rose-600 text-[20px] shrink-0">picture_as_pdf</span>`
            }
            <a href="${a.url}" target="_blank" class="text-[12.5px] text-blue-600 hover:underline flex-1 truncate">${a.nama_file}</a>
            <span class="font-code-inline text-[11px] text-zinc-400 shrink-0">${a.ukuran_readable}</span>
            <button type="button" onclick="deleteSoalAttachment(${a.id})"
                class="w-6 h-6 rounded-md flex items-center justify-center text-zinc-400 hover:bg-rose-50 hover:text-rose-600 transition-colors shrink-0 opacity-0 group-hover:opacity-100">
                <span class="material-symbols-outlined text-[14px]">delete</span>
            </button>
        </div>`,
        )
        .join("");
}

async function uploadSoalAttachments(soalId) {
    if (!_soalPendingFiles.length) {
        return;
    }
    const fd = new FormData();
    _soalPendingFiles.forEach((f) => fd.append("files[]", f));
    fd.append("_token", CSRF);
    const response = await fetch(`/api/attachment/soal/${soalId}`, {
        method: "POST",
        body: fd,
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok || !data.success) {
        throw new Error(data.message || "Gagal mengunggah lampiran soal");
    }
    renderSoalSavedAttachments(data.data);
    _soalPendingFiles = [];
    renderSoalFilePreview();
}

function deleteSoalAttachment(id) {
    if (!confirm("Hapus file ini?")) {
        return;
    }
    fetch(`/api/attachment/${id}`, {
        method: "DELETE",
        headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": CSRF },
    })
        .then((r) => r.json())
        .then((d) => {
            if (d.success) {
                document.getElementById(`soal-att-${id}`)?.remove();
                showToast("File dihapus");
            }
        });
}

function loadSoalAttachments(soalId) {
    fetch(`/api/attachment/soal/${soalId}`, {
        headers: { "X-CSRF-TOKEN": CSRF },
    })
        .then((r) => r.json())
        .then((d) => {
            if (d.success) {
                renderSoalSavedAttachments(d.data);
            }
        });
}

function clearSoalAttachments() {
    _soalPendingFiles = [];
    renderSoalFilePreview();
    const c = document.getElementById("soal-saved-attachments");
    if (c) {
        c.innerHTML = "";
        c.classList.add("hidden");
    }
}

// ─── INIT ─────────────────────────────────────────────────────────────────────
onTipeChange();
