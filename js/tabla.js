/*
 * CONFIGURACIÓN COMÚN DE DataTables
 * Uso: const tabla = crearTabla("#miTabla", { pageLength: 10 });
 * El segundo parámetro solo trae lo específico de esa tabla; se fusiona con los defaults.
 */
function crearTabla(selector, opciones) {
  //----mismo formato que inc/iconos.php
  const icono = (trazo) =>
    '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + trazo + "</svg>";
  const chevronIzq = icono('<path d="M15 18l-6-6 6-6"></path>');
  const chevronDer = icono('<path d="M9 18l6-6-6-6"></path>');
  const dobleIzq = icono('<path d="M11 18l-6-6 6-6"></path><path d="M18 18l-6-6 6-6"></path>');   //----« primera página
  const dobleDer = icono('<path d="M6 18l6-6-6-6"></path><path d="M13 18l6-6-6-6"></path>');    //----» última página

  const base = {
    autoWidth: false,
    pagingType: "full", //----paginación « ‹ › » sin números
    pageLength: 5,
    dom: 'r<"tabla-scroll"t><"tabla-pie"ip>',
    language: {
      info: "Mostrando <strong>_START_–_END_</strong> de <strong>_TOTAL_</strong> registros",
      infoEmpty: "Sin registros",
      infoFiltered: "",
      zeroRecords: '<div class="tabla-vacia"><strong>Sin resultados</strong><span>No hay registros que coincidan con la búsqueda.</span></div>',
      emptyTable: '<div class="tabla-vacia"><strong>Sin registros</strong><span>Todavía no hay información para mostrar.</span></div>',
      paginate: { first: dobleIzq, previous: chevronIzq, next: chevronDer, last: dobleDer },
      aria: { paginate: { first: "Primera página", previous: "Página anterior", next: "Página siguiente", last: "Última página" } },
    },
  };

  //----$.extend(true, ...): deep merge de las opciones de la página sobre los defaults
  const tabla = $(selector).DataTable($.extend(true, base, opciones));
  //----en cada redraw (búsqueda, orden, paginación) se recalculan los chips resaltados
  tabla.on("draw", function () {
    resaltarChips(tabla);
  });
  return tabla;
}

/*
 * ----------------------------------------------------------------------------
 * BOTÓN "+N más" DE VENTA AUTORIZADA (HTML generado por chips_venta() en inc/funciones.php)
 * ----------------------------------------------------------------------------
 */

//----expande (true) o colapsa (false) los chips ocultos de una celda
function mostrarExtras(boton, abrir) {
  $(boton).siblings(".chip-extra").prop("hidden", !abrir);
  boton.setAttribute("aria-expanded", abrir);
  boton.textContent = abrir ? "Ver menos" : boton.dataset.texto;
}

//----toggle "+N más" / "Ver menos". Delegado en document: funciona en filas renderizadas al paginar.
$(document).on("click", ".chip-mas", function () {
  delete this.dataset.auto;   //----acción manual: la búsqueda ya no lo colapsa sola
  mostrarExtras(this, this.getAttribute("aria-expanded") !== "true");
});

//----lowercase y sin tildes, para comparar sin importar cómo se escribió
function sinTildes(texto) {
  return texto.normalize("NFD").replace(/[̀-ͯ]/g, "").toLowerCase();
}

/*
 * resaltarChips(): resalta los chips que coinciden con la búsqueda.
 * Si coincide uno oculto, expande el "+N más"; al dejar de coincidir lo colapsa.
 */
function resaltarChips(tabla) {
  //----términos de 2+ caracteres (DataTables también busca por palabra)
  const palabras = sinTildes(tabla.search()).split(/\s+/).filter((p) => p.length >= 2);

  $(tabla.rows({ page: "current" }).nodes()).find(".chips").each(function () {
    let ocultaCoincide = false;

    $(this).children(".chip").not(".chip-mas").each(function () {
      const texto = sinTildes(this.textContent);
      //----el chip debe contener TODOS los términos
      const coincide = palabras.length > 0 && palabras.every((p) => texto.includes(p));
      this.classList.toggle("chip-coincide", coincide);
      if (coincide && this.classList.contains("chip-extra")) ocultaCoincide = true;
    });

    const boton = $(this).children(".chip-mas")[0];
    if (!boton) return;
    //----data-auto = expandido por la búsqueda (no por el usuario): se puede colapsar solo
    if (ocultaCoincide) {
      boton.dataset.auto = "1";
      mostrarExtras(boton, true);
    } else if (boton.dataset.auto) {
      delete boton.dataset.auto;
      mostrarExtras(boton, false);
    }
  });
}
