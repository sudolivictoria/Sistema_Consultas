<?php
/*
 * LOGIN DEL PANEL
 *   GET  -> formulario
 *   POST -> autenticación con rate limit por IP
 * Usa bootstrap.php y no auth.php: aquí aún no hay sesión.
 */
require_once __DIR__ . '/inc/bootstrap.php';
require_once __DIR__ . '/../inc/acceso_parque.php';   //----INTENTOS_MAXIMOS, MINUTOS_BLOQUEO

//----Redirección post-login: última sección (cookie de header.php) o convenios.
//----Whitelist: nunca se usa el valor de la cookie sin validar.
$ultima  = $_COOKIE['ultima_seccion'] ?? '';
$destino = in_array($ultima, ['arrendatarios', 'parques', 'convenios', 'exonerados'], true) ? $ultima : 'convenios';

//----Sesión activa: salta el login
if (!empty($_SESSION['usuario_id'])) {
    redirigir("$destino/index.php");
}
$error   = '';
$usuario = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();

    $usuario = trim($_POST['usuario'] ?? '');
    $clave   = $_POST['clave'] ?? '';
    $ip      = $_SERVER['REMOTE_ADDR'] ?? '';

    //----Rate limit por IP (comparte intentos_parque con la clave de parques).
    //----Purga intentos fuera de la ventana y cuenta los vigentes.
    $conexion->query("DELETE FROM intentos_parque WHERE fecha < NOW() - INTERVAL " . MINUTOS_BLOQUEO . " MINUTE");
    $stmt = $conexion->prepare("SELECT COUNT(*) FROM intentos_parque WHERE ip = ?");
    $stmt->execute([$ip]);
    $bloqueada = $stmt->get_result()->fetch_row()[0] >= INTENTOS_MAXIMOS;

    //----Prepared statement: evita SQL injection
    $stmt = $conexion->prepare("SELECT id, nombre, password FROM usuarios WHERE usuario = ?");
    $stmt->bind_param('s', $usuario);
    $stmt->execute();
    $fila = $stmt->get_result()->fetch_assoc();

    if (!$bloqueada && $fila && password_verify($clave, $fila['password'])) {
        //----Login OK: limpia intentos y regenera el id (previene session fixation)
        $conexion->prepare("DELETE FROM intentos_parque WHERE ip = ?")->execute([$ip]);
        session_regenerate_id(true);

        //----usuario_id es lo que valida auth.php
        $_SESSION['usuario_id']     = $fila['id'];
        $_SESSION['usuario_nombre'] = $fila['nombre'];
        redirigir("$destino/index.php");
    }

    //----Login fallido: registra el intento.
    //----Mensaje genérico: no revela si el usuario existe (user enumeration).
    if ($bloqueada) {
        $error = 'Demasiados intentos fallidos. Espere ' . MINUTOS_BLOQUEO . ' minutos e intente de nuevo.';
    } else {
        $conexion->prepare("INSERT INTO intentos_parque (ip, fecha) VALUES (?, NOW())")->execute([$ip]);
        $error = 'Usuario o contraseña incorrectos.';
    }
}

$titulo = 'Iniciar sesión - Panel ISTU';
$raiz   = SITE_URL . '/';
$hojas  = ['base', 'formularios', 'login', 'preloader'];
require __DIR__ . '/../inc/head.php';
?>

<body class="fondo-cuadricula login-pagina">
    <?php require __DIR__ . '/../inc/preloader.php'; ?>

    <div class="barra-acento-gruesa"></div>

    <main class="login-main">
        <div class="login-caja">
            <div class="login-tarjeta">
                <div class="login-cabecera">
                    <div class="login-logo">ISTU</div>
                    <h1>Plataforma de Consultas <span>ISTU</span></h1>
                    <span class="linea-acento"></span>
                    <p>Acceso para la administración de registros</p>
                </div>

                <!--Sin action: se envía a esta misma página por POST-->
                <form method="post" class="login-form">
                    <?= csrf_campo() ?>

                    <?php if ($error): ?>
                        <div class="errores" role="alert"><?= e($error) ?></div>
                    <?php endif; ?>

                    <div class="grupo">
                        <label for="usuario">Usuario</label>
                        <div class="campo-icono">
                            <?= icono('usuario') ?>
                            <input id="usuario" name="usuario" type="text" required autofocus autocomplete="username" placeholder="Nombre de usuario" value="<?= e($usuario) ?>">
                        </div>
                    </div>

                    <div class="grupo">
                        <label for="clave">Contraseña</label>
                        <div class="campo-icono">
                            <?= icono('candado') ?>
                            <input id="clave" name="clave" type="password" required autocomplete="current-password" placeholder="••••••••">
                            <!--Botón del ojo: muestra u oculta la contraseña (js/login.js)-->
                            <button type="button" class="ver-clave" id="verClave" aria-label="Mostrar contraseña"><?= icono('ojo') ?></button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primario btn-login">
                        Iniciar sesión
                        <?= icono('flecha-der', 17, 2.2) ?>
                    </button>
                </form>
            </div>

            <a href="<?= SITE_URL ?>/index.php" class="login-volver">
                <?= icono('flecha-izq', 15, 2.2) ?>
                Volver a las consultas públicas
            </a>
            <p class="pie-texto">Unidad Jurídica · ISTU</p>
        </div>
    </main>

    <script src="<?= $raiz . version('js/login.js') ?>"></script>
</body>

</html>
