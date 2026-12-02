<?php
/*
 * CONVENIOS - LISTADO
 * Lo incluyen index.php y form.php.
 */

//----Si alguien abre este archivo directo (sin pasar por auth.php), se le manda al index
if (basename($_SERVER['SCRIPT_FILENAME']) === basename(__FILE__)) {
    header('Location: index.php');
    exit;
}
$resultado = $conexion->query("SELECT id, referencia, institucion, vigencia, suscripcion, vencimiento, plazo FROM convenios ORDER BY referencia");
?>

<div class="pagina-cabecera">
    <div class="pagina-titulos">
        <nav class="ruta" aria-label="Ruta">Administración / <span>Convenios</span></nav>
        <h1 class="titulo titulo-admin">Administrar <span>convenios</span></h1>
        <p class="subtitulo">Cree, edite o elimine los convenios que se muestran en la consulta pública.</p>
    </div>
    <a href="form.php" class="btn btn-oscuro"><?= icono('mas', 18, 2.4) ?> Nuevo convenio</a>
</div>

<section class="panel">
    <div class="panel-herramientas">
        <div class="campo-busqueda campo-busqueda-chico">
            <label for="buscarTabla" class="solo-lectores">Buscar por referencia o institución</label>
            <?= icono('buscar', 18, 2.2) ?>
            <input id="buscarTabla" type="search" placeholder="Buscar por referencia o institución…" autocomplete="off">
        </div>
        <span class="contador"><?= $resultado->num_rows ?> registros</span>
    </div>

    <table class="tabla tabla-admin">
        <thead>
            <tr>
                <th scope="col">Ref.</th>
                <th scope="col" class="col-institucion">Institución</th>
                <th scope="col">Estado</th>
                <th scope="col">Suscripción</th>
                <th scope="col">Vencimiento</th>
                <th scope="col">Plazo</th>
                <th scope="col" class="derecha">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php
            while ($f = $resultado->fetch_assoc()):
            ?>
                <tr>
                    <!--Todo lo que viene de la base se imprime con e() para escaparlo-->
                    <td data-label="Ref."><span class="ref"><?= e($f['referencia']) ?></span></td>
                    <td class="fuerte" data-label="Institución"><?= e($f['institucion']) ?></td>
                    <td data-label="Estado"><?= badge_vigencia($f['vigencia']) ?></td>
                    <!--data-order: la tabla ordena por la fecha real (AAAA-MM-DD), no por el texto mostrado-->
                    <td class="numeros" data-label="Suscripción" data-order="<?= e($f['suscripcion']) ?>"><?= fecha_o_indefinido($f['suscripcion']) ?></td>
                    <td class="numeros" data-label="Vencimiento" data-order="<?= e($f['vencimiento']) ?>"><?= fecha_o_indefinido($f['vencimiento']) ?></td>
                    <td data-label="Plazo" class="sin-cortar"><?= texto_o_indefinido($f['plazo']) ?></td>
                    <td class="acciones" data-label="Acciones">
                        <a href="form.php?id=<?= $f['id'] ?>" class="btn-icono btn-editar" aria-label="Editar <?= e($f['referencia']) ?>"><?= icono('editar', 16) ?></a>
                        <!--Eliminar va por POST (con token), así no se puede borrar con solo abrir un enlace-->
                        <form method="post" action="eliminar.php" class="form-eliminar" data-titulo="¿Eliminar este convenio?" data-nombre="<?= e($f['referencia']) ?>">
                            <?= csrf_campo() ?>
                            <input type="hidden" name="id" value="<?= $f['id'] ?>">
                            <button type="submit" class="btn-icono btn-borrar" aria-label="Eliminar <?= e($f['referencia']) ?>"><?= icono('eliminar', 16) ?></button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</section>
