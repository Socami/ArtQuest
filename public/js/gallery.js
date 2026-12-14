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
