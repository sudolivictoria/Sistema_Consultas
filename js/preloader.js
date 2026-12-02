/*
 * PRELOADER: oculta la pantalla de "Cargando…" cuando la página terminó de cargar todo
 * (imágenes, estilos y scripts). Después de la animación (0.4 s) la quita del todo.
 */
window.addEventListener("load", function () {
  const preloader = document.getElementById("preloader");
  if (!preloader) return;

  preloader.classList.add("oculto");
  setTimeout(function () {
    preloader.remove();
  }, 400);
});
