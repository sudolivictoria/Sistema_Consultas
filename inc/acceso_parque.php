<?php
/*
 * ============================================================================
 *          ACCESO POR CLAVE (consulta pública de arrendatarios)
 * ============================================================================
 * Hay dos tipos de clave, ambas guardadas como HASH:
 *   - parques.clave   -> ve solo los arrendatarios de ESE parque
 *   - gerencias.clave -> ve varios parques según su alcance:
 *       global   = todos los parques
 *       tematico = los parques con tipo 'tematico'
 *       natural  = los parques con tipo 'natural'
 * Una clave no se puede repetir entre parques ni gerencias: así se sabe a qué acceso entra.
 */

//----Para que nadie pruebe claves sin parar: después de INTENTOS_MAXIMOS claves incorrectas
const INTENTOS_MAXIMOS = 10;
const MINUTOS_BLOQUEO  = 15;

//----Nombres para mostrar del tipo de parque (columna parques.tipo)
const TIPOS_PARQUE = ['tematico' => 'Temático', 'natural' => 'Natural'];

/*
 * indice_clave(): la "huella rápida" de una clave, para BUSCAR a quién pertenece.
 * ---------------------------------------------------------------------------
 * password_verify() es lento a propósito (~0.3 s por clave). Antes se probaba la clave
 * contra TODOS los parques y gerencias (21 x 0.3 s = hasta 6 segundos).
 * Ahora cada registro guarda también clave_indice = HMAC-SHA256(clave, CLAVE_SECRETA):
 * se busca directo con WHERE clave_indice = ? y no hace falta password_verify().
 * (La columna clave sigue guardando el hash: con ella se detecta si el admin cambió la clave
 * y se saca de la sesión a quien usaba la anterior.)
 * CLAVE_SECRETA está en conexion.php (no en la base): si alguien roba la base,
 * sin esa llave los índices no le sirven para adivinar las claves.
 */
function indice_clave($clave)
{
    //----si en el servidor se olvidó agregar la llave a conexion.php, el registro de errores lo dice claro
    if (!defined('CLAVE_SECRETA') || CLAVE_SECRETA === '') {
        throw new RuntimeException('Falta define(\'CLAVE_SECRETA\', ...) en conexion.php (ver conexion.example.php).');
    }
    return hash_hmac('sha256', $clave, CLAVE_SECRETA);
}

//----acceso_por_clave(): devuelve el acceso cuya clave coincide, o null.
function acceso_por_clave($conexion, $clave, $exceptoTabla = '', $exceptoId = 0)
{
    if ($clave === '') return null;
    $indice = indice_clave($clave);

    //----1) búsqueda rápida por el índice en las dos tablas (~1 ms).
    //----Si el índice coincide, la clave es correcta: el HMAC solo se puede calcular con CLAVE_SECRETA.
    //----No se usa password_verify() aquí (tarda ~0.3 s): esa protección lenta sirve si roban la base,
    //----pero estas claves solo protegen datos que están en esa misma base, así que no aporta.
    foreach (['parques', 'gerencias'] as $tabla) {
        $stmt = $conexion->prepare("SELECT id, nombre, clave FROM $tabla WHERE clave_indice = ?");
        $stmt->execute([$indice]);
        $f = $stmt->get_result()->fetch_assoc();
        if ($f && !($tabla === $exceptoTabla && (int) $f['id'] === (int) $exceptoId)) {
            return ['tabla' => $tabla] + $f;
        }
    }

    //----2) claves guardadas antes de existir el índice (clave_indice vacío): se revisan una por una
    //----como antes. Al encontrarla se le guarda su índice, y la próxima vez ya entra por el paso 1.
    //----Cuando todas las claves tienen índice, este paso no revisa nada.
    foreach (['parques', 'gerencias'] as $tabla) {
        $filas = $conexion->query("SELECT id, nombre, clave FROM $tabla WHERE clave IS NOT NULL AND clave_indice IS NULL")->fetch_all(MYSQLI_ASSOC);
        foreach ($filas as $f) {
            if ($tabla === $exceptoTabla && (int) $f['id'] === (int) $exceptoId) continue;
            if (password_verify($clave, $f['clave'])) {
                $conexion->prepare("UPDATE $tabla SET clave_indice = ? WHERE id = ?")->execute([$indice, $f['id']]);
                return ['tabla' => $tabla] + $f;
            }
        }
    }
    return null;
}

