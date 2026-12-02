/**
 * dashboard.js — DebugTIK Portal Guru
 * ─────────────────────────────────────────────────────────────────────────────
 * Semua logika interaksi halaman dashboard:
 *   - Tab navigation (switchTab)
 *   - Dropdown sidebar kuis (toggleKuisDropdown)
 *   - Modal materi CRUD (toggleModal, openEditorModal, handleMateriSubmit)
 *   - Attachment materi (upload, preview, delete)
 *   - Modal lab CRUD (toggleLabModal, openEditLabModal, handleLabSubmit)
 *   - Pengaturan profil (simpanProfil, gantiPassword)
 *   - Real-time duplicate check (checkMateriDuplicate)
 *
 * Bergantung pada: public/js/app.js (showToast, debounceCheck, setFieldState, togglePw)
 */

const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || "";

/** Helper header JSON untuk fetch. */
function apiHeaders() {
    return { "Content-Type": "application/json", "X-CSRF-TOKEN": CSRF };
}

// ─── DROPDOWN KELOLA KUIS (sidebar) ──────────────────────────────────────────
function toggleKuisDropdown() {
    const dropdown = document.getElementById("kuis-nav-dropdown");
    const chevron = document.getElementById("kuis-nav-chevron");
    const btn = document.getElementById("btn-kuis-dropdown");
    const isOpen = dropdown.classList.contains("flex");

    if (isOpen) {
        dropdown.classList.replace("flex", "hidden");
        chevron.style.transform = "";
        btn.classList.remove("bg-surface-container-high", "text-on-surface");
    } else {
        dropdown.classList.replace("hidden", "flex");
        chevron.style.transform = "rotate(180deg)";
        btn.classList.add("bg-surface-container-high", "text-on-surface");
    }
}

// Stub backward-compat
function toggleMateriDropdown() {}
function toggleMateriSub() {}

// ─── TAB NAVIGATION ───────────────────────────────────────────────────────────
function switchTab(tabName) {
    document.querySelectorAll("[data-tab]").forEach((t) => {
        t.classList.remove(
            "bg-primary-container",
            "text-on-primary-container",
            "font-semibold",
        );
        t.classList.add(
            "text-on-surface-variant",
            "hover:bg-surface-container-high",
            "hover:text-on-surface",
        );
    });

    const activeTab = document.querySelector(`[data-tab="${tabName}"]`);
    if (activeTab) {
        activeTab.classList.remove(
            "text-on-surface-variant",
            "hover:bg-surface-container-high",
            "hover:text-on-surface",
        );
        activeTab.classList.add(
            "bg-primary-container",
            "text-on-primary-container",
            "font-semibold",
        );
    }

    document
        .querySelectorAll(".view-section")
        .forEach((v) => v.classList.add("hidden"));

    const viewId =
        tabName === "kelola-materi" ? "view-kelola-materi" : `view-${tabName}`;
    document.getElementById(viewId)?.classList.remove("hidden");

    const url = new URL(window.location);
    url.searchParams.set("tab", tabName);
    window.history.pushState({}, "", url);
}

// Inisialisasi tab saat load
document.querySelectorAll("[data-tab]").forEach((tab) => {
    tab.addEventListener("click", function (e) {
        e.preventDefault();
        switchTab(this.getAttribute("data-tab"));
    });
});

const tabParam = new URLSearchParams(window.location.search).get("tab");
switchTab(tabParam || "dashboard");

// ─── FILE VIEWER LAMPIRAN MATERI ─────────────────────────────────────────────
function createAttachmentAction(url, label, icon, downloadName = null) {
    if (!url) {
        return null;
    }

    const link = document.createElement("a");
    link.href = url;
    link.target = "_blank";
    link.rel = "noopener noreferrer";
    link.className =
        "inline-flex items-center gap-space-2xs px-space-sm py-space-xs rounded-lg bg-surface hover:bg-surface-container text-on-surface-variant font-body-sm text-body-sm transition-colors";
    if (downloadName) {
        link.download = downloadName;
    }

    const iconElement = document.createElement("span");
    iconElement.className = "material-symbols-outlined text-[16px]";
    iconElement.textContent = icon;
    const labelElement = document.createElement("span");
    labelElement.textContent = label;
    link.append(iconElement, labelElement);

    return link;
}

