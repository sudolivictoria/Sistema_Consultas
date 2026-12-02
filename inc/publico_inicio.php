<?php
/*
 * LAYOUT PÚBLICO - apertura (views/*.php)
 * Conexión a BD, funciones y encabezado.
 * publico_fin.php cierra lo que abre este archivo.
 */
require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/funciones.php';
require_once __DIR__ . '/iconos.php';

$titulo = ($titulo ?? 'Consultas') . ' - ISTU';
$raiz   = '../';
//----$hojasExtra: CSS adicional de la página (ej. 'formularios' en arrendatarios)
$hojas  = array_merge(['base', 'paginas', 'tablas', 'modales', 'preloader'], $hojasExtra ?? []);
require __DIR__ . '/head.php';
?>

<body class="fondo-cuadricula">
    <?php require __DIR__ . '/preloader.php'; ?>

    <div class="barra-acento"></div>

    <header class="encabezado">
        <div class="encabezado-contenido">
            <div class="marca">
                <div class="marca-logo">ISTU</div>
                <div class="marca-texto">
                    <strong>Instituto Salvadoreño de Turismo</strong>
                    <span>Portal de consultas internas</span>
                </div>
            </div>
            <a href="../index.php" class="btn btn-inicio">
                <?= icono('flecha-izq', 16) ?>
                Inicio
            </a>
        </div>
    </header>

    <main class="contenedor">
