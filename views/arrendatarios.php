<?php
/*
 * CONSULTA PÚBLICA DE ARRENDATARIOS
 * Primero se pide una clave:
 *   - clave de parque   -> ve solo los arrendatarios de ese parque
 *   - clave de gerencia -> ve varios parques (Global, Temáticos o Naturales)
 * La lógica de las claves está en inc/acceso_parque.php.
 */
$titulo     = 'Consulta de arrendatarios';
$hojasExtra = ['formularios'];   //----estilos del campo de la clave

//----Esta página usa sesión, y la sesión debe iniciarse antes de cualquier HTML.
//----publico_inicio.php usa require_once, así que no vuelve a cargar estos archivos.
require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../inc/funciones.php';
require_once __DIR__ . '/../inc/acceso_parque.php';
iniciar_sesion();

//----POST: entrar con una clave, o salir (botón "Salir")
$errorClave = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    if (($_POST['accion'] ?? '') === 'salir') {
        salir_parque();
    } else {
        //----null si la clave es correcta; si no, el mensaje de error
        $errorClave = entrar_parque($conexion, $_POST['clave'] ?? '');
    }
    //----Todo bien: redirigir (así F5 no vuelve a enviar la clave)
    if (!$errorClave) {
        header('Location: arrendatarios.php');
        exit;
    }
    //----Clave incorrecta: no se redirige, y la ventana se vuelve a abrir con el error
}

//----null si todavía no ha entrado
$acceso = acceso_actual($conexion);

require __DIR__ . '/../inc/publico_inicio.php';

//----Los datos solo se consultan si ya entró, y solo los de sus parques
if ($acceso) {
    //----WHERE según el acceso: un parque, un tipo de parque o todos
    [$where, $valores] = filtro_acceso($acceso);

    $stmt = $conexion->prepare(
        "SELECT a.nombre_arrendatario, a.local_comercial, a.venta_autorizada, a.canon, p.nombre AS parque
         FROM arrendatarios a
         JOIN parques p ON p.id = a.parque_id
         WHERE $where
         ORDER BY p.nombre, a.nombre_arrendatario"
    );
    $stmt->execute($valores);
    $arrendatarios = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    //----Gerencias (varios parques): se agrupa por parque y se muestra el filtro por parque
    $variosParques = $acceso['parque_id'] === null;
    if ($variosParques) {
        $stmt = $conexion->prepare("SELECT p.nombre, p.tipo FROM parques p WHERE $where ORDER BY p.nombre");
        $stmt->execute($valores);
        $filasParques  = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $parquesAcceso = array_column($filasParques, 'nombre');

        //----Opciones del filtro agrupadas por tipo, en este orden; los grupos vacíos se quitan.
        //----En la práctica solo el acceso Global tiene más de un grupo.
        $gruposParques = ['Temáticos' => [], 'Naturales' => [], 'Sin clasificar' => []];
        foreach ($filasParques as $fp) {
            $grupo = ['tematico' => 'Temáticos', 'natural' => 'Naturales'][$fp['tipo'] ?? ''] ?? 'Sin clasificar';
            $gruposParques[$grupo][] = $fp['nombre'];
        }
        $gruposParques = array_filter($gruposParques);
    }
}

//----Se usa aquí y en la ventana de cláusulas
$hayPdf = file_exists(NORMATIVA_PDF_RUTA);
?>

<div class="pagina-titulos">
    <nav class="ruta" aria-label="Ruta">Consultas / <span>Arrendatarios</span></nav>
    <div class="titulo-linea">
        <h1 class="titulo">Consulta de <span>arrendatarios</span></h1>
        <span class="insignia"><?= date('Y') ?></span>
    </div>
    <p class="subtitulo">Verifique qué servicios tiene autorizados cada local comercial durante la supervisión de contratos.</p>
</div>

