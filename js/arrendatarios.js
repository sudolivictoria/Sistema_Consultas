/*
 * CONSULTA PÚBLICA DE ARRENDATARIOS: tabla, filtro por parque, modal de clave y de cláusulas.
 */
$(function () {
  //----la tabla solo existe con acceso
  if ($("#tablaArrendatarios").length) {
    const colParque = $("#tablaArrendatarios th.col-parque").index();

    const opciones = {
      order: [], //----respeta el orden del SQL (parque, arrendatario)
      columnDefs: [{ targets: "no-ordenar", orderable: false }], //----"no-ordenar" = clase del <th>
      language: {
        info: "Mostrando <strong>_START_–_END_</strong> de <strong>_TOTAL_</strong> arrendatarios",
        zeroRecords:
          '<div class="tabla-vacia"><strong>Sin resultados</strong><span>No hay arrendatarios que coincidan con la búsqueda.</span></div>',
        emptyTable:
          '<div class="tabla-vacia"><strong>Sin arrendatarios</strong><span>Todavía no hay arrendatarios registrados.</span></div>',
      },
    };

    //----GERENCIAS: la columna "Parque" se oculta y cada parque se muestra como fila de grupo
    if (colParque >= 0) {
      opciones.columnDefs.push({ targets: colParque, visible: false });
      opciones.orderFixed = { pre: [[colParque, "asc"]] }; //----orden fijo por parque, aunque se ordene otra columna
      opciones.drawCallback = function () {
        const api = this.api();
        const columnas = api.columns(":visible").count();

        //----total por parque (con la búsqueda aplicada, en todas las páginas)
        const totales = {};
        $(api.rows({ search: "applied" }).nodes()).each(function () {
          const parque = this.dataset.parque;
          totales[parque] = (totales[parque] || 0) + 1;
        });

        //----fila de grupo antes de la primera fila de cada parque en la página actual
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

    //----filtro por parque (solo gerencias). Regex ^...$ = coincidencia exacta, no "contiene".
    $("#filtroParque").on("change", function () {
      const valor = this.value ? "^" + $.fn.dataTable.util.escapeRegex(this.value) + "$" : "";
      tabla.column(colParque).search(valor, true, false).draw();
    });
  }

  //----modal de cláusulas
  $("#btnClausulas").on("click", function () {
    document.getElementById("modalClausulas").showModal();
  });

  //----modal de clave ("Ver mi parque")
  const modalParque = document.getElementById("modalParque");
  $("#btnVerParque").on("click", function () {
    modalParque.showModal();
  });
  //----clave incorrecta: PHP agrega data-abrir y el modal se abre con el error
  if (modalParque && modalParque.hasAttribute("data-abrir")) {
    modalParque.showModal();
  }

  //----"Entrar": muestra "Entrando…" mientras responde el servidor.
  //----disabled previene doble envío.
  const btnEntrar = document.getElementById("btnEntrar");
  const textoEntrar = btnEntrar ? btnEntrar.innerHTML : "";
  $("#modalParque form").on("submit", function () {
    btnEntrar.disabled = true;
    btnEntrar.classList.add("btn-cargando");
    btnEntrar.innerHTML = '<span class="circulo-carga" aria-hidden="true"></span> Entrando…';
  });
  //----bfcache: al volver con "Atrás" el botón puede quedar en "Entrando…"; se restaura
  window.addEventListener("pageshow", function () {
    if (!btnEntrar) return;
    btnEntrar.disabled = false;
    btnEntrar.classList.remove("btn-cargando");
    btnEntrar.innerHTML = textoEntrar;
  });

  //----toggle mostrar/ocultar clave
  $("#verClave").on("click", function () {
    const campo = document.getElementById("clave");
    const oculta = campo.type === "password";
    campo.type = oculta ? "text" : "password";
    this.setAttribute("aria-label", oculta ? "Ocultar clave" : "Mostrar clave");
  });

  //----cerrar modales: botón de cerrar o clic en el backdrop.
  //----closest("dialog") = el modal que contiene el botón
  $(".btn-cerrar-modal").on("click", function () {
    this.closest("dialog").close();
  });
  $("dialog.modal").on("click", function (e) {
    if (e.target === this) this.close();
  });
});