function getAttachmentListUrl(materiId) {
    const modal = document.getElementById("file-viewer-modal");
    const template = modal?.dataset.attachmentListUrl;
    return template?.replace("__MATERI__", encodeURIComponent(materiId)) || null;
}

let attachmentRequestController = null;

function lihatFileLampiran(materiId, judulMateri, deskripsiMateri = "") {
    const modal = document.getElementById("file-viewer-modal");
    const body = document.getElementById("file-viewer-body");
    const judul = document.getElementById("file-viewer-judul");
    const title = document.getElementById("file-viewer-title");
    const loading = document.getElementById("file-viewer-loading");

    judul.textContent = judulMateri;
    title.textContent = "Pratinjau Materi";
    const description = document.createElement("div");
    if (deskripsiMateri.trim()) {
        description.className =
            "rounded-xl border border-outline-variant/30 bg-surface-container-low p-space-md";
        const label = document.createElement("p");
        label.className = "font-label-badge text-label-badge text-outline mb-space-2xs";
        label.textContent = "Deskripsi materi";
        const text = document.createElement("p");
        text.className = "font-body-sm text-body-sm text-on-surface whitespace-pre-wrap";
        text.textContent = deskripsiMateri;
        description.append(label, text);
    }

    body.replaceChildren();
    if (deskripsiMateri.trim()) body.appendChild(description);
    body.appendChild(loading);
    loading.classList.remove("hidden");

    modal.classList.remove("hidden");
    modal.classList.add("flex");

    if (attachmentRequestController) {
        attachmentRequestController.abort();
    }
    attachmentRequestController = new AbortController();

    fetch(getAttachmentListUrl(materiId), {
        headers: { "X-CSRF-TOKEN": CSRF, Accept: "application/json" },
        signal: attachmentRequestController.signal,
    })
        .then(async (response) => {
            const contentType = response.headers.get("content-type") || "";
            if (!contentType.includes("application/json")) {
                throw new Error(
                    "Server tidak mengirim data lampiran. Muat ulang halaman dan pastikan sesi login masih aktif.",
                );
            }
            const data = await response.json();
            if (!response.ok) {
                throw new Error(data.message || `Gagal memuat lampiran (${response.status}).`);
            }
            return data;
        })
        .then((data) => {
            body.replaceChildren();
            if (deskripsiMateri.trim()) body.appendChild(description);
            if (!data.success) {
                throw new Error(data.message || "Server gagal memuat daftar lampiran.");
            }
            if (!data.data?.length) {
                const empty = document.createElement("p");
                empty.className =
                    "font-body-sm text-body-sm text-outline text-center py-12";
                empty.textContent = "Belum ada file lampiran untuk materi ini.";
                body.appendChild(empty);
                return;
            }

            data.data.forEach((file) => {
                const div = document.createElement("div");
                div.className =
                    "flex flex-col gap-space-sm rounded-xl bg-surface-container-low p-space-sm";

                if (!file.tersedia) {
                    const unavailable = document.createElement("p");
                    unavailable.className =
                        "font-body-sm text-body-sm text-error text-center p-space-md";
                    unavailable.textContent =
                        "File tidak ditemukan di penyimpanan hosting. Unggah kembali file ini.";
                    div.appendChild(unavailable);
                } else if (file.is_image && file.view_url) {
                    const image = document.createElement("img");
                    image.src = file.view_url;
                    image.alt = file.nama_file;
                    image.className =
                        "w-full max-h-[60vh] object-contain rounded-lg bg-surface-container";
                    image.addEventListener(
                        "error",
                        () => {
                            const errorMessage = document.createElement("p");
                            errorMessage.className =
                                "font-body-sm text-body-sm text-error text-center p-space-md";
                            errorMessage.textContent =
                                "Gagal menampilkan gambar dari hosting. Coba unduh file atau unggah ulang jika file tidak tersedia.";
                            image.replaceWith(errorMessage);
                        },
                        { once: true },
                    );
                    div.appendChild(image);
                } else if (file.is_pdf && file.view_url) {
                    const frame = document.createElement("iframe");
                    frame.src = file.view_url;
                    frame.title = `Pratinjau ${file.nama_file}`;
                    frame.className =
                        "w-full min-h-[60vh] rounded-lg border border-outline-variant/30 bg-white";
                    div.appendChild(frame);
                } else if (file.is_docx && file.view_url) {
                    const preview = document.createElement("div");
                    preview.className = "docx-preview";
                    preview.textContent = "Memuat pratinjau dokumen Word...";
                    div.appendChild(preview);

                    if (typeof window.previewDocxAttachment === "function") {
                        window.previewDocxAttachment(file.view_url, preview).catch((error) => {
                            preview.textContent =
                                error.message || "Dokumen Word gagal dimuat.";
                        });
                    } else {
                        preview.textContent =
                            "Pratinjau DOCX belum siap. Muat ulang halaman dan coba lagi.";
                    }
                } else {
                    const unsupported = document.createElement("p");
                    unsupported.className =
                        "font-body-sm text-body-sm text-outline text-center p-space-md";
                    unsupported.textContent =
                        "Pratinjau browser tidak tersedia untuk tipe file ini.";
                    div.appendChild(unsupported);
                }

                const details = document.createElement("div");
                details.className = "flex flex-wrap items-start gap-space-sm";
                const icon = document.createElement("span");
                icon.className =
                    "material-symbols-outlined text-secondary text-[24px] flex-shrink-0 mt-space-xs";
                icon.textContent = file.icon || "description";
                const info = document.createElement("div");
                info.className = "flex-1 min-w-0";
                const name = document.createElement("p");
                name.className =
                    "font-body-sm text-body-sm text-on-surface font-semibold truncate";
                name.textContent = file.nama_file;
                const size = document.createElement("p");
                size.className =
                    "font-label-badge text-label-badge text-outline";
                size.textContent = file.ukuran_readable || file.ukuran || "";
                info.append(name, size);

                const actions = document.createElement("div");
                actions.className =
                    "flex items-center gap-space-xs ml-auto";
                const viewAction = createAttachmentAction(
                    file.view_url,
                    "Lihat di tab baru",
                    "open_in_new",
                );
                const downloadAction = createAttachmentAction(
                    file.url,
                    "Unduh",
                    "download",
                    file.nama_file,
                );
                if (viewAction) actions.appendChild(viewAction);
                if (downloadAction) actions.appendChild(downloadAction);
                details.append(icon, info, actions);
                div.appendChild(details);
                body.appendChild(div);
            });
        })
        .catch((error) => {
            if (error.name === "AbortError") {
                return;
            }
            const errorMessage = document.createElement("p");
            errorMessage.className =
                "font-body-sm text-body-sm text-error text-center py-8";
            errorMessage.textContent =
                error instanceof TypeError
                    ? "Koneksi ke hosting gagal. Periksa internet lalu coba lagi."
                    : error.message ||
                      "Gagal memuat file lampiran. Periksa koneksi dan coba lagi.";
            body.replaceChildren();
            if (deskripsiMateri.trim()) body.appendChild(description);
            body.appendChild(errorMessage);
        });
}