<?php if (!$acceso): ?>
    <!--SIN ACCESO: se pide la clave antes de mostrar cualquier dato-->
    <section class="panel acceso-parque">
        <span class="acceso-icono"><?= icono('candado', 26) ?></span>
        <h2>Ingrese a su parque</h2>
        <p>Cada parque tiene su propia clave. Con ella verá solo los arrendatarios de su parque. Las gerencias usan la clave de su gerencia.</p>
        <button type="button" id="btnVerParque" class="btn btn-primario">
            <?= icono('parque', 18) ?> Ver mi parque
        </button>
    </section>

    <!--VENTANA DE LA CLAVE. data-abrir: si la clave fue incorrecta, js/arrendatarios.js la abre sola con el error-->
    <dialog id="modalParque" class="modal modal-clave" aria-labelledby="titulo-parque" <?= $errorClave ? 'data-abrir' : '' ?>>
        <!--Sin action: la clave se envía a esta misma página por POST-->
        <form method="post">
            <?= csrf_campo() ?>
            <div class="modal-cabecera">
                <div class="icono-caja"><?= icono('candado', 22) ?></div>
                <div class="modal-titulos">
                    <h2 id="titulo-parque">Ver mi parque</h2>
                    <span>Escriba la clave que le proporcionaron para su parque o gerencia.</span>
                </div>
                <button type="button" class="btn-cuadrado btn-cerrar-modal" aria-label="Cerrar"><?= icono('cerrar', 18, 2.2) ?></button>
            </div>

            <div class="modal-cuerpo">
                <?php if ($errorClave): ?>
                    <div class="errores" role="alert"><?= e($errorClave) ?></div>
                <?php endif; ?>
                <div class="grupo">
                    <label for="clave">Clave de acceso</label>
                    <div class="campo-icono">
                        <?= icono('candado') ?>
                        <input id="clave" name="clave" type="password" required autofocus autocomplete="current-password" placeholder="••••••••">
                        <!--Botón del ojo: muestra u oculta la clave-->
                        <button type="button" class="ver-clave" id="verClave" aria-label="Mostrar clave"><?= icono('ojo') ?></button>
                    </div>
                </div>
            </div>

            <div class="modal-pie">
                <button type="button" class="btn btn-fantasma btn-cerrar-modal">Cancelar</button>
                <!--js/arrendatarios.js lo cambia a "Entrando…" mientras se revisa la clave-->
                <button type="submit" id="btnEntrar" class="btn btn-primario">Entrar <?= icono('flecha-der', 17, 2.2) ?></button>
            </div>
        </form>
    </dialog>

