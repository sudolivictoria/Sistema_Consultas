<?php
/*
 * PARQUES - FORMULARIO (crear y editar)
 * La clave se guarda como hash (igual que las contraseñas): después de guardarla
 * no se puede volver a ver, solo reemplazar.
 */
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../../inc/acceso_parque.php';   //----acceso_por_clave(), indice_clave(), TIPOS_PARQUE

$id = (int) ($_GET['id'] ?? 0);
$errores = [];

$par = ['nombre' => '', 'tipo' => null];
$tieneClave = false;   //----al editar: si el parque ya tiene clave

if ($id) {
    $fila = buscar_registro($conexion, 'parques', 'nombre, tipo, clave', $id);
    if (!$fila) {
        flash('El parque no existe.', 'error');
        redirigir('parques/index.php');
    }
    $par = ['nombre' => $fila['nombre'], 'tipo' => $fila['tipo']];
    $tieneClave = $fila['clave'] !== null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();

    //----tipo: 'tematico', 'natural' o NULL (sin clasificar: solo lo ve el acceso Global)
    $par   = ['nombre' => trim($_POST['nombre'] ?? ''), 'tipo' => vacio_a_null($_POST['tipo'] ?? '')];
    $clave = trim($_POST['clave'] ?? '');

    if ($par['nombre'] === '') {
        $errores[] = 'El nombre del parque es obligatorio.';
    } else {
        //----El nombre es UNIQUE en la base; se revisa antes para dar un mensaje claro
        $stmt = $conexion->prepare("SELECT COUNT(*) FROM parques WHERE nombre = ? AND id <> ?");
        $stmt->execute([$par['nombre'], $id]);
        if ($stmt->get_result()->fetch_row()[0] > 0) $errores[] = 'Ya existe un parque con ese nombre.';
    }

    if ($par['tipo'] !== null && !isset(TIPOS_PARQUE[$par['tipo']])) $errores[] = 'Seleccione un tipo de parque válido.';

    //----Al crear la clave es obligatoria; al editar, vacía = se mantiene la actual
    if ($clave === '') {
        if (!$tieneClave) $errores[] = 'Escriba la clave del parque: sin ella nadie puede ver sus arrendatarios.';
    } elseif (mb_strlen($clave) < 6) {
        $errores[] = 'La clave debe tener al menos 6 caracteres.';
    } elseif (acceso_por_clave($conexion, $clave, 'parques', $id)) {
        //----Dos accesos con la misma clave: no se sabría a cuál entrar
        $errores[] = 'Esa clave ya la usa otro parque o una gerencia. Escriba una distinta.';
    }

    if (!$errores) {
        //----Solo si escribieron una clave nueva se guarda su hash y su índice de búsqueda
        if ($clave !== '') {
            $par['clave']        = password_hash($clave, PASSWORD_DEFAULT);
            $par['clave_indice'] = indice_clave($clave);
        }

        guardar_registro($conexion, 'parques', $par, $id);

        if (!$id) {
            flash('El parque se creó correctamente.');
        } elseif ($clave !== '' && $tieneClave) {
            flash('Se guardó la nueva clave. Quienes usaban la anterior deberán escribir la nueva.');
        } else {
            flash('El parque se actualizó correctamente.');
        }
        redirigir('parques/index.php');
    }
}

//----Página: listado de fondo + panel lateral con el formulario
$titulo     = $id ? 'Editar parque' : 'Nuevo parque';
$seccion    = 'parques';
$tituloForm = $titulo;
require __DIR__ . '/../inc/header.php';
require __DIR__ . '/listado.php';
require __DIR__ . '/../inc/drawer_inicio.php';
?>
<div class="grupo">
    <label for="nombre">Nombre del parque</label>
    <input id="nombre" name="nombre" type="text" maxlength="150" required class="entrada" placeholder="Ej.: Parque Natural Balboa" value="<?= e($par['nombre']) ?>">
</div>

<div class="grupo">
    <label for="tipo">Tipo de parque</label>
    <select id="tipo" name="tipo" class="entrada">
        <option value="">Sin clasificar</option>
        <?php foreach (TIPOS_PARQUE as $valorTipo => $textoTipo): ?>
            <option value="<?= $valorTipo ?>" <?= $par['tipo'] === $valorTipo ? 'selected' : '' ?>><?= $textoTipo ?></option>
        <?php endforeach; ?>
    </select>
    <span class="ayuda">Decide qué gerencia lo ve (Temáticos o Naturales). El acceso Global ve todos los parques.</span>
</div>

<div class="grupo">
    <label for="clave">
        <?= $tieneClave ? 'Nueva clave <span class="opcional">(opcional)</span>' : 'Clave del parque' ?>
    </label>
    <!--type="text" y no password: quien administra necesita ver lo que escribe para entregarla-->
    <input id="clave" name="clave" type="text" maxlength="100" class="entrada" autocomplete="off" spellcheck="false" <?= $tieneClave ? '' : 'required' ?>>
    <span class="ayuda">
        <?php if ($tieneClave): ?>
            Déjela vacía para mantener la clave actual. Si escribe una nueva, anótela: después no se puede volver a ver.
        <?php else: ?>
            Mínimo 6 caracteres. Anótela antes de guardar: por seguridad, después no se puede volver a ver.
        <?php endif; ?>
    </span>
</div>

<?php
require __DIR__ . '/../inc/drawer_fin.php';
require __DIR__ . '/../inc/footer.php';