function tutupFileViewer() {
    const modal = document.getElementById("file-viewer-modal");
    modal.classList.add("hidden");
    modal.classList.remove("flex");
}

// ─── MODAL MATERI ─────────────────────────────────────────────────────────────
function toggleModal(open) {
    const modal = document.getElementById("materi-modal");
    if (!modal) {
        return;
    }
    if (open) {
        modal.classList.remove("hidden");
        modal.classList.add("flex");
    } else {
        modal.classList.add("hidden");
        modal.classList.remove("flex");
        document.getElementById("modal-title").innerText =
            "+ Tambah Materi Belajar Baru";
        document.getElementById("input-materi-db-id").value = "";
        document.getElementById("materi-form").reset();
        document.getElementById("btn-copy-materi-id").disabled = true;
        delete document.getElementById("btn-copy-materi-id").dataset.copyText;
        _materiPendingFiles = [];
        renderMateriFilePreview();
        const saved = document.getElementById("materi-saved-attachments");
        if (saved) {
            saved.innerHTML = "";
            saved.classList.add("hidden");
        }
    }
}

function openEditorModal(dbId, idMateri, title, category, deskripsi) {
    document.getElementById("modal-title").innerText =
        "Edit Materi: " + idMateri;
    document.getElementById("input-materi-db-id").value = dbId;
    document.getElementById("input-id-materi").value = idMateri;
    const copyButton = document.getElementById("btn-copy-materi-id");
    copyButton.dataset.copyText = idMateri;
    copyButton.disabled = false;
    document.getElementById("input-judul-materi").value = title;
    document.getElementById("input-kategori").value = category;
    document.getElementById("input-deskripsi").value = deskripsi || "";

    _materiPendingFiles = [];
    renderMateriFilePreview();
    fetch(getAttachmentListUrl(dbId), {
        headers: { "X-CSRF-TOKEN": CSRF },
    })
        .then((r) => r.json())
        .then((d) => {
            if (d.success) {
                renderSavedAttachments(d.data, dbId);
            }
        });
    toggleModal(true);
}

