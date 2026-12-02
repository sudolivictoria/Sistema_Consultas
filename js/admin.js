/*
 * PANEL ADMINISTRATIVO: tablas, diálogo de eliminar, toast, drawer,
 * input de etiquetas, select con buscador y upload del PDF.
 */
$(function () {
  // ---------------------------------------------------------------------------
  // -----------------------------TABLAS DEL PANEL------------------------------
  // ---------------------------------------------------------------------------
  $(".tabla-admin").each(function () {
    const tabla = crearTabla(this, {
      order: [],
      pageLength: 5,
      columnDefs: [{ orderable: false, targets: -1 }], //----columna Acciones sin ordenamiento
      language: { info: "Página <strong>_PAGE_</strong> de _PAGES_" },
    });

    //----búsqueda global de la tabla
    $("#buscarTabla").on("input", function () {
      tabla.search(this.value).draw();
    });
  });

  // ---------------------------------------------------------------------------
  // --------------------------VENTANA PARA ELIMINAR----------------------------
  // ---------------------------------------------------------------------------
  const dialogo = document.getElementById("dialogoEliminar");
  let formularioPendiente = null;

  //----intercepta el submit: primero pide confirmación
  $(document).on("submit", ".form-eliminar", function (e) {
    e.preventDefault();
    formularioPendiente = this;
    $("#tituloEliminar").text($(this).data("titulo") || "¿Eliminar este registro?");
    $("#nombreEliminar").text($(this).data("nombre"));
    dialogo.showModal();
  });

  $("#confirmarEliminar").on("click", function () {
    this.disabled = true; //----previene doble envío
    //----submit() nativo: no vuelve a disparar el handler de arriba
    formularioPendiente.submit();
  });

  // ---------------------------------------------------------------------------
  // -----------------------EVITAR GUARDAR DOS VECES----------------------------
  // ---------------------------------------------------------------------------
  //----doble clic en "Guardar" = dos POST = registro duplicado
  $(".drawer-form").on("submit", function () {
    $(this).find('button[type="submit"]').prop("disabled", true);
  });
  //----bfcache: al volver con "Atrás" la página se restaura con el botón aún deshabilitado
  window.addEventListener("pageshow", function () {
    $('.drawer-form button[type="submit"], #confirmarEliminar').prop("disabled", false);
  });

  $("#cancelarEliminar").on("click", function () {
    dialogo.close();
  });

  // ---------------------------------------------------------------------------
  // ---------------------------AVISO (toast)-----------------------------------
  // ---------------------------------------------------------------------------
  //----autocierre a los 3.5 s, o con la X
  const toast = $("#toast");
  if (toast.length) {
    const ocultar = function () {
      toast.addClass("oculto");
    };
    setTimeout(ocultar, 3500);
    toast.find(".toast-cerrar").on("click", ocultar);
  }

  // ---------------------------------------------------------------------------
  // ------------------CERRAR EL PANEL LATERAL CON ESCAPE-----------------------
  // ---------------------------------------------------------------------------
  const cerrarDrawer = document.getElementById("cerrarDrawer");
  if (cerrarDrawer) {
    $(document).on("keydown", function (e) {
      if (e.key === "Escape" && !dialogo.open && !$(e.target).is("input, textarea, select")) {
        window.location = cerrarDrawer.href;
      }
    });
  }

  // ---------------------------------------------------------------------------
  // ---------------CUADROS DE TEXTO QUE CRECEN CON EL CONTENIDO----------------
  // ---------------------------------------------------------------------------
  function ajustarAltura(textarea) {
    textarea.style.height = "auto";
    textarea.style.height = textarea.scrollHeight + 2 + "px";
  }
  $("textarea.entrada")
    .each(function () {
      ajustarAltura(this);
    })
    .on("input", function () {
      ajustarAltura(this);
    });

  // ---------------------------------------------------------------------------
  // -------------CASILLA "VENCIMIENTO INDEFINIDO" (convenios)------------------
  // ---------------------------------------------------------------------------
  //----marcada: deshabilita y vacía la fecha. trigger("change") aplica el estado inicial.
  $("#indefinido")
    .on("change", function () {
      $("#vencimiento").prop("disabled", this.checked);
      if (this.checked) $("#vencimiento").val("");
    })
    .trigger("change");

  // ---------------------------------------------------------------------------
  // ----------------ETIQUETAS DE VENTA AUTORIZADA (arrendatarios)--------------
  // ---------------------------------------------------------------------------
  //----UI de chips; lo que se envía es un input hidden con el CSV
  $(".etiquetas").each(function () {
    const caja = $(this);
    const oculto = $("#" + caja.data("campo")); //----input hidden (valor enviado)
    const entrada = caja.find("input"); //----input de escritura

    //----chips -> CSV en el hidden
    function sincronizar() {
      const lista = caja
        .find(".etiqueta-item")
        .map(function () {
          //----attr() y no data(): data() castea "true", "null" o "1e3" a otros tipos
          return $(this).attr("data-valor");
        })
        .get();
      oculto.val(lista.join(", "));
    }

    //----agrega un chip (sin comas: la coma es el separador)
    function agregar(texto) {
      texto = texto.replace(/,/g, " ").trim();
      if (!texto) return;
      const boton = $('<button type="button" class="etiqueta-quitar">')
        .attr("aria-label", "Quitar " + texto)
        .html('<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6L6 18"></path><path d="M6 6l12 12"></path></svg>');
      $('<span class="etiqueta-item">').attr("data-valor", texto).text(texto).append(boton).insertBefore(entrada);
      sincronizar();
    }

    //----Enter o coma = agregar. Backspace con el campo vacío = quitar el último.
    entrada.on("keydown", function (e) {
      if (e.key === "Enter" || e.key === ",") {
        e.preventDefault();
        agregar(this.value);
        this.value = "";
      } else if (e.key === "Backspace" && this.value === "") {
        caja.find(".etiqueta-item").last().remove();
        sincronizar();
      }
    });

    //----X del chip = quitarlo
    caja.on("click", ".etiqueta-quitar", function () {
      $(this).parent().remove();
      sincronizar();
    });
    //----submit: lo escrito sin Enter también se agrega
    caja.closest("form").on("submit", function () {
      agregar(entrada.val());
      entrada.val("");
    });
  });

  // ---------------------------------------------------------------------------
  // --------------SELECT CON BUSCADOR (parque del arrendatario)----------------
  // ---------------------------------------------------------------------------
  const normalizar = (texto) => texto.normalize("NFD").replace(/[̀-ͯ]/g, "").toLowerCase();

  $("select[data-buscador]").each(function (n) {
    const select = $(this);
    const idLista = "combo-lista-" + n;
    const caja = $('<div class="combo">');
    const entrada = $('<input type="text" class="entrada combo-entrada" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false">')
      .attr({ "aria-controls": idLista, placeholder: select.find('option[value=""]').text() });
    const lista = $('<ul class="combo-lista" role="listbox" hidden>').attr("id", idLista);

    //----un <li> por opción (excepto la vacía "Seleccione…")
    select.find("option").each(function () {
      if (this.value === "") return;
      $('<li role="option">').text(this.text).attr("data-valor", this.value).appendTo(lista);
    });
    const vacio = $('<li class="combo-vacio">Sin resultados</li>').appendTo(lista);

    //----el <label> pasa a apuntar al input visible
    entrada.attr("id", select.attr("id") + "_buscar");
    $('label[for="' + select.attr("id") + '"]').attr("for", entrada.attr("id"));

    //----sin "required" en el select oculto: el navegador no puede mostrar su aviso. PHP valida igual.
    select.prop("required", false).addClass("combo-oculto").after(caja);
    caja.append(entrada, lista);

    //----texto de la opción seleccionada ("" si no hay)
    const textoElegido = () => (select.val() ? select.find("option:selected").text() : "");
    entrada.val(textoElegido());

    //----filtra las opciones que contienen el texto
    function filtrar(texto) {
      const buscado = normalizar(texto);
      let hay = false;
      lista.children("[data-valor]").each(function () {
        const coincide = normalizar($(this).text()).includes(buscado);
        $(this).toggle(coincide).removeClass("activa");
        if (coincide) hay = true;
      });
      vacio.toggle(!hay);
    }
    function abrir() {
      lista.prop("hidden", false);
      entrada.attr("aria-expanded", "true");
    }
    function cerrar() {
      lista.prop("hidden", true);
      entrada.attr("aria-expanded", "false");
    }
    function elegir(li) {
      select.val(li.attr("data-valor"));
      entrada.val(li.text());
      lista.children().attr("aria-selected", "false");
      li.attr("aria-selected", "true");
      cerrar();
    }
    //----flechas: navega entre las opciones visibles
    function mover(paso) {
      const visibles = lista.children("[data-valor]:visible");
      let i = visibles.index(visibles.filter(".activa")) + paso;
      i = Math.max(0, Math.min(visibles.length - 1, i));
      visibles.removeClass("activa").eq(i).addClass("activa")[0]?.scrollIntoView({ block: "nearest" });
    }

    lista.children('[data-valor="' + select.val() + '"]').attr("aria-selected", "true");

    //----focus: lista completa y texto seleccionado (para sobrescribir)
    entrada.on("focus click", function () {
      filtrar("");
      abrir();
      this.select();
    });
    entrada.on("input", function () {
      filtrar(this.value);
      abrir();
    });
    entrada.on("keydown", function (e) {
      if (e.key === "ArrowDown" || e.key === "ArrowUp") {
        e.preventDefault();
        abrir();
        mover(e.key === "ArrowDown" ? 1 : -1);
      } else if (e.key === "Enter" && !lista.prop("hidden")) {
        e.preventDefault(); //----Enter selecciona la opción, no envía el formulario
        //----la marcada con flechas, o la primera visible
        let li = lista.children(".activa:visible").first();
        if (!li.length) li = lista.children("[data-valor]:visible").first();
        if (li.length) elegir(li);
      } else if (e.key === "Escape" && !lista.prop("hidden")) {
        e.stopPropagation(); //----Escape cierra la lista, no el drawer
        entrada.val(textoElegido());
        cerrar();
      }
    });

    //----mousedown + preventDefault: el clic no dispara blur antes de seleccionar
    lista.on("mousedown", "[data-valor]", function (e) {
      e.preventDefault();
      elegir($(this));
    });

    //----blur: si el texto no es una opción válida, restaura la seleccionada
    entrada.on("blur", function () {
      entrada.val(textoElegido());
      cerrar();
    });
  });

  // ---------------------------------------------------------------------------
  // --------------------------SUBIR ARCHIVO PDF--------------------------------
  // ---------------------------------------------------------------------------
  //----input file oculto; la UI visible es su <label>
  const inputArchivo = document.getElementById("pdf");
  if (inputArchivo) {
    const recuadro = $(".selector-archivo");

    //----muestra el nombre del archivo seleccionado
    $(inputArchivo).on("change", function () {
      const archivo = this.files[0];
      $("#nombreArchivo").text(archivo ? archivo.name : "Seleccione un archivo PDF");
    });

    //----drag & drop sobre el recuadro
    recuadro
      .on("dragover", function (e) {
        e.preventDefault();
        recuadro.addClass("arrastrando");
      })
      .on("dragleave", function () {
        recuadro.removeClass("arrastrando");
      })
      .on("drop", function (e) {
        e.preventDefault();
        recuadro.removeClass("arrastrando");
        inputArchivo.files = e.originalEvent.dataTransfer.files; //----asigna el archivo soltado al input
        $(inputArchivo).trigger("change");
      });
  }
});
