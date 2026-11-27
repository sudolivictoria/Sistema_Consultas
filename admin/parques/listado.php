<?php
/*
 *-------------------------------------------
 * PARQUES - LISTADO
 * Lo usan index.php y form.php.
 * ------------------------------------------
 */

//---si alguien abre listado.php directamente (sin pasar por index.php y auth.php), lo mandamos al index
if (basename($_SERVER['SCRIPT_FILENAME']) === basename(__FILE__)) {
    header('Location: index.php');
    exit;
}
require_once __DIR__ . '/../../inc/acceso_parque.php';   //----TIPOS_PARQUE

//---cada parque con su tipo, cuántos arrendatarios tiene y si ya tiene clave.
//---La clave NO se trae: es un hash y no se puede volver a leer, solo se pregunta si existe.
$resultado = $conexion->query(
    "SELECT p.id, p.nombre, p.tipo, p.clave IS NOT NULL AS tiene_clave, COUNT(a.id) AS total
     FROM parques p
     LEFT JOIN arrendatarios a ON a.parque_id = p.id
     GROUP BY p.id, p.nombre, p.tipo, p.clave
     ORDER BY p.nombre"
);

//---los 3 accesos de gerencia, con cuántos parques ve cada uno (global = todos; los demás = los de su tipo)
$gerencias = $conexion->query(
    "SELECT g.id, g.nombre, g.alcance, g.clave IS NOT NULL AS tiene_clave,
            (SELECT COUNT(*) FROM parques p WHERE g.alcance = 'global' OR p.tipo = g.alcance) AS total_parques
     FROM gerencias g
     ORDER BY g.id"
)->fetch_all(MYSQLI_ASSOC);

//---parques sin tipo: ninguna gerencia de Temáticos/Naturales los ve (solo el acceso Global)
$sinTipo = $conexion->query("SELECT COUNT(*) FROM parques WHERE tipo IS NULL")->fetch_row()[0];
?>

<div class="pagina-cabecera">
    <div class="pagina-titulos">
        <nav class="ruta" aria-label="Ruta">Administración / <span>Parques</span></nav>
        <h1 class="titulo titulo-admin">Administrar <span>parques</span></h1>
        <p class="subtitulo">Cada parque entra a la consulta pública de arrendatarios con su propia clave y solo ve sus arrendatarios. Las gerencias ven varios parques según su tipo.</p>
    </div>
    <a href="form.php" class="btn btn-oscuro"><?= icono('mas', 18, 2.4) ?> Nuevo parque</a>
</div>

<!--ACCESOS DE GERENCIA: una clave por rol que ve varios parques en la consulta pública-->
<section class="normativa">
    <div class="normativa-encabezado">
        <h2>Accesos Globales</h2>
        <span>Cada gerencia entra a la consulta pública con su clave y ve los arrendatarios de todos sus parques.</span>
    </div>
    <?php if ($sinTipo > 0): ?>
        <p class="ayuda"><?= icono('alerta', 15) ?> <?= $sinTipo ?> <?= $sinTipo == 1 ? 'parque no tiene' : 'parques no tienen' ?> tipo: solo el acceso global los ve. Edítelos para marcarlos como Temático o Natural.</p>
    <?php endif; ?>
    <div class="normativa-grid">
        <?php foreach ($gerencias as $g): ?>
            <div class="normativa-item">
                <span class="normativa-icono"><?= icono($g['alcance'] === 'global' ? 'portal' : 'parque', 20) ?></span>
                <div class="normativa-texto">
                    <strong><?= e($g['nombre']) ?></strong>
                    <span>
                        <?= ['global' => 'Todos los parques', 'tematico' => "{$g['total_parques']} parques temáticos", 'natural' => "{$g['total_parques']} parques naturales"][$g['alcance']] ?>
                        ·
                        <?= $g['tiene_clave'] ? 'Clave asignada' : '<span class="estado estado-vencido">Sin clave</span>' ?>
                    </span>
                </div>
                <a href="gerencia.php?id=<?= $g['id'] ?>" class="btn btn-chico btn-suave"><?= $g['tiene_clave'] ? 'Cambiar clave' : 'Asignar clave' ?></a>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="panel">
    <div class="panel-herramientas">
        <div class="campo-busqueda campo-busqueda-chico">
            <label for="buscarTabla" class="solo-lectores">Buscar parque</label>
            <?= icono('buscar', 18, 2.2) ?>
            <input id="buscarTabla" type="search" placeholder="Buscar parque…" autocomplete="off">
        </div>
        <span class="contador"><?= $resultado->num_rows ?> parques</span>
    </div>

    <table class="tabla tabla-admin">
        <thead>
            <tr>
                <th scope="col">Parque</th>
                <th scope="col">Tipo</th>
                <th scope="col">Arrendatarios</th>
                <th scope="col">Clave</th>
                <th scope="col" class="derecha">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($f = $resultado->fetch_assoc()): ?>
                <?php $nombre = $f['nombre']; ?>
                <tr>
                    <td class="fuerte" data-label="Parque"><?= e($nombre) ?></td>
                    <td data-label="Tipo">
                        <?php if ($f['tipo'] !== null): ?>
                            <span class="pastilla"><?= TIPOS_PARQUE[$f['tipo']] ?></span>
                        <?php else: ?>
                            <?= texto_o_indefinido(null) ?>
                        <?php endif; ?>
                    </td>
                    <td class="numeros" data-label="Arrendatarios"><?= $f['total'] ?></td>
                    <td data-label="Clave">
                        <!--sin clave, nadie puede ver los arrendatarios de ese parque en la consulta pública-->
                        <?php if ($f['tiene_clave']): ?>
                            <span class="estado estado-vigente">Asignada</span>
                        <?php else: ?>
                            <span class="estado estado-vencido">Sin clave</span>
                        <?php endif; ?>
                    </td>
                    <td class="acciones" data-label="Acciones">
                        <a href="form.php?id=<?= $f['id'] ?>" class="btn-icono btn-editar" aria-label="Editar <?= e($nombre) ?>"><?= icono('editar', 16) ?></a>
                        <form method="post" action="eliminar.php" class="form-eliminar" data-titulo="¿Eliminar este parque?" data-nombre="<?= e($nombre) ?>">
                            <?= csrf_campo() ?>
                            <input type="hidden" name="id" value="<?= $f['id'] ?>">
                            <button type="submit" class="btn-icono btn-borrar" aria-label="Eliminar <?= e($nombre) ?>"><?= icono('eliminar', 16) ?></button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</section>
