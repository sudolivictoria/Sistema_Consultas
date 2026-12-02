<?php
/*
 * ARRENDATARIOS - FORMULARIO (crear y editar)
 *   form.php       -> nuevo arrendatario
 *   form.php?id=5  -> editar el arrendatario 5
 * Se muestra como panel lateral encima del listado.
 */

require_once __DIR__ . '/../inc/auth.php';

$id = (int) ($_GET['id'] ?? 0);
$errores = [];

//----Valores iniciales (formulario vacío)
$arr = ['nombre_arrendatario' => '', 'parque_id' => '', 'local_comercial' => '', 'venta_autorizada' => '', 'canon' => ''];

//----Parques para el <select>: [id => nombre]
$parques = array_column($conexion->query("SELECT id, nombre FROM parques ORDER BY nombre")->fetch_all(MYSQLI_ASSOC), 'nombre', 'id');

//----Al editar: se cargan los datos actuales
if ($id) {
    $fila = buscar_registro($conexion, 'arrendatarios', 'nombre_arrendatario, parque_id, local_comercial, venta_autorizada, canon', $id);
    //----No existe (ej. lo borraron en otra pestaña): vuelve al listado con aviso
    if (!$fila) {
        flash('El arrendatario no existe.', 'error');
        redirigir('arrendatarios/index.php');
    }
    $arr = $fila;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    //----Si el token no coincide, se detiene con "Solicitud inválida"
    csrf_verificar();

    $arr = [
        'nombre_arrendatario' => trim($_POST['nombre_arrendatario'] ?? ''),
        'parque_id'           => (int) ($_POST['parque_id'] ?? 0),
        'local_comercial'     => vacio_a_null($_POST['local_comercial'] ?? ''),
        //----Se limpia la lista: sin espacios de más ni elementos vacíos
        'venta_autorizada'    => vacio_a_null(implode(', ', lista_desde_comas($_POST['venta_autorizada'] ?? ''))),
        //----Acepta "1250", "1250.50" o "$1,250.50": se quitan $, comas y espacios
        'canon'               => vacio_a_null(str_replace(['$', ',', ' '], '', $_POST['canon'] ?? '')),
    ];
    if ($arr['nombre_arrendatario'] === '') $errores[] = 'El nombre del arrendatario es obligatorio.';
    //----Cabe en DECIMAL(10,2): hasta 8 enteros y 2 decimales, sin negativos
    if ($arr['canon'] !== null) {
        if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $arr['canon'])) {
            $errores[] = 'El canon debe ser un monto válido en dólares (ej.: 1250.00).';
        }
    }
    //----El parque debe existir: sin parque, nadie lo vería en la consulta pública
    if (!isset($parques[$arr['parque_id']])) $errores[] = 'Seleccione el parque del arrendatario.';

    if (!$errores) {
        guardar_registro($conexion, 'arrendatarios', $arr, $id);
        //----Redirigir después de guardar: si presionan F5 en el listado, no se guarda dos veces
        flash($id ? 'El arrendatario se actualizó correctamente.' : 'El arrendatario se creó correctamente.');
        redirigir('arrendatarios/index.php');
    }
    //----Con errores no se redirige: el formulario se vuelve a mostrar con lo escrito
}

//----Página: listado de fondo + panel lateral con el formulario
$titulo     = $id ? 'Editar arrendatario' : 'Nuevo arrendatario';
$seccion    = 'arrendatarios';
$tituloForm = $titulo;
require __DIR__ . '/../inc/header.php';
require __DIR__ . '/listado.php';
require __DIR__ . '/../inc/drawer_inicio.php';
?>
<!--Obligatorios: nombre y parque. Los demás vacíos se muestran como "Indefinido"-->
<div class="grupo">
    <label for="nombre_arrendatario">Nombre del arrendatario</label>
    <input id="nombre_arrendatario" name="nombre_arrendatario" type="text" maxlength="150" required class="entrada" value="<?= e($arr['nombre_arrendatario']) ?>">
</div>

<div class="grupo">
    <label for="parque_id">Parque</label>
    <!--data-buscador: admin.js le pone encima un campo para buscar el parque escribiendo.
         El <select> queda oculto, pero es lo que se envía.-->
    <select id="parque_id" name="parque_id" required class="entrada" data-buscador>
        <option value="">Seleccione el parque…</option>
        <?php foreach ($parques as $parqueId => $parqueNombre): ?>
            <option value="<?= $parqueId ?>" <?= (int) $arr['parque_id'] === (int) $parqueId ? 'selected' : '' ?>><?= e($parqueNombre) ?></option>
        <?php endforeach; ?>
    </select>
    <span class="ayuda">En la consulta pública lo verá quien tenga la clave de este parque y las gerencias o dirección que lo cubren.</span>
</div>

<div class="grupo">
    <label for="local_comercial">Local comercial <span class="opcional">(opcional)</span></label>
    <input id="local_comercial" name="local_comercial" type="text" maxlength="150" placeholder="Nombre del local" class="entrada" value="<?= e($arr['local_comercial']) ?>">
</div>

<div class="grupo">
    <label for="canon">Canon mensual ($) <span class="opcional">(opcional)</span></label>
    <!--inputmode="decimal": en el celular abre el teclado numérico-->
    <input id="canon" name="canon" type="text" inputmode="decimal" maxlength="15" placeholder="Ej.: 1250.00" class="entrada" value="<?= e($arr['canon']) ?>">
    <span class="ayuda">Monto del arrendamiento en dólares. Vacío se muestra como "Indefinido".</span>
</div>

<div class="grupo">
    <label for="ventaEntrada">Venta autorizada <span class="opcional">(opcional)</span></label>
    <!--Cada producto se ve como etiqueta. admin.js guarda la lista, separada por comas,
         en el input hidden indicado por data-campo; eso es lo que se envía.-->
    <div class="etiquetas" data-campo="venta_autorizada">
        <?php foreach (lista_desde_comas($arr['venta_autorizada']) as $producto): ?>
            <span class="etiqueta-item" data-valor="<?= e($producto) ?>"><?= e($producto) ?><button type="button" class="etiqueta-quitar" aria-label="Quitar <?= e($producto) ?>"><?= icono('cerrar', 13, 2.4) ?></button></span>
        <?php endforeach; ?>
        <input id="ventaEntrada" type="text" placeholder="Escriba y presione Enter…" autocomplete="off">
    </div>
    <input type="hidden" id="venta_autorizada" name="venta_autorizada" value="<?= e($arr['venta_autorizada']) ?>">
    <span class="ayuda">Agregue cada producto o servicio por separado.</span>
</div>

<?php
require __DIR__ . '/../inc/drawer_fin.php';
require __DIR__ . '/../inc/footer.php';
