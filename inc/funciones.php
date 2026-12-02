<?php
/*
 * FUNCIONES COMPARTIDAS (sitio público y panel /admin)
 * Lo exclusivo del panel (BD, flash) está en admin/inc/bootstrap.php.
 */

/* ---------------------------- URL BASE DEL SITIO ---------------------------- */
//----Ruta base del proyecto relativa al DOCUMENT_ROOT: '' en la raíz, '/sistema_consultas' en subcarpeta.
//----Permite generar URLs que funcionan igual en Laragon y en producción.
$raizWeb   = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));
$raizSitio = str_replace('\\', '/', dirname(__DIR__));
define('SITE_URL', stripos($raizSitio, $raizWeb) === 0 ? substr($raizSitio, strlen($raizWeb)) : '');
unset($raizWeb, $raizSitio);

/* --------------------------- ERRORES INESPERADOS --------------------------- */
//----Handler global de excepciones: registra el detalle en el log de PHP
//----y muestra un mensaje genérico (no expone errores técnicos).
set_exception_handler(function ($ex) {
    error_log('Error no controlado: ' . $ex->getMessage() . ' en ' . $ex->getFile() . ':' . $ex->getLine());
    http_response_code(500);
    echo '<p style="font-family: sans-serif; padding: 24px">Ocurrió un error inesperado. Intente de nuevo; si el problema continúa, avise a soporte técnico.</p>';
});

//----Ruta física del PDF de normativa (lo sube el panel, lo muestra el sitio público)
define('NORMATIVA_PDF_RUTA', __DIR__ . '/../uploads/normativa-interna.pdf');

/*
 * ------------------------- SESIÓN Y PROTECCIÓN CSRF -------------------------
 * Las usan el panel y la consulta pública de arrendatarios.
 */

//----Vida de la sesión: 8 h (en segundos)
const DURACION_SESION = 8 * 60 * 60;

//----session_start con flags de seguridad. Idempotente.
function iniciar_sesion()
{
    if (session_status() === PHP_SESSION_ACTIVE) return;   //----ya iniciada
    session_start([
        'cookie_httponly' => true,    //----cookie inaccesible desde JS (mitiga XSS)
        'cookie_samesite' => 'Lax',   //----no se envía en POST desde otros sitios (mitiga CSRF)
        'use_strict_mode' => true,    //----rechaza ids de sesión no generados por PHP (session fixation)
        'gc_maxlifetime'  => DURACION_SESION,   //----recolección de sesiones inactivas
    ]);
}

/*
 * CSRF: token aleatorio por sesión que viaja oculto en cada formulario.
 * En cada POST se compara; si no coincide, la petición no salió de este sitio.
 */

//----Token de la sesión (lazy: se genera la primera vez)
function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

//----<input hidden> con el token, para cada <form method="post">
function csrf_campo()
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

//----Valida el token (hash_equals: comparación en tiempo constante). Si falla: 400 y die.
function csrf_verificar()
{
    $token = $_SESSION['csrf'] ?? '';
    if ($token === '' || !hash_equals($token, $_POST['csrf'] ?? '')) {
        http_response_code(400);
        die('Solicitud inválida. Recargue la página e intente de nuevo.');
    }
}

/* ---------------------------- MOSTRAR DATOS ---------------------------- */

//----Escape HTML (htmlspecialchars). NULL -> ''.
//----Todo dato de BD o del usuario se imprime con e() (previene XSS).
function e($texto)
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}

//----Normaliza a 'SI' | 'NO' (tolera minúsculas, espacios y NULL)
function si_no($valor)
{
    return strtoupper(trim($valor ?? '')) === 'SI' ? 'SI' : 'NO';
}

//----Y-m-d -> d-m-Y. Fecha vacía o '0000-00-00' devuelve $siVacia.
function fecha_mostrar($fecha, $siVacia = 'Indefinido')
{
    return (!empty($fecha) && $fecha !== '0000-00-00') ? (new DateTime($fecha))->format('d-m-Y') : $siVacia;
}

//----Badge "Vigente" (verde) / "No vigente" (rojo)
function badge_vigencia($vigencia)
{
    return si_no($vigencia) === 'SI'
        ? '<span class="estado estado-vigente">Vigente</span>'
        : '<span class="estado estado-vencido">No vigente</span>';
}

