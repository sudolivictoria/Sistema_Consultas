/*
 * LOGIN: botón del ojo para mostrar u ocultar la contraseña.
 */
const botonVer = document.getElementById("verClave");
const campoClave = document.getElementById("clave");

botonVer.addEventListener("click", function () {
  const oculta = campoClave.type === "password";
  campoClave.type = oculta ? "text" : "password";
  botonVer.setAttribute("aria-label", oculta ? "Ocultar contraseña" : "Mostrar contraseña");
});
