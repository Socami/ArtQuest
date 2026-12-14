// ======= FLÈCHES DES CARROUSELS ========
document.querySelectorAll(".gallery").forEach((gallery) => {
    const track = gallery.querySelector(".gallery__track");

    gallery.querySelectorAll(".gallery__arrow").forEach((arrow) => {
        arrow.addEventListener("click", () => {
            const direction = Number(arrow.dataset.dir);
            track.scrollBy({ left: direction * track.clientWidth * 0.8 });
        });
    });
});

// ======= COMPRESSION AVANT L'ENVOI ========
// Le serveur refuse les fichiers trop lourds : on réduit l'image dans le navigateur
const MAX_SIDE = 2000;
const QUALITY = 0.8;
const KEEP_AS_IS = ["image/svg+xml", "image/gif"]; // vectoriel ou animé : le canvas les abîmerait
const EXTENSIONS = { "image/webp": ".webp", "image/jpeg": ".jpg" };

function toBlob(canvas, type) {
    return new Promise((resolve) => canvas.toBlob(resolve, type, QUALITY));
}

async function compressImage(file) {
    if (KEEP_AS_IS.includes(file.type)) return file;

    const bitmap = await createImageBitmap(file);
    const scale = Math.min(1, MAX_SIDE / Math.max(bitmap.width, bitmap.height));
    const canvas = document.createElement("canvas");
    canvas.width = Math.round(bitmap.width * scale);
    canvas.height = Math.round(bitmap.height * scale);
    const ctx = canvas.getContext("2d");
    ctx.drawImage(bitmap, 0, 0, canvas.width, canvas.height);

    let blob = await toBlob(canvas, "image/webp");

    // Safari n'encode pas le WebP (il renvoie un PNG) : on passe en JPEG.
    // Le JPEG n'a pas de transparence : fond blanc, sinon les zones transparentes deviennent noires
    if (!blob || blob.type !== "image/webp") {
        ctx.fillStyle = "#fff";
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        blob = await toBlob(canvas, "image/jpeg");
    }
    bitmap.close();

    // Petite image déjà plus légère que sa version compressée : on garde l'original
    if (!blob || (scale === 1 && blob.size >= file.size)) return file;

    const name = file.name.replace(/\.[^.]+$/, "") + EXTENSIONS[blob.type];
    return new File([blob], name, { type: blob.type });
}

// ======= UPLOAD DÈS LE CHOIX DE L'IMAGE ========
document.querySelectorAll(".gallery__upload input[type=file]").forEach((input) => {
    input.addEventListener("change", async () => {
        if (input.files.length === 0) return;

        const label = input.closest(".gallery__upload");
        label.lastElementChild.textContent = "Envoi en cours…";

        try {
            const files = new DataTransfer();
            files.items.add(await compressImage(input.files[0]));
            input.files = files.files;
        } catch (error) {
            // Image illisible par le navigateur (HEIC dans Chrome, par exemple) : on envoie l'original, le serveur répondra
            console.warn("Compression impossible, envoi de l'image d'origine :", error);
        }

        // requestSubmit() et pas submit() : l'événement submit doit partir, pour le jeton CSRF
        input.form.requestSubmit();
    });
});

// ======= CONFIRMATION AVANT SUPPRESSION ========
document.querySelectorAll("form[data-confirm]").forEach((form) => {
    form.addEventListener("submit", (event) => {
        if (!confirm(form.dataset.confirm)) event.preventDefault();
    });
});