// ─── DUPLICATE CHECK ──────────────────────────────────────────────────────────
let _materiDuplicateCheckSequence = 0;

async function checkMateriDuplicate(field, value, excludeId, inputEl) {
    const sequence = ++_materiDuplicateCheckSequence;
    const isCurrent = () =>
        sequence === _materiDuplicateCheckSequence &&
        inputEl.value.trim() === value;

    if (!value) {
        setFieldState(inputEl, "", "");
        return false;
    }

    setFieldState(inputEl, "loading", "Memeriksa...");
    const params = new URLSearchParams({ field, value });
    if (excludeId) {
        params.append("exclude_id", excludeId);
    }

    try {
        const response = await fetch(`/api/kelola-materi/check?${params}`, {
            headers: { "X-CSRF-TOKEN": CSRF },
        });
        if (!response.ok) {
            throw new Error("Gagal memeriksa ketersediaan judul.");
        }

        const data = await response.json();
        if (typeof data.duplicate !== "boolean") {
            throw new Error("Respons pemeriksaan judul tidak valid.");
        }
        if (!isCurrent()) {
            return null;
        }

        if (data.duplicate) {
            setFieldState(
                inputEl,
                "error",
                field === "id_materi"
                    ? "✕ ID sudah digunakan"
                    : "✕ Judul sudah ada",
            );
        } else {
            setFieldState(inputEl, "ok", "✓ Tersedia");
        }

        return data.duplicate;
    } catch (error) {
        if (isCurrent()) {
            const message =
                error instanceof Error
                    ? error.message
                    : "Gagal memeriksa judul. Coba lagi.";
            setFieldState(inputEl, "error", message);
        }
        return null;
    }
}

// ─── SUBMIT MATERI ────────────────────────────────────────────────────────────
async function handleMateriSubmit(e) {
    e.preventDefault();
    const dbId = document.getElementById("input-materi-db-id").value;
    const isEdit = dbId !== "";
    const titleInput = document.getElementById("input-judul-materi");
    const title = titleInput.value.trim();
    const submitButton = document.getElementById("btn-simpan-materi");
    const originalButtonText = submitButton.textContent;

    if (submitButton.disabled) {
        return;
    }

    submitButton.disabled = true;
    submitButton.textContent = "Memeriksa judul...";

    try {
        const duplicate = await checkMateriDuplicate(
            "judul",
            title,
            dbId,
            titleInput,
        );
        if (titleInput.value.trim() !== title) {
            showToast(
                "Judul berubah saat diperiksa. Silakan simpan kembali.",
                "error",
            );
            return;
        }
        if (duplicate === null) {
            showToast("Judul belum dapat diverifikasi. Coba lagi.", "error");
            return;
        }
        if (duplicate) {
            showToast(
                "Judul materi sudah ada, gunakan judul yang berbeda.",
                "error",
            );
            return;
        }

        const body = {
            judul: title,
            kategori: document.getElementById("input-kategori").value,
            estimasi_waktu: 0,
            deskripsi: document.getElementById("input-deskripsi").value,
        };
        const url = isEdit ? `/api/kelola-materi/${dbId}` : "/api/kelola-materi";
        const method = isEdit ? "PUT" : "POST";

        submitButton.textContent = "Menyimpan...";
        const response = await fetch(url, {
            method,
            headers: { ...apiHeaders(), Accept: "application/json" },
            body: JSON.stringify(body),
        });
        const data = await response.json();
        if (!response.ok || !data.success) {
            const errors = data.errors
                ? Object.values(data.errors).flat().join(", ")
                : data.message || "Gagal menyimpan";
            throw new Error(errors);
        }

        const savedId = data.data?.id ?? dbId;
        if (savedId && _materiPendingFiles.length) {
            await uploadMateriAttachments(savedId);
        }
        showToast(data.message || "Materi berhasil disimpan");
        toggleModal(false);
        setTimeout(() => location.reload(), 800);
    } catch (error) {
        showToast("Error: " + error.message, "error");
    } finally {
        submitButton.disabled = false;
        submitButton.textContent = originalButtonText;
    }
}