//----Texto escapado, o "Indefinido" en gris si está vacío/NULL
function texto_o_indefinido($texto)
{
    return trim($texto ?? '') !== '' ? e($texto) : '<span class="indefinido">Indefinido</span>';
}

//----Versión HTML de fecha_mostrar(): fecha o "Indefinido" en gris.
function fecha_o_indefinido($fecha)
{
    $texto = fecha_mostrar($fecha, '');
    return $texto !== '' ? $texto : texto_o_indefinido(null);
}

//----Formato moneda ($1,250.00), o "Indefinido"
function canon_o_indefinido($canon)
{
    return $canon !== null && $canon !== '' ? '$' . number_format((float) $canon, 2) : texto_o_indefinido(null);
}

/*
 * Venta autorizada (CSV) como chips.
 * Muestra $maximo; el resto queda hidden tras un botón "+N más".
 * js/tabla.js los despliega si la búsqueda coincide con uno oculto.
 */
function chips_venta($texto, $maximo = 6)
{
    $productos = lista_desde_comas($texto);
    if (!$productos) return texto_o_indefinido(null);

    $html = '<div class="chips">';
    foreach ($productos as $i => $producto) {
        $html .= $i < $maximo
            ? '<span class="chip">' . e($producto) . '</span>'
            : '<span class="chip chip-extra" hidden>' . e($producto) . '</span>';
    }
    $extra = count($productos) - $maximo;
    if ($extra > 0) {
        $html .= '<button type="button" class="chip chip-mas" aria-expanded="false" data-texto="+' . $extra . ' más">+' . $extra . ' más</button>';
    }
    return $html . '</div>';
}

//----CSV -> array limpio: "Agua, , Dulces " -> ['Agua', 'Dulces']
function lista_desde_comas($texto)
{
    return array_values(array_filter(array_map('trim', explode(',', $texto ?? ''))));
}

/*
 * Formatea una cláusula: cada inciso "a)", "b)"... en su propio <li>.
 * El texto previo al primer inciso se muestra como párrafo de introducción.
 */
function formatear_incisos($texto)
{
    $texto = trim($texto ?? '');
    //----Split antes de cada " a) ", " b) "... (lookahead: no consume el inciso)
    $partes = preg_split('/\s+(?=[a-zñ]\)\s)/u', $texto);
    //----Si el primer fragmento no es un inciso, es la introducción
    $intro = preg_match('/^[a-zñ]\)\s/u', $partes[0]) ? '' : array_shift($partes);

    $html = $intro !== '' ? '<p>' . nl2br(e($intro)) . '</p>' : '';

    if ($partes) {
        $html .= '<ul class="incisos">';
        foreach ($partes as $inciso) {
            $letra = mb_substr($inciso, 0, 2);          //----"a)"
            $resto = trim(mb_substr($inciso, 2));       //----texto del inciso
            $html .= '<li><strong>' . e($letra) . '</strong><span>' . nl2br(e($resto)) . '</span></li>';
        }
        $html .= '</ul>';
    }

    return $html;
}

/* ---------------------------- ARCHIVOS CSS Y JS ---------------------------- */

//----Cache busting: agrega ?v=filemtime. Si el archivo cambia, cambia la URL
//----y el navegador descarga la versión nueva.
function version($archivo)
{
    $ruta = __DIR__ . '/../' . $archivo;
    return $archivo . '?v=' . (file_exists($ruta) ? filemtime($ruta) : '0');
}

//----<link> por cada hoja de css/ (sin extensión)
function estilos($raiz, ...$archivos)
{
    $html = '';
    foreach ($archivos as $archivo) {
        $html .= '<link href="' . $raiz . version("css/$archivo.css") . '" rel="stylesheet">' . "\n";
    }
    return $html;
}

/*
 * <script> comunes de páginas con tabla: jQuery, DataTables, tabla.js y el de la página.
 * Librerías servidas localmente (js/vendor/): sin dependencia de CDN.
 */
function scripts_tablas($raiz, $scriptPagina)
{
    $archivos = ['vendor/jquery-3.7.1.min.js', 'vendor/jquery.dataTables-1.13.6.min.js', 'tabla.js', $scriptPagina];

    $html = '';
    foreach ($archivos as $archivo) {
        $html .= '<script src="' . $raiz . version("js/$archivo") . '"></script>' . "\n";
    }
    return $html;
}
