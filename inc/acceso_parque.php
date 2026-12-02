<?php
/*
 * ACCESO POR CLAVE (consulta pública de arrendatarios)
 * Dos tipos de clave, ambas guardadas como hash:
 *   parques.clave   -> ve solo los arrendatarios de ese parque
 *   gerencias.clave -> ve varios parques según su alcance:
 *       global   = todos los parques
 *       tematico = los parques de tipo 'tematico'
 *       natural  = los parques de tipo 'natural'
 * Una clave es única entre parques y gerencias: identifica el acceso sin ambigüedad.
 */

//----Rate limit por IP: tras INTENTOS_MAXIMOS fallos, bloqueo de MINUTOS_BLOQUEO
const INTENTOS_MAXIMOS = 10;
const MINUTOS_BLOQUEO  = 15;

//----Etiquetas de parques.tipo
const TIPOS_PARQUE = ['tematico' => 'Temático', 'natural' => 'Natural'];

/*
 * Índice de búsqueda: HMAC-SHA256(clave, CLAVE_SECRETA).
 * Motivo: password_verify() es lento a propósito (~0.3 s); recorrer todos los hashes
 * tardaba segundos. Con el índice es un lookup directo:
 * WHERE clave_indice = ? (~1 ms).
 * CLAVE_SECRETA vive en conexion.php, no en la BD: con un dump robado
 * los índices no sirven para adivinar claves.
 */
function indice_clave($clave)
{
    //----Falla explícita si falta la constante en conexion.php (queda en el log)
    if (!defined('CLAVE_SECRETA') || CLAVE_SECRETA === '') {
        throw new RuntimeException('Falta define(\'CLAVE_SECRETA\', ...) en conexion.php (ver conexion.example.php).');
    }
    return hash_hmac('sha256', $clave, CLAVE_SECRETA);
}

/*
 * Resuelve a qué parque o gerencia pertenece la clave. Retorna ['tabla', 'id', 'nombre', 'clave'] o null.
 * $exceptoTabla / $exceptoId: excluye ese registro (al editar, para no colisionar consigo mismo).
 */
function acceso_por_clave($conexion, $clave, $exceptoTabla = '', $exceptoId = 0)
{
    if ($clave === '') return null;
    $indice = indice_clave($clave);

    //----Lookup por índice (rápido).
    //----Coincidencia = clave correcta: el HMAC solo se calcula con CLAVE_SECRETA.
    foreach (['parques', 'gerencias'] as $tabla) {
        $stmt = $conexion->prepare("SELECT id, nombre, clave FROM $tabla WHERE clave_indice = ?");
        $stmt->execute([$indice]);
        $f = $stmt->get_result()->fetch_assoc();
        if ($f && !($tabla === $exceptoTabla && (int) $f['id'] === (int) $exceptoId)) {
            return ['tabla' => $tabla] + $f;
        }
    }

    //----Fallback para claves legacy (clave_indice NULL): password_verify una por una.
    //----Al encontrarla se guarda su índice (migración perezosa): la próxima vez entra por el lookup.
    //----Cuando todas tengan índice, este bloque no recorre nada.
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

//----Valida la clave con rate limit. Retorna null si entró, o el mensaje de error.
function entrar_parque($conexion, $clave)
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';

    //----Purga intentos fuera de la ventana de bloqueo
    $conexion->query("DELETE FROM intentos_parque WHERE fecha < NOW() - INTERVAL " . MINUTOS_BLOQUEO . " MINUTE");

    $stmt = $conexion->prepare("SELECT COUNT(*) FROM intentos_parque WHERE ip = ?");
    $stmt->execute([$ip]);
    if ($stmt->get_result()->fetch_row()[0] >= INTENTOS_MAXIMOS) {
        return 'Demasiados intentos con una clave incorrecta. Espere ' . MINUTOS_BLOQUEO . ' minutos e intente de nuevo.';
    }

    $acceso = acceso_por_clave($conexion, trim($clave));
    if (!$acceso) {
        //----Registra el fallo. NOW() de MySQL: mismo reloj que el DELETE de arriba.
        $conexion->prepare("INSERT INTO intentos_parque (ip, fecha) VALUES (?, NOW())")->execute([$ip]);
        return 'La clave no es correcta. Revísela e intente de nuevo.';
    }

    //----OK: limpia intentos, regenera el id de sesión (session fixation) y guarda el acceso.
    //----'huella' = hash actual: si el admin cambia la clave, la sesión se invalida (ver acceso_actual).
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
 * Acceso vigente de la sesión, o null (no ha entrado o venció).
 * Retorna:
 *   'nombre'    => nombre del parque o de la gerencia
 *   'parque_id' => id del parque (solo con clave de parque; null con clave de gerencia)
 *   'alcance'   => null (un parque) | 'global' | 'tematico' | 'natural'
 */
function acceso_actual($conexion)
{
    $sesion = $_SESSION['acceso'] ?? null;
    if (!$sesion) return null;

    //----Expiró (DURACION_SESION): debe escribir la clave otra vez
    if (time() > ($sesion['hasta'] ?? 0)) {
        salir_parque();
        return null;
    }

    //----Whitelist de la tabla antes de usarla en SQL (viene de la sesión)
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

    //----Registro eliminado o clave cambiada: se invalida el acceso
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

//----WHERE parametrizado según el acceso: [sql, valores]
function filtro_acceso(array $acceso)
{
    if ($acceso['parque_id'] !== null) return ['p.id = ?', [$acceso['parque_id']]];   //----un parque
    if ($acceso['alcance'] === 'global') return ['1 = 1', []];                         //----todos
    return ['p.tipo = ?', [$acceso['alcance']]];                                       //----por tipo
}

//----Logout de la consulta pública
function salir_parque()
{
    unset($_SESSION['acceso'], $_SESSION['parque']);   //----'parque' = formato legacy de la sesión
}
