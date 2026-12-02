<?php
/*
 * CERRAR SESIÓN: borra la sesión y vuelve al login.
 */
require_once __DIR__ . '/inc/bootstrap.php';

$_SESSION = [];      //----borra los datos (usuario, token...)
session_destroy();   //----elimina la sesión del servidor

redirigir('index.php');
