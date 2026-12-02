<?php
/*
 * ACCESO POR CLAVE (consulta pública de arrendatarios)
 * Dos tipos de clave, ambas guardadas como hash:
 *   parques.clave   -> ve solo los arrendatarios de ese parque
 *   gerencias.clave -> ve varios parques según su alcance:
 *       global   = todos los parques
 *       tematico = los parques de tipo 'tematico'
 *       natural  = los parques de tipo 'natural'
 * Una clave no puede repetirse entre parques y gerencias: así se sabe a qué acceso pertenece.
 */

//----Protección contra adivinar claves: tras INTENTOS_MAXIMOS fallos, esa IP espera MINUTOS_BLOQUEO
const INTENTOS_MAXIMOS = 10;
const MINUTOS_BLOQUEO  = 15;

//----Texto para mostrar de cada tipo de parque (columna parques.tipo)
const TIPOS_PARQUE = ['tematico' => 'Temático', 'natural' => 'Natural'];

/*
 * Índice de búsqueda de una clave: HMAC-SHA256(clave, CLAVE_SECRETA).
 * Por qué existe: password_verify() es lento a propósito (~0.3 s). Probar la clave contra
 * cada parque y gerencia tardaba varios segundos. Con el índice se busca directo con
 * WHERE clave_indice = ? en ~1 ms.
 * CLAVE_SECRETA está en conexion.php (no en la base): si alguien roba la base,
 * sin esa llave los índices no le sirven para adivinar claves.
 */
function indice_clave($clave)
{
    //----Si en el servidor falta la llave en conexion.php, el registro de errores lo dice claro
    if (!defined('CLAVE_SECRETA') || CLAVE_SECRETA === '') {
        throw new RuntimeException('Falta define(\'CLAVE_SECRETA\', ...) en conexion.php (ver conexion.example.php).');
    }
    return hash_hmac('sha256', $clave, CLAVE_SECRETA);
}

/*
 * Busca a qué parque o gerencia pertenece la clave. Devuelve ['tabla', 'id', 'nombre', 'clave'] o null.
 * $exceptoTabla / $exceptoId: ignora ese registro (al editar, para no chocar consigo mismo).
 */
function acceso_por_clave($conexion, $clave, $exceptoTabla = '', $exceptoId = 0)
{
    if ($clave === '') return null;
    $indice = indice_clave($clave);

    //----1) Búsqueda rápida por el índice.
    //----Si el índice coincide, la clave es correcta: solo se puede calcular con CLAVE_SECRETA.
    foreach (['parques', 'gerencias'] as $tabla) {
        $stmt = $conexion->prepare("SELECT id, nombre, clave FROM $tabla WHERE clave_indice = ?");
        $stmt->execute([$indice]);
        $f = $stmt->get_result()->fetch_assoc();
        if ($f && !($tabla === $exceptoTabla && (int) $f['id'] === (int) $exceptoId)) {
            return ['tabla' => $tabla] + $f;
        }
    }

    //----2) Claves guardadas antes de que existiera el índice (clave_indice NULL):
    //----se revisan una por una con password_verify. Al encontrarla se le guarda su índice,
    //----y la próxima vez entra por el paso 1. Cuando todas tengan índice, aquí no se revisa nada.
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

//----Revisa la clave escrita. Devuelve null si entró, o el mensaje de error.
function entrar_parque($conexion, $clave)
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';

    //----Los intentos más viejos que MINUTOS_BLOQUEO ya no cuentan
    $conexion->query("DELETE FROM intentos_parque WHERE fecha < NOW() - INTERVAL " . MINUTOS_BLOQUEO . " MINUTE");

    $stmt = $conexion->prepare("SELECT COUNT(*) FROM intentos_parque WHERE ip = ?");
    $stmt->execute([$ip]);
    if ($stmt->get_result()->fetch_row()[0] >= INTENTOS_MAXIMOS) {
        return 'Demasiados intentos con una clave incorrecta. Espere ' . MINUTOS_BLOQUEO . ' minutos e intente de nuevo.';
    }

    $acceso = acceso_por_clave($conexion, trim($clave));
    if (!$acceso) {
        //----Se anota el fallo. La fecha la pone MySQL (NOW()), igual que en el DELETE de arriba.
        $conexion->prepare("INSERT INTO intentos_parque (ip, fecha) VALUES (?, NOW())")->execute([$ip]);
        return 'La clave no es correcta. Revísela e intente de nuevo.';
    }

    //----Clave correcta: se borran sus fallos, se da un id de sesión nuevo y se guarda el acceso.
    //----'huella' = el hash actual: si el admin cambia la clave, el acceso se pierde (ver acceso_actual).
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
 * Qué puede ver la persona, o null si no ha entrado (o su acceso venció).
 * Devuelve:
 *   'nombre'    => nombre del parque o de la gerencia
 *   'parque_id' => id del parque (solo con clave de parque; null con clave de gerencia)
 *   'alcance'   => null (un parque) | 'global' | 'tematico' | 'natural'
 */
function acceso_actual($conexion)
{
    $sesion = $_SESSION['acceso'] ?? null;
    if (!$sesion) return null;

    //----Pasaron las 8 horas: debe escribir la clave otra vez
    if (time() > ($sesion['hasta'] ?? 0)) {
        salir_parque();
        return null;
    }

    //----La tabla viene de la sesión, pero se compara contra valores fijos antes de usarla en el SQL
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

    //----Si el registro se eliminó o su clave cambió, se pierde el acceso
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

//----Condición WHERE y sus valores según el acceso: [sql, valores]
function filtro_acceso(array $acceso)
{
    if ($acceso['parque_id'] !== null) return ['p.id = ?', [$acceso['parque_id']]];   //----un parque
    if ($acceso['alcance'] === 'global') return ['1 = 1', []];                         //----todos
    return ['p.tipo = ?', [$acceso['alcance']]];                                       //----por tipo
}

//----Botón "Salir": olvida el acceso
function salir_parque()
{
    unset($_SESSION['acceso'], $_SESSION['parque']);   //----'parque' = formato antiguo de la sesión
}