//----entrar_parque(): revisa la clave escrita. Devuelve null si entró, o el mensaje de error.
function entrar_parque($conexion, $clave)
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';

    //----los intentos más viejos que MINUTOS_BLOQUEO ya no cuentan: se borran
    $conexion->query("DELETE FROM intentos_parque WHERE fecha < NOW() - INTERVAL " . MINUTOS_BLOQUEO . " MINUTE");

    $stmt = $conexion->prepare("SELECT COUNT(*) FROM intentos_parque WHERE ip = ?");
    $stmt->execute([$ip]);
    if ($stmt->get_result()->fetch_row()[0] >= INTENTOS_MAXIMOS) {
        return 'Demasiados intentos con una clave incorrecta. Espere ' . MINUTOS_BLOQUEO . ' minutos e intente de nuevo.';
    }

    $acceso = acceso_por_clave($conexion, trim($clave));
    if (!$acceso) {
        //----se anota el intento fallido (la fecha la pone MySQL con NOW(), igual que en el DELETE de arriba)
        $conexion->prepare("INSERT INTO intentos_parque (ip, fecha) VALUES (?, NOW())")->execute([$ip]);
        return 'La clave no es correcta. Revísela e intente de nuevo.';
    }

    //----clave correcta: se borran sus intentos fallidos y se guarda el acceso en la sesión.
    //----session_regenerate_id(): nuevo id de sesión al "iniciar sesión" (igual que en el login del admin).
    $conexion->prepare("DELETE FROM intentos_parque WHERE ip = ?")->execute([$ip]);
    session_regenerate_id(true);
    $_SESSION['acceso'] = [
        'tabla'  => $acceso['tabla'],
        'id'     => (int) $acceso['id'],
        'huella' => $acceso['clave'],
        'hasta'  => time() + DURACION_SESION,
    ];
    return null;
}

/*
 * acceso_actual(): a qué parques puede ver la persona, o null si no ha entrado.
 * Devuelve:
 *   'nombre'    => nombre del parque o de la gerencia (para mostrar arriba de la tabla)
 *   'parque_id' => id del parque (solo con clave de parque; null con clave de gerencia)
 *   'alcance'   => null (un parque) | 'global' | 'tematico' | 'natural'
 */
function acceso_actual($conexion)
{
    $sesion = $_SESSION['acceso'] ?? null;
    if (!$sesion) return null;

    //----pasaron las 8 horas: hay que volver a escribir la clave
    if (time() > ($sesion['hasta'] ?? 0)) {
        salir_parque();
        return null;
    }

    //----la tabla viene de la sesión (la escribió entrar_parque), pero igual se revisa antes de ponerla en el SQL
    if ($sesion['tabla'] === 'gerencias') {
        $stmt = $conexion->prepare("SELECT id, nombre, clave, alcance FROM gerencias WHERE id = ?");
    } elseif ($sesion['tabla'] === 'parques') {
        $stmt = $conexion->prepare("SELECT id, nombre, clave FROM parques WHERE id = ?");
    } else {
        salir_parque();
        return null;
    }
    $stmt->execute([$sesion['id']]);
    $fila = $stmt->get_result()->fetch_assoc();

    //----si el registro ya no existe o su clave cambió, se pierde el acceso
    if (!$fila || !hash_equals((string) $fila['clave'], $sesion['huella'])) {
        salir_parque();
        return null;
    }

    $esGerencia = $sesion['tabla'] === 'gerencias';
    return [
        'nombre'    => $fila['nombre'],
        'parque_id' => $esGerencia ? null : (int) $fila['id'],
        'alcance'   => $esGerencia ? $fila['alcance'] : null,
    ];
}

function filtro_acceso(array $acceso)
{
    if ($acceso['parque_id'] !== null) return ['p.id = ?', [$acceso['parque_id']]];
    if ($acceso['alcance'] === 'global') return ['1 = 1', []];
    return ['p.tipo = ?', [$acceso['alcance']]];
}

//----salir_parque(): botón "Salir"
function salir_parque()
{
    unset($_SESSION['acceso'], $_SESSION['parque']);   //----'parque' = formato anterior de la sesión
}
