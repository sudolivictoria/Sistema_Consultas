<?php
/*
 * BOOTSTRAP DEL PANEL /admin
 * Lo cargan todas las páginas del panel (directo o vía auth.php).
 * Conexión a BD, sesión y helpers comunes.
 */

require_once __DIR__ . '/../../conexion.php';
require_once __DIR__ . '/../../inc/funciones.php';
require_once __DIR__ . '/../../inc/iconos.php';

//----Definida en inc/funciones.php: la consulta pública también usa sesión.
iniciar_sesion();

//----SITE_URL se define en inc/funciones.php
define('ADMIN_URL', SITE_URL . '/admin');

//----URL pública del PDF con cache busting (version())
define('NORMATIVA_PDF_URL', SITE_URL . '/' . version('uploads/normativa-interna.pdf'));


/* ---------------------------- NAVEGACIÓN ---------------------------- */

//----Redirect dentro del panel + exit
function redirigir($ruta)
{
    header('Location: ' . ADMIN_URL . '/' . ltrim($ruta, '/'));
    exit;
}


/*
 * ------------------------- BASE DE DATOS -------------------------
 * Helpers CRUD genéricos.
 */

//----Fila por id, o null
function buscar_registro($conexion, $tabla, $columnas, $id)
{
    $stmt = $conexion->prepare("SELECT $columnas FROM $tabla WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->get_result()->fetch_assoc();
}

/*
 * INSERT o UPDATE según $id.
 */
function guardar_registro($conexion, $tabla, array $datos, $id)
{
    //----"col1 = ?, col2 = ?, ..." a partir de las claves del array
    $campos  = implode(', ', array_map(fn($columna) => "$columna = ?", array_keys($datos)));
    $valores = array_values($datos);

    //----INSERT ... SET (sintaxis MySQL): misma lista de campos que el UPDATE
    if ($id) {
        $valores[] = $id;   //----parámetro del WHERE
        $sql = "UPDATE $tabla SET $campos WHERE id = ?";
    } else {
        $sql = "INSERT INTO $tabla SET $campos";
    }

    $conexion->prepare($sql)->execute($valores);
}

//----DELETE por id. true si borró una fila.
function eliminar_registro($conexion, $tabla, $id)
{
    $stmt = $conexion->prepare("DELETE FROM $tabla WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->affected_rows > 0;
}

/*
 * Flujo completo de eliminar.php: solo POST + CSRF, DELETE, flash y redirect al listado.
 */
function eliminar_y_volver($conexion, $tabla, $listado, $mensajeOk, $mensajeNoExiste)
{
    //----GET no borra nada (solo POST)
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

//----CSRF (csrf_campo, csrf_verificar): ver inc/funciones.php.


/*
 * ------------------------- MENSAJES FLASH -------------------------
 */

//----Setter: flash('texto', 'tipo'). Getter: flash() lo retorna y lo elimina.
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

//----trim; '' -> null (se guarda NULL en BD)
function vacio_a_null($valor)
{
    $valor = trim($valor ?? '');
    return $valor === '' ? null : $valor;
}

//----true si es null o una fecha Y-m-d válida (rechaza 2024-02-30)
function fecha_valida($fecha)
{
    if ($fecha === null) return true;
    $d = DateTime::createFromFormat('Y-m-d', $fecha);
    return $d && $d->format('Y-m-d') === $fecha;
}

//----<select> SI/NO con etiquetas configurables (ej. "Vigente")
function select_si_no($nombre, $valor, $textoSi = 'SI', $textoNo = 'NO')
{
    $valor = si_no($valor);
    $html  = '<select name="' . e($nombre) . '" id="' . e($nombre) . '" class="entrada">';
    foreach (['SI' => $textoSi, 'NO' => $textoNo] as $op => $texto) {
        $html .= '<option value="' . $op . '"' . ($valor === $op ? ' selected' : '') . '>' . e($texto) . '</option>';
    }
    return $html . '</select>';
}

//----Inicial del nombre (avatar del menú), multibyte-safe
function inicial($nombre)
{
    return mb_strtoupper(mb_substr(trim($nombre ?? ''), 0, 1));
}
