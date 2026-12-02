<?php
/*
 * AUTH
 */

require_once __DIR__ . '/bootstrap.php';

//----usuario_id solo se asigna tras un login válido (admin/index.php)
if (empty($_SESSION['usuario_id'])) {
    redirigir('index.php');
}
