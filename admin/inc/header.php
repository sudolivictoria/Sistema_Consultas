<?php
/*
 * ENCABEZADO DEL PANEL: <head>, menú lateral y apertura del contenido.
 * Antes de incluirlo, la página define $titulo y $seccion (qué opción del menú se marca).
 * footer.php cierra lo que se abre aquí.
 */
$seccion ??= '';

//----Opciones del menú: clave => [texto, ruta, ícono]
$menu = [
    'arrendatarios' => ['Arrendatarios', 'arrendatarios/index.php', 'tienda'],
    'convenios'     => ['Convenios', 'convenios/index.php', 'documento'],
    'exonerados'    => ['Exonerados Apulo', 'exonerados/index.php', 'persona-check'],
    'parques'       => ['Parques', 'parques/index.php', 'parque'],
];

//----Recuerda la última sección visitada (cookie de 1 año) para volver a ella al iniciar sesión.
//----Es cookie y no sesión porque la sesión se borra al salir. Debe ir antes de cualquier HTML.
if (isset($menu[$seccion])) {
    setcookie('ultima_seccion', $seccion, ['expires' => time() + 31536000, 'path' => ADMIN_URL, 'httponly' => true, 'samesite' => 'Lax']);
}

$nombreUsuario = $_SESSION['usuario_nombre'] ?? '';

$titulo = ($titulo ?? 'Panel') . ' - Panel ISTU';
$raiz   = SITE_URL . '/';
$hojas  = ['base', 'paginas', 'tablas', 'modales', 'formularios', 'admin', 'preloader'];
require __DIR__ . '/../../inc/head.php';
?>

<body class="fondo-cuadricula">
    <?php require __DIR__ . '/../../inc/preloader.php'; ?>

    <div class="admin">

        <!--===================== MENÚ LATERAL =====================-->
        <aside class="admin-lateral">
            <div class="admin-marca">
                <div class="marca-logo">ISTU</div>
                <div class="marca-texto">
                    <strong>Consultas ISTU</strong>
                    <span>Administración</span>
                </div>
            </div>

            <nav class="admin-nav" aria-label="Administración">
                <span class="admin-nav-titulo">Registros</span>
                <?php
                foreach ($menu as $clave => [$texto, $ruta, $icono]):
                    $activa = $seccion === $clave;
                ?>
                    <!--aria-current="page": indica a los lectores de pantalla la página actual-->
                    <a href="<?= ADMIN_URL . '/' . $ruta ?>" class="nav-item<?= $activa ? ' activo' : '' ?>" <?= $activa ? 'aria-current="page"' : '' ?>>
                        <?= icono($icono) ?><?= $texto ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <div class="admin-lateral-pie">
                <a href="<?= SITE_URL ?>/index.php" class="nav-item" target="_blank">
                    <?= icono('portal') ?>Ver portal público
                </a>
                <div class="usuario-tarjeta">
                    <div class="usuario-avatar"><?= e(inicial($nombreUsuario)) ?></div>
                    <div class="usuario-datos">
                        <strong><?= e($nombreUsuario) ?></strong>
                        <span>Administrador</span>
                    </div>
                    <a href="<?= ADMIN_URL ?>/logout.php" class="btn-salir" aria-label="Cerrar sesión" title="Cerrar sesión">
                        <?= icono('salir') ?>
                    </a>
                </div>
            </div>
        </aside>

        <!--===================== CONTENIDO =====================-->
        <div class="admin-cuerpo">
            <div class="barra-acento"></div>
            <main class="admin-main">