<?php else: ?>
<section class="panel">
    <div class="panel-busqueda">
        <!--Parque o gerencia actual + botón para salir y usar otra clave-->
        <div class="parque-actual">
            <span class="parque-nombre">
                <span class="parque-icono"><?= icono('parque', 18) ?></span>
                <span>
                    <?php if ($variosParques): ?>
                        <small>Su acceso · <?= count($parquesAcceso) ?> <?= count($parquesAcceso) === 1 ? 'parque' : 'parques' ?></small>
                    <?php else: ?>
                        <small>Su parque</small>
                    <?php endif; ?>
                    <strong><?= e($acceso['nombre']) ?></strong>
                </span>
            </span>
            <form method="post">
                <?= csrf_campo() ?>
                <input type="hidden" name="accion" value="salir">
                <button type="submit" class="btn btn-chico btn-fantasma"><?= icono('salir', 16) ?> Salir</button>
            </form>
        </div>

        <label for="buscadorCustom">Buscar arrendatario, local o servicio</label>
        <div class="busqueda-fila">
            <div class="campo-busqueda">
                <?= icono('buscar', 20, 2.2) ?>
                <input id="buscadorCustom" type="search" placeholder="Ej.: nombre del local o un producto…" autocomplete="off">
            </div>
            <?php if ($variosParques): ?>
                <!--Filtro por parque (solo gerencias): js/arrendatarios.js filtra la columna "Parque"-->
                <label for="filtroParque" class="solo-lectores">Filtrar por parque</label>
                <select id="filtroParque" class="entrada filtro-parque">
                    <option value="">Todos los parques</option>
                    <?php foreach ($gruposParques as $nombreGrupo => $nombresParques): ?>
                        <!--<optgroup> (título del grupo) solo si hay más de un grupo-->
                        <?php if (count($gruposParques) > 1): ?><optgroup label="<?= e($nombreGrupo) ?>"><?php endif; ?>
                        <?php foreach ($nombresParques as $nombreParque): ?>
                            <option value="<?= e($nombreParque) ?>"><?= e($nombreParque) ?></option>
                        <?php endforeach; ?>
                        <?php if (count($gruposParques) > 1): ?></optgroup><?php endif; ?>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
        </div>

        <!--NORMATIVA-->
        <div class="normativa-fila">
            <span>Normativa:</span>
            <?php if ($hayPdf): ?>
                <a href="../<?= version('uploads/normativa-interna.pdf') ?>" target="_blank" rel="noopener" class="btn btn-contorno btn-normativa">
                    <?= icono('pdf', 17) ?> Normativa interna <span class="mini-insignia">PDF</span> <?= icono('externo', 14, 2.2) ?>
                </a>
            <?php else: ?>
                <!--Sin PDF el botón aparece desactivado-->
                <button type="button" class="btn btn-contorno btn-normativa" disabled title="Aún no se ha publicado">
                    <?= icono('pdf', 17) ?> Normativa interna <span class="mini-insignia">PDF</span>
                </button>
            <?php endif; ?>
            <button type="button" id="btnClausulas" class="btn btn-primario btn-normativa">
                <?= icono('lista', 17) ?> Cláusulas contractuales
            </button>
        </div>
    </div>

    <!--TABLA: buscador, filtro y agrupación por parque en js/arrendatarios.js-->
    <table id="tablaArrendatarios" class="tabla">
        <thead>
            <tr>
                <!--Anchos fijos (css/tablas.css): las columnas no cambian de tamaño al pasar de página-->
                <th scope="col" class="col-arrendatario">Arrendatario</th>
                <?php if ($variosParques): ?>
                    <!--col-parque: js/arrendatarios.js la oculta (el parque se muestra como título de grupo),
                         pero la sigue usando para filtrar y agrupar-->
                    <th scope="col" class="col-parque">Parque</th>
                <?php endif; ?>
                <th scope="col" class="col-local">Local comercial</th>
                <th scope="col" class="col-canon">Canon</th>
                <!--no-ordenar: esta columna no se puede ordenar-->
                <th scope="col" class="no-ordenar">Venta autorizada</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($arrendatarios as $a): ?>
                <!--data-parque: para poner el título de cada parque (solo gerencias)-->
                <tr <?= $variosParques ? 'data-parque="' . e($a['parque']) . '"' : '' ?>>
                    <td data-label="Arrendatario" class="fuerte arriba"><?= e($a['nombre_arrendatario']) ?></td>
                    <?php if ($variosParques): ?>
                        <!--data-search: el filtro compara contra el nombre limpio, sin el HTML de la pastilla-->
                        <td data-label="Parque" class="arriba" data-search="<?= e($a['parque']) ?>"><span class="pastilla"><?= e($a['parque']) ?></span></td>
                    <?php endif; ?>
                    <!--texto_o_indefinido(): vacío o NULL se muestra como "Indefinido"-->
                    <td data-label="Local" class="arriba">
                        <span class="con-icono"><?= icono('local', 16) ?><?= texto_o_indefinido($a['local_comercial']) ?></span>
                    </td>
                    <!--data-order: ordena por el número, no por el texto "$1,250.00" (sin canon = -1)-->
                    <td data-label="Canon" class="arriba numeros" data-order="<?= $a['canon'] ?? -1 ?>"><?= canon_o_indefinido($a['canon']) ?></td>
                    <td data-label="Venta" class="arriba">
                        <!--Primeras 6 etiquetas y un botón "+N más"-->
                        <?= chips_venta($a['venta_autorizada']) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>

<?php require __DIR__ . '/../inc/modal_clausulas.php'; ?>
<?php endif; ?>

<?php
$script = 'arrendatarios.js';
require __DIR__ . '/../inc/publico_fin.php';