function deleteMateri(dbId) {
    if (
        !confirm(
            "Hapus materi ini? Semua kuis dan lab terkait akan ikut terhapus.",
        )
    ) {
        return;
    }
    fetch(`/api/kelola-materi/${dbId}`, {
        method: "DELETE",
        headers: apiHeaders(),
    })
        .then((r) => r.json())
        .then((data) => {
            if (data.success) {
                showToast("Materi berhasil dihapus");
                setTimeout(() => location.reload(), 800);
            } else {
                showToast(data.message || "Gagal menghapus", "error");
            }
        })
        .catch((err) => showToast("Error: " + err.message, "error"));
}

// ─── ATTACHMENT MATERI ────────────────────────────────────────────────────────
let _materiPendingFiles = [];

function handleMateriDrop(e) {
    e.preventDefault();
    document
        .getElementById("materi-drop-zone")
        .classList.remove("border-primary", "bg-primary/5");
    handleMateriFileSelect(e.dataTransfer.files);
}

function handleMateriFileSelect(files) {
    const allowedExtensions = [
        "pdf",
        "jpg",
        "jpeg",
        "png",
        "gif",
        "webp",
        "doc",
        "docx",
        "ppt",
        "pptx",
    ];

    const validFiles = Array.from(files).filter((f) => {
        const ext = f.name.split(".").pop().toLowerCase();
        if (!allowedExtensions.includes(ext)) {
            showToast(
                `File "${f.name}" tidak diizinkan. Gunakan PDF, Gambar, atau Dokumen.`,
                "error",
            );
            return false;
        }
        return true;
    });

    validFiles.forEach((f) => _materiPendingFiles.push(f));

    // Validasi total ukuran ≤ 20MB
    const totalBytes = _materiPendingFiles.reduce((sum, f) => sum + f.size, 0);
    if (totalBytes > 20 * 1024 * 1024) {
        // Hapus file yang baru ditambah sampai total ≤ 20MB
        while (
            _materiPendingFiles.reduce((s, f) => s + f.size, 0) >
            20 * 1024 * 1024
        ) {
            _materiPendingFiles.pop();
        }
        showToast("Total ukuran file tidak boleh melebihi 20 MB.", "error");
    }

    renderMateriFilePreview();
}

function renderMateriFilePreview() {
    const container = document.getElementById("materi-file-preview");
    if (!container) {
        return;
    }
    if (!_materiPendingFiles.length) {
        container.classList.add("hidden");
        return;
    }
    container.classList.remove("hidden");
    container.classList.add("flex");
    container.innerHTML = _materiPendingFiles
        .map(
            (f, i) => `
        <div class="flex items-center gap-space-sm px-space-sm py-space-xs rounded-xl bg-surface-container border border-outline-variant/20">
            <span class="material-symbols-outlined text-primary text-[18px]">${f.type.startsWith("image/") ? "image" : "picture_as_pdf"}</span>
            <span class="font-body-sm text-body-sm text-on-surface flex-1 truncate">${f.name}</span>
            <span class="font-label-badge text-label-badge text-outline">${(f.size / 1024 / 1024).toFixed(1)} MB</span>
            <button type="button" onclick="removeMateriFile(${i})"
                class="w-6 h-6 rounded-lg flex items-center justify-center text-on-surface-variant hover:bg-error-container hover:text-error transition-colors">
                <span class="material-symbols-outlined text-[14px]">close</span>
            </button>
        </div>`,
        )
        .join("");
}

