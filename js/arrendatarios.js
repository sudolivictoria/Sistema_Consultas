$(function () {
  //---------config tabla arrendatarios---------
  //---la tabla solo existe cuando ya se entró a un parque (antes se muestra "Ver mi parque")
  if ($("#tablaArrendatarios").length) {
    //---número de la columna "Parque" (-1 si no existe: clave de un solo parque).
    //---Se calcula ANTES de crear la tabla, porque después DataTables la oculta.
    const colParque = $("#tablaArrendatarios th.col-parque").index();

    const opciones = {
      order: [], //---se respeta el orden de PHP (por parque y luego por arrendatario)
      columnDefs: [{ targets: "no-ordenar", orderable: false }], //---"no-ordenar" = clase del <th> (Venta autorizada)
      language: {
        info: "Mostrando <strong>_START_–_END_</strong> de <strong>_TOTAL_</strong> arrendatarios",
        zeroRecords:
          '<div class="tabla-vacia"><strong>Sin resultados</strong><span>No hay arrendatarios que coincidan con la búsqueda.</span></div>',
        emptyTable:
          '<div class="tabla-vacia"><strong>Sin arrendatarios</strong><span>Todavía no hay arrendatarios registrados.</span></div>',
      },
    };

    //---GERENCIAS (varios parques): en vez de repetir el parque en cada fila, la columna se oculta
    if (colParque >= 0) {
      opciones.columnDefs.push({ targets: colParque, visible: false });
      opciones.orderFixed = { pre: [[colParque, "asc"]] };
      opciones.drawCallback = function () {
        const api = this.api();
        const columnas = api.columns(":visible").count();

        //---cuántos arrendatarios tiene cada parque (con la búsqueda aplicada, en todas las páginas)
        const totales = {};
        $(api.rows({ search: "applied" }).nodes()).each(function () {
          const parque = this.dataset.parque;
          totales[parque] = (totales[parque] || 0) + 1;
        });

        //---se pone el título antes de la primera fila de cada parque de ESTA página
        let anterior = null;
        $(api.rows({ page: "current" }).nodes()).each(function () {
          const parque = this.dataset.parque;
          if (parque === anterior) return;
          anterior = parque;
          const total = totales[parque];
          const celda = $('<td class="grupo-celda">').attr("colspan", columnas)
            .append($('<strong>').text(parque))
            .append($('<span class="grupo-total">').text(total + (total === 1 ? " arrendatario" : " arrendatarios")));
          $(this).before($('<tr class="fila-grupo">').append(celda));
        });
      };
    }

    const tabla = crearTabla("#tablaArrendatarios", opciones);

    //------buscador
    $("#buscadorCustom").on("input", function () {
      tabla.search(this.value).draw();
    });

    //------filtro por parque (solo existe con clave de gerencia)
    $("#filtroParque").on("change", function () {
      const valor = this.value ? "^" + $.fn.dataTable.util.escapeRegex(this.value) + "$" : "";
      tabla.column(colParque).search(valor, true, false).draw();
    });
  }

  //-------ventana de las clausulas del contrato
  $("#btnClausulas").on("click", function () {
    document.getElementById("modalClausulas").showModal();
  });

  //-------ventana de la clave del parque ("Ver mi parque")
  const modalParque = document.getElementById("modalParque");
  $("#btnVerParque").on("click", function () {
    modalParque.showModal();
  });
  //---si la clave fue incorrecta, PHP marca la ventana con data-abrir: se abre sola para mostrar el error
  if (modalParque && modalParque.hasAttribute("data-abrir")) {
    modalParque.showModal();
  }

  //-----botón "Entrar": mientras el servidor revisa la clave se muestra "Entrando…" con un círculo girando.
  //-----disabled: así no se envía dos veces si presionan varias veces.
  const btnEntrar = document.getElementById("btnEntrar");
  const textoEntrar = btnEntrar ? btnEntrar.innerHTML : "";
  $("#modalParque form").on("submit", function () {
    btnEntrar.disabled = true;
    btnEntrar.classList.add("btn-cargando");
    btnEntrar.innerHTML = '<span class="circulo-carga" aria-hidden="true"></span> Entrando…';
  });
  //-----si vuelven con el botón "atrás" del navegador, la página puede salir de la memoria
  //-----con el botón todavía en "Entrando…": se regresa a como estaba
  window.addEventListener("pageshow", function () {
    if (!btnEntrar) return;
    btnEntrar.disabled = false;
    btnEntrar.classList.remove("btn-cargando");
    btnEntrar.innerHTML = textoEntrar;
  });

  //-----botón del ojo: muestra u oculta la clave
  $("#verClave").on("click", function () {
    const campo = document.getElementById("clave");
    const oculta = campo.type === "password";
    campo.type = oculta ? "text" : "password";
    this.setAttribute("aria-label", oculta ? "Ocultar clave" : "Mostrar clave");
  });

  //-----close modal: los botones de cerrar y el clic en el fondo oscuro sirven para las dos ventanas
  //-----closest("dialog") = la ventana en la que está el botón
  $(".btn-cerrar-modal").on("click", function () {
    this.closest("dialog").close();
  });
  $("dialog.modal").on("click", function (e) {
    if (e.target === this) this.close();
  });
});
