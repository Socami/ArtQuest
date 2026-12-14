// ======= CONFIRMATION AVANT UNE ACTION ========
// Tout formulaire avec data-confirm demande une confirmation avant de partir
document.addEventListener("submit", (event) => {
    const message = event.target.dataset.confirm;
    if (message && !confirm(message)) event.preventDefault();
});
