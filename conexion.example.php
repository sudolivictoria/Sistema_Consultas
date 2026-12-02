<?php
/*
 * PLANTILLA DE CONEXIÓN
 * conexion.php está en .gitignore (no se versiona).
 */

//----Credenciales de la BD
$host = "localhost";
$usuario = "root";
$password = "";
$base_datos = "exonerados";

//----Si MySQL no responde: detalle al log y mensaje genérico al usuario
try {
    $conexion = new mysqli($host, $usuario, $password, $base_datos);
    $conexion->set_charset("utf8mb4");
} catch (mysqli_sql_exception $ex) {
    error_log('Error de conexión a MySQL: ' . $ex->getMessage());
    http_response_code(500);
    exit('El sistema no está disponible en este momento. Intente más tarde.');
}

//----Llave del índice HMAC de claves de parques y gerencias (ver inc/acceso_parque.php).
//----Texto largo y aleatorio. No cambiarla después: los índices guardados dejarían de coincidir.
define('CLAVE_SECRETA', 'CAMBIAR_POR_UNA_LLAVE_ALEATORIA');