function removeMateriFile(idx) {
    _materiPendingFiles.splice(idx, 1);
    renderMateriFilePreview();
}

function renderSavedAttachments(attachments) {
    const container = document.getElementById("materi-saved-attachments");
    if (!container) {
        return;
    }
    if (!attachments.length) {
        container.classList.add("hidden");
        return;
    }
    container.classList.remove("hidden");
    container.classList.add("flex");
    container.replaceChildren();
    const heading = document.createElement("span");
    heading.className =
        "font-label-badge text-label-badge uppercase text-outline mb-space-2xs";
    heading.textContent = "File tersimpan";
    container.appendChild(heading);

    attachments.forEach((file) => {
        const row = document.createElement("div");
        row.id = `saved-att-${file.id}`;
        row.className =
            "flex flex-wrap items-center gap-space-sm px-space-sm py-space-xs rounded-xl bg-surface-container border border-outline-variant/20";

        const icon = document.createElement("span");
        icon.className = `material-symbols-outlined text-[18px] ${
            file.is_pdf ? "text-error" : "text-primary"
        }`;
        icon.textContent = file.icon || "description";
        const name = document.createElement("span");
        name.className =
            "font-body-sm text-body-sm text-on-surface flex-1 min-w-0 truncate";
        name.textContent = file.nama_file;
        const size = document.createElement("span");
        size.className = "font-label-badge text-label-badge text-outline";
        size.textContent = file.ukuran_readable || file.ukuran || "";
        row.append(icon, name, size);

        const viewAction = createAttachmentAction(
            file.view_url,
            "Lihat",
            "visibility",
        );
        const downloadAction = createAttachmentAction(
            file.url,
            "Unduh",
            "download",
            file.nama_file,
        );
        if (viewAction) row.appendChild(viewAction);
        if (downloadAction) row.appendChild(downloadAction);

        const deleteButton = document.createElement("button");
        deleteButton.type = "button";
        deleteButton.className =
            "w-7 h-7 rounded-lg flex items-center justify-center text-on-surface-variant hover:bg-error-container hover:text-error transition-colors";
        deleteButton.setAttribute("aria-label", `Hapus ${file.nama_file}`);
        deleteButton.addEventListener("click", () =>
            deleteAttachment(file.id, row.id),
        );
        const deleteIcon = document.createElement("span");
        deleteIcon.className = "material-symbols-outlined text-[14px]";
        deleteIcon.textContent = "delete";
        deleteButton.appendChild(deleteIcon);
        row.appendChild(deleteButton);
        container.appendChild(row);
    });
}

async function uploadMateriAttachments(materiId) {
    if (!_materiPendingFiles.length) {
        return;
    }
    const fd = new FormData();
    _materiPendingFiles.forEach((f) => fd.append("files[]", f));
    const bolehUnduhEl = document.getElementById("input-boleh-unduh");
    fd.append(
        "boleh_unduh",
        bolehUnduhEl ? (bolehUnduhEl.checked ? "1" : "0") : "1",
    );
    fd.append("_token", CSRF);
    try {
        await fetch(`/api/attachment/materi/${materiId}`, {
            method: "POST",
            body: fd,
        });
    } catch (e) {
        /* non-critical */
    }
    _materiPendingFiles = [];
    renderMateriFilePreview();
}

function deleteAttachment(id, elId) {
    if (!confirm("Hapus file ini?")) {
        return;
    }
    fetch(`/api/attachment/${id}`, {
        method: "DELETE",
        headers: { "X-CSRF-TOKEN": CSRF, "Content-Type": "application/json" },
    })
        .then((r) => r.json())
        .then((d) => {
            if (d.success) {
                document.getElementById(elId)?.remove();
                showToast("File dihapus");
            }
        });
}

