<?php
/*
 * BOOTSTRAP DEL PANEL /admin
 * Lo cargan todas las páginas del admin (directo o a través de auth.php).
 * Conecta a la base, inicia la sesión y define las funciones comunes del panel.
 */

require_once __DIR__ . '/../../conexion.php';
require_once __DIR__ . '/../../inc/funciones.php';
require_once __DIR__ . '/../../inc/iconos.php';

//----Está en inc/funciones.php porque la consulta pública de arrendatarios también usa sesión.
iniciar_sesion();

//----SITE_URL (raíz del sitio) se define en inc/funciones.php
define('ADMIN_URL', SITE_URL . '/admin');

//----URL pública del PDF de normativa. version() evita que el navegador muestre un PDF viejo de su caché.
define('NORMATIVA_PDF_URL', SITE_URL . '/' . version('uploads/normativa-interna.pdf'));


/* ---------------------------- NAVEGACIÓN ---------------------------- */

//----Redirige a una página del admin y detiene el script.
function redirigir($ruta)
{
    header('Location: ' . ADMIN_URL . '/' . ltrim($ruta, '/'));
    exit;
}


/*
 * ------------------------- BASE DE DATOS -------------------------
 * Funciones genéricas que usan todos los módulos.
 * $tabla y los nombres de columna los escribe el programador, nunca vienen del formulario.
 * Los valores siempre van como "?" (consulta preparada).
 */

//----Devuelve la fila con ese id, o null si no existe.
function buscar_registro($conexion, $tabla, $columnas, $id)
{
    $stmt = $conexion->prepare("SELECT $columnas FROM $tabla WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->get_result()->fetch_assoc();
}

/*
 * Crea o actualiza un registro.
 *   $datos = ['columna' => valor, ...]
 *   $id = 0 -> INSERT  |  $id > 0 -> UPDATE de ese registro
 */
function guardar_registro($conexion, $tabla, array $datos, $id)
{
    //----Arma "col1 = ?, col2 = ?, ..." con las claves del arreglo
    $campos  = implode(', ', array_map(fn($columna) => "$columna = ?", array_keys($datos)));
    $valores = array_values($datos);

    //----MySQL acepta "INSERT ... SET", así INSERT y UPDATE usan la misma lista de campos
    if ($id) {
        $valores[] = $id;   //----para el "WHERE id = ?"
        $sql = "UPDATE $tabla SET $campos WHERE id = ?";
    } else {
        $sql = "INSERT INTO $tabla SET $campos";
    }

    $conexion->prepare($sql)->execute($valores);
}

//----Elimina el registro. Devuelve true si se borró algo.
function eliminar_registro($conexion, $tabla, $id)
{
    $stmt = $conexion->prepare("DELETE FROM $tabla WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->affected_rows > 0;
}

/*
 * Todo lo que hace un eliminar.php: acepta solo POST con token CSRF,
 * borra el registro, deja el mensaje y vuelve al listado.
 */
function eliminar_y_volver($conexion, $tabla, $listado, $mensajeOk, $mensajeNoExiste)
{
    //----Si abren eliminar.php directo en el navegador (GET), no se borra nada
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirigir($listado);
    }
    csrf_verificar();

    if (eliminar_registro($conexion, $tabla, (int) ($_POST['id'] ?? 0))) {
        flash($mensajeOk, 'eliminado');
    } else {
        flash($mensajeNoExiste, 'error');
    }
    redirigir($listado);
}

//----La protección CSRF (csrf_campo, csrf_verificar) está en inc/funciones.php.


/*
 * ------------------------- MENSAJES FLASH -------------------------
 * Mensaje que se guarda en la sesión antes de redirigir y se muestra
 * una sola vez en la página siguiente (el aviso verde/rojo).
 */

//----flash('texto', 'tipo') lo guarda. flash() sin parámetros lo devuelve y lo borra.
function flash($mensaje = null, $tipo = 'ok')
{
    if ($mensaje !== null) {
        $_SESSION['flash'] = [$mensaje, $tipo];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}


/* ------------------------- AYUDAS DE FORMULARIO ------------------------- */

//----Quita espacios; si queda vacío devuelve null (se guarda NULL en la base).
function vacio_a_null($valor)
{
    $valor = trim($valor ?? '');
    return $valor === '' ? null : $valor;
}

//----true si la fecha es null o una fecha real con formato AAAA-MM-DD.
function fecha_valida($fecha)
{
    if ($fecha === null) return true;
    $d = DateTime::createFromFormat('Y-m-d', $fecha);
    return $d && $d->format('Y-m-d') === $fecha;
}

//----<select> con las opciones SI / NO; los textos visibles se pueden cambiar (ej. "Vigente").
function select_si_no($nombre, $valor, $textoSi = 'SI', $textoNo = 'NO')
{
    $valor = si_no($valor);
    $html  = '<select name="' . e($nombre) . '" id="' . e($nombre) . '" class="entrada">';
    foreach (['SI' => $textoSi, 'NO' => $textoNo] as $op => $texto) {
        $html .= '<option value="' . $op . '"' . ($valor === $op ? ' selected' : '') . '>' . e($texto) . '</option>';
    }
    return $html . '</select>';
}

//----Primera letra del nombre en mayúscula (el círculo del usuario en el menú).
function inicial($nombre)
{
    return mb_strtoupper(mb_substr(trim($nombre ?? ''), 0, 1));
}
