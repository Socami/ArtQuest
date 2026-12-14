// ======= VITRINE : 3 TROPHÉES MAXIMUM ========
// Démo uniquement : côté Symfony, chaque clic enverra une requête POST.
const MAX_SHOWCASE = 3;
const trophies = document.getElementById("trophies");
const counter = document.getElementById("showcase-count");

trophies.addEventListener("click", (event) => {
    const star = event.target.closest(".trophy__star");
    if (!star) return;

    const activeCount = trophies.querySelectorAll(".trophy__star.is-active").length;
    const isActive = star.classList.contains("is-active");

    if (!isActive && activeCount >= MAX_SHOWCASE) {
        alert("Ta vitrine est pleine : retire d'abord un trophée.");
        return;
    }

    star.classList.toggle("is-active");
    star.setAttribute("aria-label", isActive ? "Mettre en vitrine" : "Retirer de la vitrine");
    counter.textContent = trophies.querySelectorAll(".trophy__star.is-active").length;
});
