<?php
/*
 * ARRENDATARIOS - ELIMINAR
 * Todo lo hace eliminar_y_volver() (admin/inc/bootstrap.php).
 */
require_once __DIR__ . '/../inc/auth.php';

eliminar_y_volver($conexion, 'arrendatarios', 'arrendatarios/index.php', 'El arrendatario se eliminó correctamente.', 'El arrendatario ya no existía.');
