// ======= AJOUT / SUPPRESSION DE CATÉGORIES ========
const list = document.getElementById("categories");
const template = document.getElementById("category-template");
const addButton = document.getElementById("add-category");
const deadlineInput = document.querySelector("input[type=date]");

// Symfony lit les lignes par leur index : chaque nouvelle ligne prend le suivant libre, même après une suppression
let nextIndex = Number(list.dataset.index);

addButton.addEventListener("click", () => {
    list.insertAdjacentHTML("beforeend", template.innerHTML.replaceAll("__name__", nextIndex++));
    updateMedal();
    list.lastElementChild.querySelector("input").focus();
});

list.addEventListener("click", (event) => {
    if (!event.target.matches(".category-row__remove")) return;
    if (list.children.length === 1) return; // au moins une catégorie
    event.target.closest(".category-row").remove();
    updateMedal();
});

// ======= APERÇU DE LA MÉDAILLE ========
// Même calcul que le service côté Symfony : livrables + jours entre la création et la deadline
const preview = document.getElementById("medal-preview");
const detail = document.getElementById("medal-detail");

function updateMedal() {
    const deliverables = [...list.querySelectorAll(".category-row__count")]
        .reduce((sum, input) => sum + (parseInt(input.value, 10) || 0), 0);

    // Date de création du projet (aujourd'hui pour un nouveau projet)
    const createdAt = new Date(list.closest("form").dataset.createdAt);
    let days = 0;
    if (deadlineInput.value) {
        const diff = new Date(deadlineInput.value) - createdAt;
        days = Math.max(0, Math.round(diff / 86400000));
    }

    const score = deliverables + days;
    let medal = { name: "Bronze", modifier: "" };
    if (score >= 25) medal = { name: "Or", modifier: "medal-preview--gold" };
    else if (score >= 10) medal = { name: "Argent", modifier: "medal-preview--silver" };

    preview.textContent = medal.name;
    preview.className = `medal-preview ${medal.modifier}`;
    detail.textContent = `Score : ${score} (${deliverables} livrables + ${days} jours)`;
}

list.addEventListener("input", updateMedal);
deadlineInput.addEventListener("input", updateMedal);
updateMedal();
