/*
 * CONSULTA PÚBLICA DE EXONERADOS: tabla y búsqueda.
 */
$(function () {
  const tabla = crearTabla("#tablaExonerados", {
    order: [[1, "asc"]], //----por nombre
    columnDefs: [
      { targets: [0, 2], orderable: false },
      { targets: 1, type: "string" },
    ],
    language: {
      zeroRecords:
        '<div class="tabla-vacia"><strong>Sin resultados</strong><span>Esta persona no aparece en el listado de exonerados.</span></div>',
    },
  });

  //----filtra en cada input
  $("#buscadorCustom").on("input", function () {
    tabla.search(this.value).draw();
  });
});
