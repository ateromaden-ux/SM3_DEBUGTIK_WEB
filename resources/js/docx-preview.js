import DOMPurify from "dompurify";
import mammoth from "mammoth/mammoth.browser.js";
import "../css/docx-preview.css";

window.previewDocxAttachment = async function (url, target) {
    const response = await fetch(url, {
        headers: {
            Accept: "application/vnd.openxmlformats-officedocument.wordprocessingml.document",
        },
    });

    if (!response.ok) {
        throw new Error(`Dokumen Word gagal dimuat (${response.status}).`);
    }

    const result = await mammoth.convertToHtml({
        arrayBuffer: await response.arrayBuffer(),
    });
    const safeHtml = DOMPurify.sanitize(result.value, {
        USE_PROFILES: { html: true },
    });

    if (!safeHtml.trim()) {
        target.textContent = "Dokumen Word tidak memiliki isi yang dapat ditampilkan.";
        return;
    }

    target.innerHTML = safeHtml;
};
