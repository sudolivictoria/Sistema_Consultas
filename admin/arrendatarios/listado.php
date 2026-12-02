<?php
/*
 * ARRENDATARIOS - LISTADO
 * Tabla de arrendatarios y bloque de normativa. Lo incluyen index.php, form.php y normativa.php.
 */

//----Si alguien abre este archivo directo (sin pasar por auth.php), se le manda al index
if (basename($_SERVER['SCRIPT_FILENAME']) === basename(__FILE__)) {
    header('Location: index.php');
    exit;
}

//----LEFT JOIN: un arrendatario sin parque igual aparece (con "Sin parque")
$resultado = $conexion->query(
    "SELECT a.id, a.nombre_arrendatario, p.nombre AS parque, a.local_comercial, a.venta_autorizada, a.canon
     FROM arrendatarios a
     LEFT JOIN parques p ON p.id = a.parque_id
     ORDER BY a.nombre_arrendatario"
);

$totalClausulas = $conexion->query("SELECT COUNT(*) FROM clausulas")->fetch_row()[0];
$hayPdf = file_exists(NORMATIVA_PDF_RUTA);   //----ruta definida en inc/funciones.php
?>

<div class="pagina-cabecera">
    <div class="pagina-titulos">
        <nav class="ruta" aria-label="Ruta">Administración / <span>Arrendatarios</span></nav>
        <h1 class="titulo titulo-admin">Administrar <span>arrendatarios</span></h1>
        <p class="subtitulo">Arrendatarios <?= date('Y') ?> y su venta autorizada por local comercial.</p>
    </div>
    <a href="form.php" class="btn btn-oscuro"><?= icono('mas', 18, 2.4) ?> Nuevo arrendatario</a>
</div>

<!--NORMATIVA: la misma para todos los parques en la consulta pública-->
<section class="normativa">
    <div class="normativa-encabezado">
        <h2>Normativa</h2>
        <span>Es la misma para todos los parques en la consulta pública.</span>
    </div>
    <div class="normativa-grid">
        <div class="normativa-item">
            <span class="normativa-icono"><?= icono('lista', 20) ?></span>
            <div class="normativa-texto">
                <strong>Cláusulas contractuales</strong>
                <span><?= $totalClausulas ?> cláusulas</span>
            </div>
            <a href="../clausulas/index.php" class="btn btn-chico btn-suave">Editar</a>
        </div>
        <div class="normativa-item">
            <span class="normativa-icono"><?= icono('pdf', 20) ?></span>
            <div class="normativa-texto">
                <strong>Normativa interna</strong>
                <?php if ($hayPdf): ?>
                    <span><a href="<?= NORMATIVA_PDF_URL ?>" target="_blank" rel="noopener">normativa-interna.pdf</a></span>
                <?php else: ?>
                    <span>Aún no se ha subido</span>
                <?php endif; ?>
            </div>
            <a href="normativa.php" class="btn btn-chico btn-suave"><?= $hayPdf ? 'Reemplazar PDF' : 'Subir PDF' ?></a>
        </div>
    </div>
</section>

<section class="panel">
    <div class="panel-herramientas">
        <div class="campo-busqueda campo-busqueda-chico">
            <label for="buscarTabla" class="solo-lectores">Buscar arrendatario, parque o local</label>
            <?= icono('buscar', 18, 2.2) ?>
            <input id="buscarTabla" type="search" placeholder="Buscar arrendatario, parque o local…" autocomplete="off">
        </div>
        <span class="contador"><?= $resultado->num_rows ?> registros</span>
    </div>

    <table class="tabla tabla-admin">
        <thead>
            <tr>
                <th scope="col">Arrendatario</th>
                <th scope="col">Parque</th>
                <th scope="col">Local comercial</th>
                <th scope="col">Canon</th>
                <th scope="col">Venta autorizada</th>
                <th scope="col" class="derecha">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($f = $resultado->fetch_assoc()): ?>
                <?php
                $nombre = $f['nombre_arrendatario'];   //----para "¿Eliminar a ...?" y las etiquetas de los botones
                ?>
                <tr>
                    <td class="fuerte" data-label="Arrendatario"><?= e($f['nombre_arrendatario']) ?></td>
                    <td data-label="Parque">
                        <?php if ($f['parque'] !== null): ?>
                            <span class="pastilla"><?= e($f['parque']) ?></span>
                        <?php else: ?>
                            <!--Sin parque nadie lo ve en la consulta pública: se avisa en rojo-->
                            <span class="estado estado-vencido">Sin parque</span>
                        <?php endif; ?>
                    </td>
                    <!--texto_o_indefinido(): vacío o NULL se muestra como "Indefinido"-->
                    <td data-label="Local"><?= texto_o_indefinido($f['local_comercial']) ?></td>
                    <!--data-order: ordena por el número; sin canon = -1-->
                    <td data-label="Canon" class="numeros" data-order="<?= $f['canon'] ?? -1 ?>"><?= canon_o_indefinido($f['canon']) ?></td>
                    <td data-label="Venta">
                        <!--Primeras 6 etiquetas y un botón "+N más"-->
                        <?= chips_venta($f['venta_autorizada']) ?>
                    </td>
                    <td class="acciones" data-label="Acciones">
                        <a href="form.php?id=<?= $f['id'] ?>" class="btn-icono btn-editar" aria-label="Editar a <?= e($nombre) ?>"><?= icono('editar', 16) ?></a>
                        <form method="post" action="eliminar.php" class="form-eliminar" data-titulo="¿Eliminar este arrendatario?" data-nombre="<?= e($nombre) ?>">
                            <?= csrf_campo() ?>
                            <input type="hidden" name="id" value="<?= $f['id'] ?>">
                            <button type="submit" class="btn-icono btn-borrar" aria-label="Eliminar a <?= e($nombre) ?>"><?= icono('eliminar', 16) ?></button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</section>
