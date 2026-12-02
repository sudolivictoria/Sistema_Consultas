/*
 * CONSULTA PÚBLICA DE CONVENIOS: tabla, filtros y modal de detalle.
 */
$(function () {
  // ---------------------------------------------------------------------------
  // ---------------------------------TABLA-------------------------------------
  // ---------------------------------------------------------------------------
  const tabla = crearTabla("#tablaConvenios", {
    order: [[0, "asc"]],
    columnDefs: [
      { targets: [6, 7], visible: false }, //----exoneración y promoción: ocultas, solo para filtrar
      { targets: 8, orderable: false },
    ],
    language: {
      info: "Mostrando <strong>_START_–_END_</strong> de <strong>_TOTAL_</strong> convenios",
      zeroRecords:
        '<div class="tabla-vacia"><strong>Sin resultados</strong><span>No hay convenios que coincidan con la búsqueda o el filtro.</span></div>',
    },
  });

  $("#buscadorCustom").on("input", function () {
    tabla.search(this.value).draw();
  });

  // ---------------------------------------------------------------------------
  // ------Filtros (Todos / Vigentes / No vigentes / Exoneración / Promoción)---
  // ---------------------------------------------------------------------------
  $(".tab").on("click", function () {
    const boton = $(this);

    //----estado activo del botón
    $(".tab").removeClass("activa").attr("aria-pressed", "false");
    boton.addClass("activa").attr("aria-pressed", "true");

    //----limpia filtros previos (col 2 = estado, 6 = exoneración, 7 = promoción)
    tabla.column(2).search("");
    tabla.column(6).search("");
    tabla.column(7).search("");

    //----aplica el filtro del botón. Regex ^...$ = valor exacto
    if (boton.data("tipo") === "vigencia") {
      tabla.column(2).search("^" + boton.data("val") + "$", true, false);
    } else if (boton.data("tipo") === "exprom") {
      tabla.column(boton.data("col")).search("^SI$", true, false);
    }
    tabla.draw();
  });

  // ---------------------------------------------------------------------------
  // -------------------------DETALLE DEL CONVENIO------------------------------
  // ---------------------------------------------------------------------------
  const modal = document.getElementById("modalDetalle");

  //----recarga con el modal abierto: se reabre (ref guardada en localStorage)
  const refGuardada = localStorage.getItem("modalDetalleRef");
  if (refGuardada) {
    //----busca en TODAS las filas, no solo en la página visible
    const boton = $(tabla.rows().nodes())
      .find(".btn-detalle")
      .filter(function () {
        return $(this).data("convenio").ref === refGuardada;
      });
    if (boton.length) mostrarDetalle(boton.data("convenio"));
  }

  //----"Ver": datos en data-convenio (JSON generado en PHP)
  $(document).on("click", ".btn-detalle", function () {
    const datos = $(this).data("convenio");
    localStorage.setItem("modalDetalleRef", datos.ref);
    mostrarDetalle(datos);
  });

  //----cerrar: botones o clic en el backdrop
  $(".btn-cerrar-modal").on("click", function () {
    modal.close();
  });
  $(modal).on("click", function (e) {
    if (e.target === modal) modal.close();
  });
  modal.addEventListener("close", function () {
    localStorage.removeItem("modalDetalleRef");
  });

  //----llena el modal con los datos del convenio y lo abre
  function mostrarDetalle(d) {
    $("#m-ref").text(d.ref);
    $("#m-inst").text(d.inst);
    $("#m-sus").text(d.sus);
    $("#m-ven").text(d.ven);
    $("#m-plazo").text(d.plazo);

    //----estado: texto y color
    const vigente = d.vig === "SI";
    $("#m-estado")
      .text(vigente ? "Vigente" : "No vigente")
      .toggleClass("estado-vigente", vigente)
      .toggleClass("estado-vencido", !vigente);

    mostrarSeccion("#padre-desc", "#m-desc", d.desc);
    mostrarSeccion("#padre-ex", "#m-ex", d.ex);
    mostrarSeccion("#padre-prom", "#m-prom", d.prom);
    mostrarSeccion("#padre-com", "#m-com", d.com);
    alternarColores();

    if (!modal.open) modal.showModal();
  }

  //----muestra la sección si tiene texto; si no, la oculta.
  //----.text() y no .html(): el contenido se trata como texto plano (previene XSS)
  function mostrarSeccion(idSeccion, idTexto, texto) {
    const hayTexto = texto && String(texto).trim() !== "";
    if (hayTexto) $(idTexto).text(texto);
    $(idSeccion).toggle(Boolean(hayTexto));
  }

  //----alterna azul/verde en los círculos de las secciones visibles
  function alternarColores() {
    $(".detalle-seccion")
      .filter(function () {
        return this.style.display !== "none";
      })
      .each(function (i) {
        $(this)
          .find(".detalle-circulo")
          .toggleClass("circulo-azul", i % 2 === 0)
          .toggleClass("circulo-verde", i % 2 === 1);
      });
  }
});
