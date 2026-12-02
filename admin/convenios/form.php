<?php
/*
 * CONVENIOS - FORMULARIO (crear y editar)
 *   form.php       -> nuevo convenio  (al guardar: INSERT)
 *   form.php?id=5  -> editar el 5     (al guardar: UPDATE)
 * Pasos: 1) preparar los datos  2) si llegó POST, validar y guardar  3) mostrar el formulario.
 */
require_once __DIR__ . '/../inc/auth.php';

//----(int): el id siempre es un número, aunque escriban otra cosa en la URL
$id = (int) ($_GET['id'] ?? 0);
$errores = [];

/*
 * Sugiere la referencia de un convenio nuevo (ISTU01, ISTU02...).
 * Usa el número MÁS ALTO, no el último registrado, para no repetir.
 */
function siguiente_referencia($conexion)
{
    $mayor = $conexion->query(
        "SELECT MAX(CAST(SUBSTRING(referencia, 5) AS UNSIGNED)) FROM convenios WHERE referencia REGEXP '^ISTU[0-9]+$'"
    )->fetch_row()[0];

    //----Sin convenios: $mayor es null -> 0 + 1 -> ISTU01
    return sprintf('ISTU%02d', (int) $mayor + 1);
}

//----Valores iniciales: todos los campos definidos (evita avisos de "índice no definido" en el HTML)
$conv = [
    'referencia' => $id ? '' : siguiente_referencia($conexion), 'institucion' => '', 'vigencia' => 'SI', 'descripcion' => '',
    'suscripcion' => '', 'plazo' => '', 'vencimiento' => '', 'comentario' => '',
    'exoneracion_desc' => '', 'promocion_desc' => '',
];

//----Al editar: se cargan los datos actuales
if ($id) {
    $fila = buscar_registro($conexion, 'convenios', '*', $id);

    //----No existe (ej. lo borraron en otra pestaña): vuelve al listado
    if (!$fila) {
        flash('El convenio no existe.', 'error');
        redirigir('convenios/index.php');
    }
    $conv = $fila;

    //----Datos antiguos: si dice NO pero quedó texto guardado, no se muestra.
    //----Si se mostrara, al guardar se volvería SI sin querer.
    if (si_no($conv['exoneracion']) === 'NO') $conv['exoneracion_desc'] = '';
    if (si_no($conv['promocion']) === 'NO')   $conv['promocion_desc'] = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();

    //----Campos opcionales vacíos se guardan como NULL
    $conv = [
        'referencia'       => trim($_POST['referencia'] ?? ''),
        'institucion'      => trim($_POST['institucion'] ?? ''),
        'vigencia'         => si_no($_POST['vigencia'] ?? ''),
        'descripcion'      => vacio_a_null($_POST['descripcion'] ?? ''),
        'suscripcion'      => vacio_a_null($_POST['suscripcion'] ?? ''),
        'plazo'            => vacio_a_null($_POST['plazo'] ?? ''),
        'vencimiento'      => vacio_a_null($_POST['vencimiento'] ?? ''),
        'comentario'       => vacio_a_null($_POST['comentario'] ?? ''),
        'exoneracion_desc' => vacio_a_null($_POST['exoneracion_desc'] ?? ''),
        'promocion_desc'   => vacio_a_null($_POST['promocion_desc'] ?? ''),
    ];

    //----Casilla "Vencimiento indefinido" marcada = sin fecha.
    //----(Una casilla sin marcar no se envía; por eso se usa isset.)
    if (isset($_POST['indefinido'])) {
        $conv['vencimiento'] = null;
    }

    //----Exoneración y promoción: el SI / NO se calcula solo.
    //----Con texto -> 'SI'. Vacío -> 'NO' (y el texto queda NULL).
    $conv['exoneracion'] = $conv['exoneracion_desc'] !== null ? 'SI' : 'NO';
    $conv['promocion']   = $conv['promocion_desc'] !== null ? 'SI' : 'NO';

    //----El navegador ya valida required/maxlength, pero se puede saltar: PHP valida otra vez
    if ($conv['referencia'] === '') $errores[] = 'La referencia es obligatoria.';
    if (mb_strlen($conv['referencia']) > 20) $errores[] = 'La referencia admite máximo 20 caracteres.';
    if ($conv['institucion'] === '') $errores[] = 'La institución es obligatoria.';
    if (!fecha_valida($conv['suscripcion'])) $errores[] = 'La fecha de suscripción no es válida.';
    if (!fecha_valida($conv['vencimiento'])) $errores[] = 'La fecha de vencimiento no es válida.';

    //----Las claves de $conv son los nombres de las columnas: guardar_registro() arma el SQL con ellas
    if (!$errores) {
        try {
            guardar_registro($conexion, 'convenios', $conv, $id);

            //----Redirigir después de guardar: si presionan F5 en el listado, no se guarda dos veces
            flash($id ? 'El convenio se actualizó correctamente.' : 'El convenio se creó correctamente.');
            redirigir('convenios/index.php');
        } catch (mysqli_sql_exception $ex) {
            //----1062 = valor repetido en una columna UNIQUE (la referencia). Otros errores siguen su curso.
            if ($ex->getCode() !== 1062) throw $ex;
            $errores[] = 'Ya existe un convenio con la referencia ' . $conv['referencia'] . '.';
        }
    }
}

