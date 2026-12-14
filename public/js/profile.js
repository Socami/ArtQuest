// ======= VITRINE : 3 TROPHÉES MAXIMUM ========
// Chaque étoile est un formulaire POST : le serveur enregistre et vérifie aussi la limite
const trophies = document.getElementById("trophies");
const MAX_SHOWCASE = Number(trophies.dataset.maxShowcase);

trophies.addEventListener("submit", (event) => {
    const star = event.target.querySelector(".trophy__star");
    if (!star || star.classList.contains("is-active")) return;

    const activeCount = trophies.querySelectorAll(".trophy__star.is-active").length;
    if (activeCount >= MAX_SHOWCASE) {
        event.preventDefault();
        alert("Ta vitrine est pleine : retire d'abord un trophée.");
    }
});

// ======= TITRE : ENREGISTRÉ DÈS LE CHOIX ========
const titleForm = document.getElementById("title-form");
titleForm.querySelector("select").addEventListener("change", () => titleForm.requestSubmit());
