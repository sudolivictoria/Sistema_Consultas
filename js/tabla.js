/*
 * CONFIGURACIÓN COMÚN DE LAS TABLAS (DataTables)
 * Uso: const tabla = crearTabla("#miTabla", { pageLength: 10 });
 * El segundo parámetro solo trae lo que esa tabla hace distinto; se mezcla con lo de aquí.
 */
function crearTabla(selector, opciones) {
  //----mismo estilo que los íconos de PHP (inc/iconos.php)
  const icono = (trazo) =>
    '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + trazo + "</svg>";
  const chevronIzq = icono('<path d="M15 18l-6-6 6-6"></path>');
  const chevronDer = icono('<path d="M9 18l6-6-6-6"></path>');
  const dobleIzq = icono('<path d="M11 18l-6-6 6-6"></path><path d="M18 18l-6-6 6-6"></path>');   //----« primera página
  const dobleDer = icono('<path d="M6 18l6-6-6-6"></path><path d="M13 18l6-6-6-6"></path>');    //----» última página

  const base = {
    autoWidth: false,
    pagingType: "full", //----botones « ‹ › » sin números de página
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

  //----$.extend(true, ...): mezcla las opciones de la página encima de las de aquí
  const tabla = $(selector).DataTable($.extend(true, base, opciones));
  //----cada vez que la tabla se redibuja (buscar, ordenar, cambiar de página) se revisan las etiquetas
  tabla.on("draw", function () {
    resaltarChips(tabla);
  });
  return tabla;
}

/*
 * ----------------------------------------------------------------------------
 * BOTÓN "+N más" DE LA VENTA AUTORIZADA (lo arma chips_venta() en inc/funciones.php)
 * ----------------------------------------------------------------------------
 */

//----abre (true) o cierra (false) las etiquetas ocultas de una celda
function mostrarExtras(boton, abrir) {
  $(boton).siblings(".chip-extra").prop("hidden", !abrir);
  boton.setAttribute("aria-expanded", abrir);
  boton.textContent = abrir ? "Ver menos" : boton.dataset.texto;
}

//----clic en "+N más" / "Ver menos". Con $(document).on funciona también en filas que aparecen al cambiar de página.
$(document).on("click", ".chip-mas", function () {
  delete this.dataset.auto;   //----lo abrió/cerró la persona: la búsqueda ya no lo cierra sola
  mostrarExtras(this, this.getAttribute("aria-expanded") !== "true");
});

//----minúsculas y sin tildes, para comparar sin importar cómo se escribió
function sinTildes(texto) {
  return texto.normalize("NFD").replace(/[̀-ͯ]/g, "").toLowerCase();
}

/*
 * resaltarChips(): al buscar, marca las etiquetas que coinciden.
 * Si una oculta coincide, abre el "+N más" solo; al dejar de coincidir lo vuelve a cerrar.
 */
function resaltarChips(tabla) {
  //----palabras de 2 letras o más (DataTables también busca palabra por palabra)
  const palabras = sinTildes(tabla.search()).split(/\s+/).filter((p) => p.length >= 2);

  $(tabla.rows({ page: "current" }).nodes()).find(".chips").each(function () {
    let ocultaCoincide = false;

    $(this).children(".chip").not(".chip-mas").each(function () {
      const texto = sinTildes(this.textContent);
      //----la etiqueta debe contener TODAS las palabras buscadas
      const coincide = palabras.length > 0 && palabras.every((p) => texto.includes(p));
      this.classList.toggle("chip-coincide", coincide);
      if (coincide && this.classList.contains("chip-extra")) ocultaCoincide = true;
    });

    const boton = $(this).children(".chip-mas")[0];
    if (!boton) return;
    //----data-auto = lo abrió la búsqueda (no la persona), así se sabe que se puede cerrar solo
    if (ocultaCoincide) {
      boton.dataset.auto = "1";
      mostrarExtras(boton, true);
    } else if (boton.dataset.auto) {
      delete boton.dataset.auto;
      mostrarExtras(boton, false);
    }
  });
}