//----Página: listado de fondo + panel lateral con el formulario
$titulo     = $id ? 'Editar convenio' : 'Nuevo convenio';
$seccion    = 'convenios';
$tituloForm = $titulo;

//----Sin fecha de vencimiento = la casilla "indefinido" aparece marcada
$sinVencimiento = empty($conv['vencimiento']) || $conv['vencimiento'] === '0000-00-00';

require __DIR__ . '/../inc/header.php';
require __DIR__ . '/listado.php';
require __DIR__ . '/../inc/drawer_inicio.php';
?>

<!--El name="..." de cada campo es la clave con la que llega en $_POST-->
<div class="dos-columnas">
    <div class="grupo">
        <label for="referencia">Referencia</label>
        <input id="referencia" name="referencia" type="text" maxlength="20" required placeholder="ISTU00" class="entrada" value="<?= e($conv['referencia']) ?>">
    </div>
    <div class="grupo">
        <label for="vigencia">Estado</label>
        <!--Se guarda SI / NO; en pantalla dice "Vigente" / "No vigente"-->
        <?= select_si_no('vigencia', $conv['vigencia'], 'Vigente', 'No vigente') ?>
    </div>
</div>

<div class="grupo">
    <label for="institucion">Institución</label>
    <textarea id="institucion" name="institucion" rows="2" maxlength="255" required placeholder="Nombre completo de la institución" class="entrada"><?= e($conv['institucion']) ?></textarea>
</div>

<div class="dos-columnas">
    <div class="grupo">
        <label for="suscripcion">Suscripción</label>
        <!--type="date" envía la fecha como AAAA-MM-DD. '0000-00-00' (dato antiguo) se muestra vacío-->
        <input id="suscripcion" name="suscripcion" type="date" class="entrada" value="<?= e($conv['suscripcion'] === '0000-00-00' ? '' : $conv['suscripcion']) ?>">
    </div>
    <div class="grupo">
        <label for="vencimiento">Vencimiento</label>
        <input id="vencimiento" name="vencimiento" type="date" class="entrada" value="<?= e($sinVencimiento ? '' : $conv['vencimiento']) ?>">
    </div>
</div>

<!--Al marcarla, admin.js desactiva y vacía la fecha de vencimiento-->
<label class="casilla">
    <input type="checkbox" id="indefinido" name="indefinido" value="1" <?= $sinVencimiento ? 'checked' : '' ?>>
    Vencimiento indefinido
</label>

<div class="grupo">
    <label for="plazo">Plazo</label>
    <input id="plazo" name="plazo" type="text" maxlength="100" placeholder="Ej.: 1 año, 2 días, indefinido" class="entrada" value="<?= e($conv['plazo']) ?>">
</div>

<div class="grupo">
    <label for="descripcion">Descripción del convenio</label>
    <textarea id="descripcion" name="descripcion" rows="4" class="entrada"><?= e($conv['descripcion']) ?></textarea>
</div>

<div class="grupo">
    <label for="exoneracion_desc">Exoneración <span class="opcional">(opcional)</span></label>
    <textarea id="exoneracion_desc" name="exoneracion_desc" rows="3" class="entrada"><?= e($conv['exoneracion_desc']) ?></textarea>
    <span class="ayuda">Si queda vacío, no se mostrará en el detalle.</span>
</div>

<div class="grupo">
    <label for="promocion_desc">Promoción <span class="opcional">(opcional)</span></label>
    <textarea id="promocion_desc" name="promocion_desc" rows="3" class="entrada"><?= e($conv['promocion_desc']) ?></textarea>
    <span class="ayuda">Si queda vacío, no se mostrará en el detalle.</span>
</div>

<div class="grupo">
    <label for="comentario">Comentarios y aclaraciones <span class="opcional">(opcional)</span></label>
    <textarea id="comentario" name="comentario" rows="2" class="entrada"><?= e($conv['comentario']) ?></textarea>
</div>

<?php
require __DIR__ . '/../inc/drawer_fin.php';
require __DIR__ . '/../inc/footer.php';
