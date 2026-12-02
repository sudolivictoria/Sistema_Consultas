/*
 * PRELOADER: oculta el overlay en el evento load (imágenes, CSS y scripts cargados).
 */
window.addEventListener("load", function () {
  const preloader = document.getElementById("preloader");
  if (!preloader) return;

  preloader.classList.add("oculto");
  setTimeout(function () {
    preloader.remove();
  }, 400);
});
