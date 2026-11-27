<?php
/*
   ----------------------------------------------
 * PARQUES - CLAVE DE UN ACCESO DE GERENCIA
 * ----------------------------------------------
 * Las 3 gerencias (Global, Temáticos, Naturales) ya existen en la tabla gerencias:
 * aquí solo se asigna o cambia su clave. Igual que la clave de un parque, se guarda
 * como HASH y después no se puede volver a ver.
 */
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../../inc/acceso_parque.php';   //----acceso_por_clave(): para no repetir claves

$id = (int) ($_GET['id'] ?? 0);
$errores = [];

$gerencia = buscar_registro($conexion, 'gerencias', 'nombre, alcance, clave', $id);
if (!$gerencia) {
    flash('El acceso de gerencia no existe.', 'error');
    redirigir('parques/index.php');
}
$tieneClave = $gerencia['clave'] !== null;

//------PROCESAR EL FORMULARIO
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();

    $clave = trim($_POST['clave'] ?? '');

    if ($clave === '') {
        $errores[] = 'Escriba la clave de la gerencia.';
    } elseif (mb_strlen($clave) < 6) {
        $errores[] = 'La clave debe tener al menos 6 caracteres.';
    } elseif (acceso_por_clave($conexion, $clave, 'gerencias', $id)) {
        //----si dos accesos tuvieran la misma clave, no se sabría a cuál entrar
        $errores[] = 'Esa clave ya la usa un parque u otra gerencia. Escriba una distinta.';
    }

    if (!$errores) {
        //----clave_indice: para encontrar la clave rápido al entrar (ver indice_clave() en inc/acceso_parque.php)
        guardar_registro($conexion, 'gerencias', [
            'clave'        => password_hash($clave, PASSWORD_DEFAULT),
            'clave_indice' => indice_clave($clave),
        ], $id);
        flash($tieneClave
            ? 'Se guardó la nueva clave de ' . $gerencia['nombre'] . '. Quienes usaban la anterior deberán escribir la nueva.'
            : 'Se asignó la clave de ' . $gerencia['nombre'] . '.');
        redirigir('parques/index.php');
    }
}

//--------LISTADO DE FONDO + FORMULARIO LATERAL
$titulo     = 'Clave de gerencia';
$seccion    = 'parques';
$tituloForm = $gerencia['nombre'];
$textoBoton = 'Guardar clave';
require __DIR__ . '/../inc/header.php';
require __DIR__ . '/listado.php';
require __DIR__ . '/../inc/drawer_inicio.php';
?>
<p class="ayuda ayuda-grande">
    <?php if ($gerencia['alcance'] === 'global'): ?>
        Con esta clave se ven los arrendatarios de <strong>todos los parques</strong>.
    <?php else: ?>
        Con esta clave se ven los arrendatarios de todos los parques de tipo <strong><?= TIPOS_PARQUE[$gerencia['alcance']] ?></strong>.
        El tipo de cada parque se cambia al editar el parque.
    <?php endif; ?>
</p>

<div class="grupo">
    <label for="clave"><?= $tieneClave ? 'Nueva clave' : 'Clave de la gerencia' ?></label>
    <!--type="text" (no password): quien administra necesita ver lo que escribe para luego entregarla.
        Nunca se rellena con la clave actual: solo existe su hash.-->
    <input id="clave" name="clave" type="text" maxlength="100" required class="entrada" autocomplete="off" spellcheck="false">
    <span class="ayuda">Mínimo 6 caracteres. Anótela antes de guardar: por seguridad, después no se puede volver a ver.</span>
</div>

<?php
require __DIR__ . '/../inc/drawer_fin.php';
require __DIR__ . '/../inc/footer.php';
