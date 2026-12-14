// ======= TROPHÉE ROUILLÉ À GRATTER ========
// La rareté est déjà tirée par le serveur : on ne fait que la dévoiler.
const scratch = document.getElementById("scratch");
const canvas = document.getElementById("scratch-canvas");
const reveal = document.getElementById("reveal");
const ctx = canvas.getContext("2d", { willReadFrequently: true });

const BRUSH_SIZE = 28;
const REVEAL_THRESHOLD = 0.55; // 55 % nettoyé = révélé
let isDrawing = false;
let isRevealed = false;
let moves = 0;

// ======= DESSIN DE LA ROUILLE ========
function drawRust() {
    const { width, height } = canvas.getBoundingClientRect();
    canvas.width = width;
    canvas.height = height;

    ctx.fillStyle = "#8a5636";
    ctx.fillRect(0, 0, width, height);

    const colors = ["#6e3f24", "#a8693d", "#5a3420", "#b97a46"];
    for (let i = 0; i < 900; i++) {
        ctx.fillStyle = colors[i % colors.length];
        ctx.globalAlpha = Math.random() * 0.6 + 0.2;
        ctx.beginPath();
        ctx.arc(Math.random() * width, Math.random() * height, Math.random() * 6 + 1, 0, Math.PI * 2);
        ctx.fill();
    }
    ctx.globalAlpha = 1;
}

// ======= GRATTAGE ========
function scratchAt(event) {
    const rect = canvas.getBoundingClientRect();
    const x = event.clientX - rect.left;
    const y = event.clientY - rect.top;

    ctx.globalCompositeOperation = "destination-out";
    ctx.beginPath();
    ctx.arc(x, y, BRUSH_SIZE, 0, Math.PI * 2);
    ctx.fill();
    ctx.globalCompositeOperation = "source-over";

    moves++;
    if (moves % 10 === 0) checkProgress();
}

function checkProgress() {
    const pixels = ctx.getImageData(0, 0, canvas.width, canvas.height).data;
    let cleared = 0;
    for (let i = 3; i < pixels.length; i += 16) {
        if (pixels[i] === 0) cleared++;
    }
    if (cleared / (pixels.length / 16) > REVEAL_THRESHOLD) revealTrophy();
}

function revealTrophy() {
    if (isRevealed) return;
    isRevealed = true;
    scratch.classList.add("is-revealed");
    reveal.classList.add("is-visible");

    // La rareté est déjà en base : ce POST passe seulement "revealed" à true
    const body = new FormData();
    body.append("_token", scratch.dataset.revealToken);
    fetch(scratch.dataset.revealUrl, { method: "POST", body })
        .then((response) => {
            if (!response.ok) console.warn("Révélation non enregistrée :", response.status);
        })
        .catch((error) => console.warn("Révélation non enregistrée :", error));
}

// ======= ÉVÉNEMENTS (souris + tactile) ========
canvas.addEventListener("pointerdown", (event) => {
    isDrawing = true;
    canvas.setPointerCapture(event.pointerId);
    scratchAt(event);
});

canvas.addEventListener("pointermove", (event) => {
    if (isDrawing && !isRevealed) scratchAt(event);
});

canvas.addEventListener("pointerup", () => {
    isDrawing = false;
    checkProgress();
});

drawRust();