// ─── MODAL LAB PRAKTIK ────────────────────────────────────────────────────────
function toggleLabModal(open, materiId = null) {
    const modal = document.getElementById("lab-modal");
    if (!modal) {
        return;
    }
    if (open) {
        modal.classList.remove("hidden");
        modal.classList.add("flex");
        if (materiId) {
            document.getElementById("lab-materi-id").value = materiId;
        }
    } else {
        modal.classList.add("hidden");
        modal.classList.remove("flex");
        document.getElementById("lab-db-id").value = "";
        document.getElementById("lab-modal-title").innerText =
            "Tambah Lab Praktik";
        document.getElementById("lab-form").reset();
    }
}

function openEditLabModal(lab) {
    document.getElementById("lab-modal-title").innerText =
        "Edit Lab: " + lab.id_lab;
    document.getElementById("lab-db-id").value = lab.id;
    document.getElementById("lab-materi-id").value = lab.materi_id;
    document.getElementById("lab-id-lab").value = lab.id_lab;
    document.getElementById("lab-kesulitan").value = lab.tingkat_kesulitan;
    document.getElementById("lab-deskripsi").value = lab.deskripsi_kasus;
    document.getElementById("lab-kode-awal").value = lab.kode_soal_awal;
    document.getElementById("lab-bug-target").value = lab.bug_target;
    document.getElementById("lab-poin-max").value = lab.poin_max;
    document.getElementById("lab-solusi").value = lab.solusi_fix;
    toggleLabModal(true);
}

function handleLabSubmit(e) {
    e.preventDefault();
    const dbId = document.getElementById("lab-db-id").value;
    const isEdit = dbId !== "";

    const body = {
        materi_id: document.getElementById("lab-materi-id").value,
        id_lab: document.getElementById("lab-id-lab").value,
        tingkat_kesulitan: document.getElementById("lab-kesulitan").value,
        deskripsi_kasus: document.getElementById("lab-deskripsi").value,
        kode_soal_awal: document.getElementById("lab-kode-awal").value,
        bug_target: document.getElementById("lab-bug-target").value,
        poin_max: document.getElementById("lab-poin-max").value,
        solusi_fix: document.getElementById("lab-solusi").value,
    };

    const url = isEdit ? `/api/lab/${dbId}` : "/api/lab";
    const method = isEdit ? "PUT" : "POST";

    fetch(url, { method, headers: apiHeaders(), body: JSON.stringify(body) })
        .then((r) => r.json())
        .then((data) => {
            if (data.success) {
                showToast(data.message || "Lab berhasil disimpan");
                toggleLabModal(false);
                setTimeout(() => location.reload(), 800);
            } else {
                const errors = data.errors
                    ? Object.values(data.errors).flat().join(", ")
                    : data.message || "Gagal menyimpan";
                showToast(errors, "error");
            }
        })
        .catch((err) => showToast("Error: " + err.message, "error"));
}

function deleteLab(dbId) {
    if (!confirm("Hapus lab praktik ini?")) {
        return;
    }
    fetch(`/api/lab/${dbId}`, { method: "DELETE", headers: apiHeaders() })
        .then((r) => r.json())
        .then((data) => {
            if (data.success) {
                showToast("Lab berhasil dihapus");
                setTimeout(() => location.reload(), 800);
            } else {
                showToast(data.message || "Gagal menghapus", "error");
            }
        })
        .catch((err) => showToast("Error: " + err.message, "error"));
}

// ─── PENGATURAN PROFIL ────────────────────────────────────────────────────────
function previewFoto(input) {
    const file = input.files[0];
    if (!file) {
        return;
    }
    if (!file.type.startsWith("image/")) {
        showToast("File harus berupa gambar (JPG, PNG, GIF, WEBP)", "error");
        input.value = "";
        return;
    }
    const validMimes = [
        "image/jpeg",
        "image/jpg",
        "image/png",
        "image/gif",
        "image/webp",
    ];
    if (!validMimes.includes(file.type)) {
        showToast(
            "Format gambar tidak didukung. Gunakan JPG, PNG, GIF, atau WEBP",
            "error",
        );
        input.value = "";
        return;
    }
    const reader = new FileReader();
    reader.onload = (e) => {
        const wrapper = document.getElementById("foto-wrapper");
        const icon = document.getElementById("foto-icon");
        if (icon) {
            icon.remove();
        }
        let img = document.getElementById("foto-preview");
        if (!img) {
            img = document.createElement("img");
            img.id = "foto-preview";
            img.className = "w-full h-full object-cover";
            wrapper.appendChild(img);
        }
        img.src = e.target.result;
    };
    reader.readAsDataURL(file);
}

