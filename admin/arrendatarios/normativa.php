<?php
/*
 * ARRENDATARIOS - SUBIR O REEMPLAZAR EL PDF DE NORMATIVA INTERNA
 * Se guarda siempre como uploads/normativa-interna.pdf (reemplaza al anterior).
 */
require_once __DIR__ . '/../inc/auth.php';

$errores = [];
$maxBytes = 10 * 1024 * 1024;   //----10 MB

//----Si el archivo supera post_max_size (php.ini), PHP descarta todo el envío y $_POST llega vacío.
//----Se revisa antes que el CSRF para mostrar "archivo muy grande" en vez de "Solicitud inválida".
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    $errores[] = 'El archivo es demasiado grande para el servidor (límite de php.ini: ' . ini_get('post_max_size') . ').';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();

    $archivo = $_FILES['pdf'] ?? null;

    if (!$archivo || $archivo['error'] === UPLOAD_ERR_NO_FILE) {
        $errores[] = 'Seleccione un archivo PDF.';
    } elseif ($archivo['error'] === UPLOAD_ERR_INI_SIZE || $archivo['error'] === UPLOAD_ERR_FORM_SIZE) {
        //----Supera upload_max_filesize de php.ini
        $errores[] = 'El archivo es demasiado grande para el servidor (límite de php.ini: ' . ini_get('upload_max_filesize') . ').';
    } elseif ($archivo['error'] !== UPLOAD_ERR_OK) {
        $errores[] = 'No se pudo subir el archivo. Intente de nuevo.';
    } elseif ($archivo['size'] > $maxBytes) {
        $errores[] = 'El PDF no puede pesar más de 10 MB.';
    } else {
        //----Revisa el contenido real del archivo, no solo la extensión
        $tipo = (new finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name']);
        if ($tipo !== 'application/pdf') {
            $errores[] = 'El archivo debe ser un PDF.';
        }
    }

    if (!$errores) {
        $carpeta = dirname(NORMATIVA_PDF_RUTA);

        //----Paso a paso, para decir exactamente qué falló
        if (!is_dir($carpeta) && !@mkdir($carpeta, 0755, true)) {
            $errores[] = 'No se pudo crear la carpeta uploads/. Créela a mano en la raíz del proyecto.';
        } elseif (!is_writable($carpeta)) {
            $errores[] = 'PHP no tiene permiso para escribir en la carpeta uploads/. Dele permiso de escritura.';
        } elseif (@move_uploaded_file($archivo['tmp_name'], NORMATIVA_PDF_RUTA)) {
            flash('La normativa interna se actualizó correctamente.');
            redirigir('arrendatarios/index.php');
        } else {
            //----El motivo real (error_get_last) queda en el registro de errores de PHP
            error_log('Normativa interna: no se pudo mover el PDF a ' . NORMATIVA_PDF_RUTA . ' - ' . (error_get_last()['message'] ?? 'sin detalle'));
            $errores[] = 'No se pudo guardar el archivo en el servidor. El detalle quedó en el registro de errores de PHP.';
        }
    }
}

$titulo       = 'Normativa interna';
$seccion      = 'arrendatarios';
$tituloForm   = file_exists(NORMATIVA_PDF_RUTA) ? 'Reemplazar normativa interna' : 'Subir normativa interna';
$subeArchivos = true;
$textoBoton   = 'Subir PDF';

require __DIR__ . '/../inc/header.php';
require __DIR__ . '/listado.php';
require __DIR__ . '/../inc/drawer_inicio.php';
?>

<?php if (file_exists(NORMATIVA_PDF_RUTA)): ?>
    <p class="ayuda ayuda-grande">
        Ya hay un PDF publicado: <a href="<?= NORMATIVA_PDF_URL ?>" target="_blank" rel="noopener">ver el actual</a>.
        El que suba ahora lo reemplazará.
    </p>
<?php endif; ?>

<!--El input de archivo está oculto; lo que se ve es su <label> (admin.js permite arrastrar el archivo)-->
<div class="grupo">
    <span class="grupo-titulo">Archivo PDF</span>
    <input id="pdf" name="pdf" type="file" accept="application/pdf" required class="solo-lectores archivo-input">
    <label for="pdf" class="selector-archivo">
        <span class="selector-icono"><?= icono('pdf', 22) ?></span>
        <span class="selector-texto">
            <strong id="nombreArchivo">Seleccione un archivo PDF</strong>
            <small>Haga clic aquí o arrastre el archivo · Máximo 10 MB</small>
        </span>
        <span class="btn btn-chico btn-suave">Examinar</span>
    </label>
</div>

<?php
require __DIR__ . '/../inc/drawer_fin.php';
require __DIR__ . '/../inc/footer.php';
