<?php
/*
 * PÁGINA DE ERROR DEL SERVIDOR (500 / 503)
*/

function pagina_error_servidor($codigo, $titulo, $mensaje)
{
    $titulo  = htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8');
    $mensaje = htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8');

    //----Error a mitad de página (HTML ya enviado): no se puede enviar otro documento, solo un aviso
    if (headers_sent()) {
        echo '<div style="margin: 24px; padding: 16px 20px; border: 1px solid #F3C6C2; border-radius: 12px; background: #FDE8E7; color: #B42318; font-family: \'Public Sans\', system-ui, sans-serif">'
            . "<strong>$titulo</strong><br>$mensaje</div>";
        return;
    }

    http_response_code($codigo);
    ?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title><?= $titulo ?> - ISTU</title>
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        /*----Mismos colores que css/base.css; sin depender de ese archivo----*/
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            box-sizing: border-box;
            font-family: 'Public Sans', system-ui, sans-serif;
            color: #0B1F3A;
            background-color: #F3F8F6;
            background-image: linear-gradient(#E2ECE7 1px, transparent 1px), linear-gradient(90deg, #E2ECE7 1px, transparent 1px);
            background-size: 32px 32px;
            border-top: 6px solid #01635A;
        }
        .caja {
            max-width: 440px;
            width: 100%;
            padding: 40px 32px;
            border: 1px solid #DCE4E1;
            border-radius: 20px;
            background: #FFFFFF;
            box-shadow: 0 24px 60px rgba(11, 31, 58, 0.10);
            text-align: center;
        }
        .logo {
            width: 56px;
            height: 56px;
            margin: 0 auto 20px;
            border-radius: 14px;
            background: #0B1F3A;
            color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            font-weight: 800;
            letter-spacing: 0.04em;
        }
        h1 {
            margin: 0 0 10px;
            font-size: 24px;
            font-weight: 800;
        }
        p {
            margin: 0 0 28px;
            color: #52615C;
            line-height: 1.55;
        }
        button {
            min-height: 44px;
            padding: 0 22px;
            border: 0;
            border-radius: 10px;
            background: #01635A;
            color: #FFFFFF;
            font: inherit;
            font-weight: 700;
            cursor: pointer;
        }
        button:hover {
            background: #014A43;
        }
        .codigo {
            margin-top: 20px;
            font-size: 12px;
            color: #6B7A75;
        }
    </style>
</head>

<body>
    <main class="caja">
        <div class="logo">ISTU</div>
        <h1><?= $titulo ?></h1>
        <p><?= $mensaje ?></p>
        <button type="button" onclick="location.reload()">Intentar de nuevo</button>
        <div class="codigo">Error <?= (int) $codigo ?> · Si el problema continúa, avise a soporte técnico.</div>
    </main>
</body>

</html>
<?php
}
