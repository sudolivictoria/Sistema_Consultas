<?php
/*
 * AUTH: protege las páginas del admin.
 * Todas (menos el login) empiezan con: require_once __DIR__ . '/../inc/auth.php';
 * Si no hay sesión iniciada, manda al login.
 */

require_once __DIR__ . '/bootstrap.php';

//----usuario_id solo existe si el login fue correcto (ver admin/index.php)
if (empty($_SESSION['usuario_id'])) {
    redirigir('index.php');
}