function simpanProfil(e) {
    e.preventDefault();
    const btn = document.getElementById("btn-simpan-profil");
    btn.disabled = true;
    btn.innerHTML =
        '<span class="material-symbols-outlined text-[18px] animate-spin">sync</span> Menyimpan...';

    const fd = new FormData();
    fd.append("_token", CSRF);
    fd.append("name", document.getElementById("pg-name")?.value || "");
    fd.append("sekolah", document.getElementById("pg-sekolah")?.value || "");
    fd.append(
        "mata_pelajaran",
        document.getElementById("pg-mapel")?.value || "",
    );
    fd.append("no_hp", document.getElementById("pg-nohp")?.value || "");
    fd.append("tahun_ajaran", document.getElementById("pg-tahun")?.value || "");
    fd.append("semester", document.getElementById("pg-semester")?.value || "");

    const fotoInput = document.getElementById("input-foto");
    if (fotoInput && fotoInput.files[0]) {
        fd.append("foto", fotoInput.files[0]);
    }

    fetch("/pengaturan/profil", {
        method: "POST",
        headers: { Accept: "application/json" },
        body: fd,
    })
        .then((r) => r.json())
        .then((data) => {
            if (data.success) {
                showToast("Profil berhasil disimpan");
                const nameEl = document.getElementById("display-name");
                if (nameEl) {
                    nameEl.textContent = data.name;
                }
            } else {
                const err = data.errors
                    ? Object.values(data.errors).flat().join(", ")
                    : data.message || "Gagal menyimpan profil";
                showToast(err, "error");
            }
        })
        .catch((err) => showToast("Error: " + err.message, "error"))
        .finally(() => {
            btn.disabled = false;
            btn.innerHTML =
                '<span class="material-symbols-outlined text-[18px]">check</span> Simpan Profil';
        });
}

function gantiPassword(e) {
    e.preventDefault();
    const lama = document.getElementById("pw-lama").value;
    const baru = document.getElementById("pw-baru").value;
    const konfirm = document.getElementById("pw-konfirm").value;

    if (baru !== konfirm) {
        showToast("Konfirmasi password tidak cocok", "error");
        return;
    }
    if (baru.length < 8) {
        showToast("Password baru minimal 8 karakter", "error");
        return;
    }

    const btn = document.getElementById("btn-ganti-pw");
    btn.disabled = true;
    btn.innerHTML =
        '<span class="material-symbols-outlined text-[18px]">sync</span> Mengubah...';

    fetch("/pengaturan/password", {
        method: "POST",
        headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": CSRF },
        body: JSON.stringify({
            current_password: lama,
            password: baru,
            password_confirmation: konfirm,
        }),
    })
        .then((r) => r.json())
        .then((data) => {
            if (data.success) {
                showToast("Password berhasil diubah");
                document.getElementById("form-password").reset();
            } else {
                showToast(data.message || "Gagal mengubah password", "error");
            }
        })
        .catch((err) => showToast("Error: " + err.message, "error"))
        .finally(() => {
            btn.disabled = false;
            btn.innerHTML =
                '<span class="material-symbols-outlined text-[18px]">lock_reset</span> Ubah Password';
        });
}

// Stub — fitur kuis dipindah ke halaman /kuis/{materi}
function toggleOpsiJawaban() {}
toggleOpsiJawaban();

// ─── EVENT LISTENERS: real-time duplicate check ───────────────────────────────
document
    .getElementById("input-judul-materi")
    ?.addEventListener("input", function () {
        const excludeId = document.getElementById("input-materi-db-id").value;
        debounceCheck(() =>
            document.getElementById("btn-simpan-materi").disabled
                ? null
                : checkMateriDuplicate(
                      "judul",
                      this.value.trim(),
                      excludeId,
                      this,
                  ),
        );
    });
