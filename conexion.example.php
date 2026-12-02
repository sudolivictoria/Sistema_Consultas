<?php
/*
 * PLANTILLA DE CONEXIÓN
 * Copiar como conexion.php y poner los datos reales del servidor.
 * conexion.php no se sube al repositorio (está en .gitignore).
 */

//----Datos de la base de datos
$host = "localhost";
$usuario = "root";
$password = "";
$base_datos = "exonerados";

//----Si MySQL no responde, se registra el detalle y la persona ve un mensaje amable
try {
    $conexion = new mysqli($host, $usuario, $password, $base_datos);
    $conexion->set_charset("utf8mb4");
} catch (mysqli_sql_exception $ex) {
    error_log('Error de conexión a MySQL: ' . $ex->getMessage());
    http_response_code(500);
    exit('El sistema no está disponible en este momento. Intente más tarde.');
}

//----Llave secreta para buscar rápido las claves de parques y gerencias (ver inc/acceso_parque.php).
//----Usar un texto largo y aleatorio, y no cambiarlo después: los índices guardados dejarían de coincidir.
define('CLAVE_SECRETA', 'CAMBIAR_POR_UNA_LLAVE_ALEATORIA');
