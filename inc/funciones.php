<?php
/*
 * FUNCIONES COMPARTIDAS (sitio público y panel /admin)
 * Las que solo usa el panel (base de datos, mensajes flash) están en admin/inc/bootstrap.php.
 */

/* ---------------------------- URL BASE DEL SITIO ---------------------------- */
//----Carpeta del proyecto dentro del servidor web: '' si está en la raíz, '/sistema_consultas' si está en una subcarpeta.
//----Así los enlaces funcionan igual en Laragon y en producción.
$raizWeb   = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));
$raizSitio = str_replace('\\', '/', dirname(__DIR__));
define('SITE_URL', stripos($raizSitio, $raizWeb) === 0 ? substr($raizSitio, strlen($raizWeb)) : '');
unset($raizWeb, $raizSitio);

/* --------------------------- ERRORES INESPERADOS --------------------------- */
//----Si algo falla sin control (ej. error de MySQL), se guarda el detalle en el registro de errores
//----de PHP y la persona ve un mensaje amable en vez del error técnico.
set_exception_handler(function ($ex) {
    error_log('Error no controlado: ' . $ex->getMessage() . ' en ' . $ex->getFile() . ':' . $ex->getLine());
    http_response_code(500);
    echo '<p style="font-family: sans-serif; padding: 24px">Ocurrió un error inesperado. Intente de nuevo; si el problema continúa, avise a soporte técnico.</p>';
});

//----Ruta en disco del PDF de normativa interna (se sube desde el panel, se muestra en el sitio público)
define('NORMATIVA_PDF_RUTA', __DIR__ . '/../uploads/normativa-interna.pdf');

/*
 * ------------------------- SESIÓN Y PROTECCIÓN CSRF -------------------------
 * Las usan el panel /admin y la consulta pública de arrendatarios (clave del parque).
 */

//----Duración de una sesión: 8 horas (una jornada), en segundos
const DURACION_SESION = 8 * 60 * 60;

//----Inicia la sesión ($_SESSION: datos guardados en el servidor entre páginas) con opciones seguras.
function iniciar_sesion()
{
    if (session_status() === PHP_SESSION_ACTIVE) return;   //----ya estaba iniciada
    session_start([
        'cookie_httponly' => true,    //----JavaScript no puede leer la cookie de sesión
        'cookie_samesite' => 'Lax',   //----otro sitio no puede enviar formularios con la sesión de la persona
        'use_strict_mode' => true,    //----PHP rechaza ids de sesión que él no creó
        'gc_maxlifetime'  => DURACION_SESION,   //----sesiones inactivas se borran después de este tiempo
    ]);
}

/*
 * CSRF: cada sesión tiene un código secreto (token) que va oculto en cada formulario.
 * Al recibir un POST se compara: si no coincide, el formulario no salió de nuestro sitio.
 */

//----Devuelve el token de la sesión (lo crea la primera vez)
function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

//----Campo oculto con el token; va dentro de cada <form method="post">
function csrf_campo()
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

//----Compara el token recibido con el de la sesión. Si no coincide, detiene todo.
function csrf_verificar()
{
    $token = $_SESSION['csrf'] ?? '';
    if ($token === '' || !hash_equals($token, $_POST['csrf'] ?? '')) {
        http_response_code(400);
        die('Solicitud inválida. Recargue la página e intente de nuevo.');
    }
}

/* ---------------------------- MOSTRAR DATOS ---------------------------- */

//----Escapa texto para imprimirlo en HTML (convierte < > " ' &). NULL se vuelve ''.
//----Todo dato que venga de la base o del usuario se imprime con e().
function e($texto)
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}

//----Normaliza a 'SI' o 'NO' (acepta 'si', ' SI ', null...)
function si_no($valor)
{
    return strtoupper(trim($valor ?? '')) === 'SI' ? 'SI' : 'NO';
}

//----Fecha de la base (2024-08-18) como 18-08-2024. Sin fecha devuelve $siVacia.
function fecha_mostrar($fecha, $siVacia = 'Indefinido')
{
    return (!empty($fecha) && $fecha !== '0000-00-00') ? (new DateTime($fecha))->format('d-m-Y') : $siVacia;
}

