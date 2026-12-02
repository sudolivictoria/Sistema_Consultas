<?php
/*
 * LOGIN DEL PANEL
 *   GET  -> muestra el formulario
 *   POST -> revisa usuario y contraseña
 * Usa bootstrap.php y NO auth.php (aquí todavía no hay sesión iniciada).
 */
require_once __DIR__ . '/inc/bootstrap.php';

//----Después del login se va a la última sección visitada (cookie que guarda header.php) o a convenios.
//----in_array: solo se aceptan secciones conocidas, nunca lo que traiga la cookie tal cual.
$ultima  = $_COOKIE['ultima_seccion'] ?? '';
$destino = in_array($ultima, ['arrendatarios', 'parques', 'convenios', 'exonerados'], true) ? $ultima : 'convenios';

//----Si ya inició sesión, no tiene sentido mostrar el login
if (!empty($_SESSION['usuario_id'])) {
    redirigir("$destino/index.php");
}
$error   = '';
$usuario = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();

    $usuario = trim($_POST['usuario'] ?? '');
    $clave   = $_POST['clave'] ?? '';

    //----Consulta preparada: lo que escribió la persona nunca va pegado dentro del SQL
    $stmt = $conexion->prepare("SELECT id, nombre, password FROM usuarios WHERE usuario = ?");
    $stmt->bind_param('s', $usuario);
    $stmt->execute();
    $fila = $stmt->get_result()->fetch_assoc();

    //----password_verify compara la contraseña escrita con el hash guardado
    if ($fila && password_verify($clave, $fila['password'])) {
        //----Nuevo id de sesión al entrar (evita que alguien reutilice uno anterior)
        session_regenerate_id(true);

        //----Desde aquí, auth.php reconoce que la persona inició sesión
        $_SESSION['usuario_id']     = $fila['id'];
        $_SESSION['usuario_nombre'] = $fila['nombre'];
        redirigir("$destino/index.php");
    }
    //----Mismo mensaje si falla el usuario o la contraseña: así no se revela cuál existe
    $error = 'Usuario o contraseña incorrectos.';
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
