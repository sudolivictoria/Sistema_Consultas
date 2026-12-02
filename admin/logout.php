<?php
/*
 * LOGOUT: destruye la sesión y redirige al login.
 */
require_once __DIR__ . '/inc/bootstrap.php';

$_SESSION = [];      //----limpia los datos en memoria
session_destroy();   //----elimina la sesión en el servidor

redirigir('index.php');