//----Etiqueta verde "Vigente" o roja "No vigente"
function badge_vigencia($vigencia)
{
    return si_no($vigencia) === 'SI'
        ? '<span class="estado estado-vigente">Vigente</span>'
        : '<span class="estado estado-vencido">No vigente</span>';
}

//----El texto escapado o, si está vacío/NULL, "Indefinido" en gris
function texto_o_indefinido($texto)
{
    return trim($texto ?? '') !== '' ? e($texto) : '<span class="indefinido">Indefinido</span>';
}

//----Para tablas: la fecha (18-08-2024) o "Indefinido" en gris.
//----(fecha_mostrar() devuelve texto plano, para lugares donde no va HTML)
function fecha_o_indefinido($fecha)
{
    $texto = fecha_mostrar($fecha, '');
    return $texto !== '' ? $texto : texto_o_indefinido(null);
}

//----Canon como $1,250.00, o "Indefinido" en gris si no tiene
function canon_o_indefinido($canon)
{
    return $canon !== null && $canon !== '' ? '$' . number_format((float) $canon, 2) : texto_o_indefinido(null);
}

/*
 * Venta autorizada ("Agua, Dulces, ...") como etiquetas.
 * Muestra las primeras $maximo; el resto queda oculto detrás de un botón "+N más".
 * js/tabla.js las despliega solas cuando una oculta coincide con la búsqueda.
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

//----"Agua, , Dulces " -> ['Agua', 'Dulces'] (separa por comas, quita espacios y vacíos)
function lista_desde_comas($texto)
{
    return array_values(array_filter(array_map('trim', explode(',', $texto ?? ''))));
}

/*
 * Hace legible el texto de una cláusula: cada inciso "a)", "b)"... va en su propia línea.
 * Lo que está antes del primer inciso se muestra como párrafo de introducción.
 */
function formatear_incisos($texto)
{
    $texto = trim($texto ?? '');
    //----Corta justo antes de cada " a) ", " b) "... (una letra + paréntesis)
    $partes = preg_split('/\s+(?=[a-zñ]\)\s)/u', $texto);
    //----Si el primer pedazo no empieza con "a)", es la introducción
    $intro = preg_match('/^[a-zñ]\)\s/u', $partes[0]) ? '' : array_shift($partes);

    $html = $intro !== '' ? '<p>' . nl2br(e($intro)) . '</p>' : '';

    if ($partes) {
        $html .= '<ul class="incisos">';
        foreach ($partes as $inciso) {
            $letra = mb_substr($inciso, 0, 2);          //----"a)"
            $resto = trim(mb_substr($inciso, 2));       //----el texto del inciso
            $html .= '<li><strong>' . e($letra) . '</strong><span>' . nl2br(e($resto)) . '</span></li>';
        }
        $html .= '</ul>';
    }

    return $html;
}

/* ---------------------------- ARCHIVOS CSS Y JS ---------------------------- */

//----Agrega ?v=fecha-de-modificación al archivo. Al cambiarlo, el navegador descarga la versión nueva
//----en vez de usar la que tiene guardada en caché.
function version($archivo)
{
    $ruta = __DIR__ . '/../' . $archivo;
    return $archivo . '?v=' . (file_exists($ruta) ? filemtime($ruta) : '0');
}

//----<link> para cada hoja de css/ indicada (sin la extensión .css)
function estilos($raiz, ...$archivos)
{
    $html = '';
    foreach ($archivos as $archivo) {
        $html .= '<link href="' . $raiz . version("css/$archivo.css") . '" rel="stylesheet">' . "\n";
    }
    return $html;
}

/*
 * Scripts de toda página con tablas: jQuery, DataTables, tabla.js y el script propio de la página.
 * jQuery y DataTables están en js/vendor/ (no se descargan de internet): cargan rápido y
 * funcionan aunque falle la conexión externa.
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
