window.Alpine = Alpine;

Alpine.start();
import Alpine from "alpinejs";
import Trix from "trix";

window.Alpine = Alpine;

Alpine.start();

/*
 * <trix-editor data-upload-url="..."> menentukan ke mana gambar diunggah.
 */
const MAKS_GAMBAR = 2 * 1024 * 1024; // samakan dengan validasi server (max:2048)

// Jangan tulis nama file & ukuran di bawah gambar (default Trix); keterangan bisa diketik sendiri.
Trix.config.attachments.preview.caption = { name: false, size: false };

document.addEventListener("trix-file-accept", (event) => {
    if (!event.target.dataset.uploadUrl) {
        event.preventDefault();
        return;
    }
    const file = event.file;

    if (
        !event.target.dataset.uploadUrl ||
        !["image/jpeg", "image/png", "image/webp"].includes(file.type) ||
        file.size > MAKS_GAMBAR
    ) {
        event.preventDefault();
        alert("Hanya gambar JPG, PNG, atau WEBP, maksimal 2 MB.");
    }
});

document.addEventListener("trix-attachment-add", async (event) => {
    const attachment = event.attachment;
    if (!attachment.file) return; // lampiran lama (saat edit), bukan unggahan baru

    const body = new FormData();
    body.append("gambar", attachment.file);

    try {
        const response = await fetch(event.target.dataset.uploadUrl, {
            method: "POST",
            headers: {
                "X-CSRF-TOKEN": document.querySelector(
                    'meta[name="csrf-token"]',
                ).content,
                Accept: "application/json",
            },
            body,
        });

        if (!response.ok) throw new Error();

        const { url } = await response.json();
        attachment.setAttributes({ url, href: url });
    } catch {
        attachment.remove();
        alert("Gambar gagal diunggah. Coba lagi.");
    }
});
