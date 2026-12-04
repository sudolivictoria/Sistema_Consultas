<?php
/*
 * CONSULTA PÚBLICA DE ARRENDATARIOS
 * Requiere clave antes de mostrar datos:
 *   - clave de parque   -> ve solo los arrendatarios de ese parque
 *   - clave de gerencia -> ve varios parques (Global, Temáticos o Naturales)
 * Lógica de claves: inc/acceso_parque.php.
 */
$titulo     = 'Consulta de arrendatarios';
$hojasExtra = ['formularios'];   //----CSS del campo de la clave

//----La sesión debe iniciarse antes de enviar HTML (headers).
//----publico_inicio.php usa require_once: no vuelve a cargarlos.
require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../inc/funciones.php';
require_once __DIR__ . '/../inc/acceso_parque.php';
iniciar_sesion();

//----POST: login con clave o logout ("Salir")
$errorClave = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    if (($_POST['accion'] ?? '') === 'salir') {
        salir_parque();
    } else {
        //----null = clave correcta; string = mensaje de error
        $errorClave = entrar_parque($conexion, $_POST['clave'] ?? '');
    }
    //----Post/Redirect/Get: F5 no reenvía la clave
    if (!$errorClave) {
        header('Location: arrendatarios.php');
        exit;
    }
    //----Clave incorrecta: sin redirect; el modal se reabre con el error
}

//----null = sin acceso
$acceso = acceso_actual($conexion);

require __DIR__ . '/../inc/publico_inicio.php';

//----Solo consulta datos con acceso, y solo los parques que cubre
if ($acceso) {
    //----WHERE según el acceso: un parque, un tipo o todos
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

    //----Gerencias (varios parques): agrupación y filtro por parque
    $variosParques = $acceso['parque_id'] === null;
    if ($variosParques) {
        $stmt = $conexion->prepare("SELECT p.nombre, p.tipo FROM parques p WHERE $where ORDER BY p.nombre");
        $stmt->execute($valores);
        $filasParques  = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $parquesAcceso = array_column($filasParques, 'nombre');

        //----Opciones del filtro agrupadas por tipo; se descartan grupos vacíos.
        //----En la práctica solo Global tiene más de un grupo.
        $gruposParques = ['Temáticos' => [], 'Naturales' => [], 'Sin clasificar' => []];
        foreach ($filasParques as $fp) {
            $grupo = ['tematico' => 'Temáticos', 'natural' => 'Naturales'][$fp['tipo'] ?? ''] ?? 'Sin clasificar';
            $gruposParques[$grupo][] = $fp['nombre'];
        }
        $gruposParques = array_filter($gruposParques);
    }
}

//----Compartido con el modal de cláusulas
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
    <!--SIN ACCESO: formulario de clave, no se expone ningún dato-->
    <section class="panel acceso-parque">
        <span class="acceso-icono"><?= icono('candado', 26) ?></span>
        <h2>Ingrese a su parque</h2>
        <p>Cada parque tiene su propia clave. Con ella verá solo los arrendatarios de su parque. Las gerencias usan la clave de su gerencia.</p>
        <button type="button" id="btnVerParque" class="btn btn-primario">
            <?= icono('parque', 18) ?> Ver mi parque
        </button>
    </section>

    <!--MODAL DE CLAVE. data-abrir: js/arrendatarios.js lo abre solo si hubo error-->
    <dialog id="modalParque" class="modal modal-clave" aria-labelledby="titulo-parque" <?= $errorClave ? 'data-abrir' : '' ?>>
        <!--Sin action: POST a la misma URL-->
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
                        <!--Toggle mostrar/ocultar clave-->
                        <button type="button" class="ver-clave" id="verClave" aria-label="Mostrar clave"><?= icono('ojo') ?></button>
                    </div>
                </div>
            </div>

            <div class="modal-pie">
                <button type="button" class="btn btn-fantasma btn-cerrar-modal">Cancelar</button>
                <!--js/arrendatarios.js lo cambia a "Entrando…" al enviar-->
                <button type="submit" id="btnEntrar" class="btn btn-primario">Entrar <?= icono('flecha-der', 17, 2.2) ?></button>
            </div>
        </form>
    </dialog>

<?php else: ?>
<section class="panel">
    <div class="panel-busqueda">
        <!--Acceso actual + botón para salir-->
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
                        <!--<optgroup> solo si hay más de un grupo-->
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
                <!--Sin PDF: botón deshabilitado-->
                <button type="button" class="btn btn-contorno btn-normativa" disabled title="Aún no se ha publicado">
                    <?= icono('pdf', 17) ?> Normativa interna <span class="mini-insignia">PDF</span>
                </button>
            <?php endif; ?>
            <button type="button" id="btnClausulas" class="btn btn-primario btn-normativa">
                <?= icono('lista', 17) ?> Cláusulas contractuales
            </button>
        </div>
    </div>

    <!--TABLA: búsqueda, filtro y agrupación en js/arrendatarios.js-->
    <table id="tablaArrendatarios" class="tabla">
        <thead>
            <tr>
                <!--Anchos fijos (css/tablas.css): sin saltos de layout al paginar-->
                <th scope="col" class="col-arrendatario">Arrendatario</th>
                <?php if ($variosParques): ?>
                    <!--col-parque: js/arrendatarios.js la oculta (el parque se muestra como título de grupo),
                         pero la sigue usando para filtrar y agrupar-->
                    <th scope="col" class="col-parque">Parque</th>
                <?php endif; ?>
                <th scope="col" class="col-local">Local comercial</th>
                <!--Canon oculto mientras se cargan los datos-->
                <!--<th scope="col" class="col-canon">Canon</th>-->
                <th scope="col" class="no-ordenar">Venta autorizada</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($arrendatarios as $a): ?>
                <!--data-parque: título de grupo por parque (solo gerencias)-->
                <tr <?= $variosParques ? 'data-parque="' . e($a['parque']) . '"' : '' ?>>
                    <td data-label="Arrendatario" class="fuerte arriba"><?= e($a['nombre_arrendatario']) ?></td>
                    <?php if ($variosParques): ?>
                        <!--data-search: el filtro usa el texto plano, sin el HTML de la pastilla-->
                        <td data-label="Parque" class="arriba" data-search="<?= e($a['parque']) ?>"><span class="pastilla"><?= e($a['parque']) ?></span></td>
                    <?php endif; ?>
                    <!--Vacío/NULL -> "Indefinido"-->
                    <td data-label="Local" class="arriba">
                        <span class="con-icono"><?= icono('local', 16) ?><?= texto_o_indefinido($a['local_comercial']) ?></span>
                    </td>
                    <!--data-order: ordena por valor numérico, no por "$1,250.00" (sin canon = -1)-->
                    <!--<td data-label="Canon" class="arriba numeros" data-order="<?= $a['canon'] ?? -1 ?>"><?= canon_o_indefinido($a['canon']) ?></td>-->
                    <td data-label="Venta" class="arriba">
                        <!--Máx. 6 chips + botón "+N más"-->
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
