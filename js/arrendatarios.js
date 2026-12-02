/*
 * CONSULTA PÚBLICA DE ARRENDATARIOS: tabla, filtro por parque, ventana de la clave y de cláusulas.
 */
$(function () {
  //----la tabla solo existe cuando ya se entró con una clave
  if ($("#tablaArrendatarios").length) {
    //----posición de la columna "Parque" (-1 si no existe: clave de un solo parque).
    //----Se calcula ANTES de crear la tabla, porque después DataTables la oculta.
    const colParque = $("#tablaArrendatarios th.col-parque").index();

    const opciones = {
      order: [], //----se respeta el orden que trae PHP (parque y luego arrendatario)
      columnDefs: [{ targets: "no-ordenar", orderable: false }], //----"no-ordenar" = clase del <th>
      language: {
        info: "Mostrando <strong>_START_–_END_</strong> de <strong>_TOTAL_</strong> arrendatarios",
        zeroRecords:
          '<div class="tabla-vacia"><strong>Sin resultados</strong><span>No hay arrendatarios que coincidan con la búsqueda.</span></div>',
        emptyTable:
          '<div class="tabla-vacia"><strong>Sin arrendatarios</strong><span>Todavía no hay arrendatarios registrados.</span></div>',
      },
    };

    //----GERENCIAS (varios parques): la columna "Parque" se oculta y cada parque se muestra como título de grupo
    if (colParque >= 0) {
      opciones.columnDefs.push({ targets: colParque, visible: false });
      opciones.orderFixed = { pre: [[colParque, "asc"]] }; //----siempre agrupado por parque, aunque se ordene otra columna
      opciones.drawCallback = function () {
        const api = this.api();
        const columnas = api.columns(":visible").count();

        //----arrendatarios por parque (con la búsqueda aplicada, en todas las páginas)
        const totales = {};
        $(api.rows({ search: "applied" }).nodes()).each(function () {
          const parque = this.dataset.parque;
          totales[parque] = (totales[parque] || 0) + 1;
        });

        //----fila de título antes de la primera fila de cada parque en ESTA página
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

    $("#buscadorCustom").on("input", function () {
      tabla.search(this.value).draw();
    });

    //----filtro por parque (solo con clave de gerencia). ^...$ = nombre exacto, no "contiene".
    $("#filtroParque").on("change", function () {
      const valor = this.value ? "^" + $.fn.dataTable.util.escapeRegex(this.value) + "$" : "";
      tabla.column(colParque).search(valor, true, false).draw();
    });
  }

  //----ventana de las cláusulas del contrato
  $("#btnClausulas").on("click", function () {
    document.getElementById("modalClausulas").showModal();
  });

  //----ventana de la clave ("Ver mi parque")
  const modalParque = document.getElementById("modalParque");
  $("#btnVerParque").on("click", function () {
    modalParque.showModal();
  });
  //----clave incorrecta: PHP marca la ventana con data-abrir y se abre sola con el error
  if (modalParque && modalParque.hasAttribute("data-abrir")) {
    modalParque.showModal();
  }

  //----botón "Entrar": muestra "Entrando…" mientras el servidor revisa la clave.
  //----disabled evita que se envíe dos veces.
  const btnEntrar = document.getElementById("btnEntrar");
  const textoEntrar = btnEntrar ? btnEntrar.innerHTML : "";
  $("#modalParque form").on("submit", function () {
    btnEntrar.disabled = true;
    btnEntrar.classList.add("btn-cargando");
    btnEntrar.innerHTML = '<span class="circulo-carga" aria-hidden="true"></span> Entrando…';
  });
  //----al volver con "atrás", el navegador puede mostrar la página con el botón aún en "Entrando…": se restaura
  window.addEventListener("pageshow", function () {
    if (!btnEntrar) return;
    btnEntrar.disabled = false;
    btnEntrar.classList.remove("btn-cargando");
    btnEntrar.innerHTML = textoEntrar;
  });

  //----botón del ojo: muestra u oculta la clave
  $("#verClave").on("click", function () {
    const campo = document.getElementById("clave");
    const oculta = campo.type === "password";
    campo.type = oculta ? "text" : "password";
    this.setAttribute("aria-label", oculta ? "Ocultar clave" : "Mostrar clave");
  });

  //----cerrar ventanas: botones de cerrar o clic en el fondo oscuro.
  //----closest("dialog") = la ventana donde está el botón
  $(".btn-cerrar-modal").on("click", function () {
    this.closest("dialog").close();
  });
  $("dialog.modal").on("click", function (e) {
    if (e.target === this) this.close();
  });
});
