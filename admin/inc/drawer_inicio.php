<?php
/*
 * PANEL LATERAL (drawer) - parte de arriba.
 * Abre el panel que se desliza desde la derecha, el <form>, el token CSRF y los errores.
 * Antes de incluirlo, la página puede definir:
 *   $tituloForm   -> título del panel
 *   $subeArchivos -> true si el formulario sube archivos (agrega enctype)
 * Cerrar el panel = ir a index.php (el listado sin panel).
 */

$tituloForm   ??= 'Formulario';
$subeArchivos ??= false;
?>
<div class="drawer-fondo">
    <!--Clic en la zona oscura también cierra-->
    <a href="index.php" class="drawer-cerrar-fondo" aria-label="Cerrar formulario" tabindex="-1"></a>

    <div class="drawer" role="dialog" aria-modal="true" aria-labelledby="titulo-form">
        <div class="drawer-acento"></div>

        <div class="drawer-cabecera">
            <div>
                <h2 id="titulo-form"><?= e($tituloForm) ?></h2>
                <span>Los campos marcados como opcionales pueden quedar vacíos.</span>
            </div>
            <!--id="cerrarDrawer": admin.js también lo usa para cerrar con la tecla Escape-->
            <a href="index.php" id="cerrarDrawer" class="btn-cuadrado" aria-label="Cerrar"><?= icono('cerrar', 18, 2.2) ?></a>
        </div>
        <!--Sin action: se envía a la misma URL (form.php o form.php?id=5)-->
        <form method="post" class="drawer-form" <?= $subeArchivos ? 'enctype="multipart/form-data"' : '' ?>>
            <?= csrf_campo() ?>
            <div class="drawer-campos">
                <?php require __DIR__ . '/errores.php'; ?>
