<?php
// includes/auth.php
// Núcleo de seguridad: sesiones seguras, CSRF, protección de páginas,
// límite de intentos (anti fuerza bruta) y proceso de inicio de sesión.

date_default_timezone_set('America/Guayaquil');

require_once __DIR__ . '/correo.php';

const AUTH_INACTIVIDAD_SEG      = 1800;   // 30 min sin actividad -> cierra la sesión
const AUTH_DURACION_MAX_SEG     = 28800;  // 8 horas como máximo por sesión
const AUTH_VENTANA_SEG          = 900;    // ventana de conteo de fallos: 15 min
const AUTH_MAX_FALLOS_CORREO    = 5;      // fallos por correo antes de bloquear
const AUTH_MAX_FALLOS_IP        = 15;     // fallos por IP antes de bloquear
const AUTH_MAX_REGISTROS_HORA   = 5;      // cuentas nuevas por IP por hora
const AUTH_CLAVE_MIN            = 8;
const AUTH_CLAVE_MAX            = 72;     // límite real de bcrypt
// Hash falso: se compara cuando el correo no existe para que el tiempo de respuesta sea igual
const AUTH_HASH_FALSO = '$2y$10$IYJVaEdaLg.XEi33BhO/AeaNJidN9Dt3OaZTeDycbMGMMmjN/NMFG';

// ---------------------------------------------------------------
// Utilidades
// ---------------------------------------------------------------

function escapar($texto) {
    return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
}

function ipCliente() {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

// Registra errores internos (base de datos, etc.) en logs/app_errores.log
function authLogError($contexto, $e) {
    $dir = __DIR__ . '/../logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $texto = get_class($e) . ': ' . str_replace(["\r", "\n"], ' ', $e->getMessage());
    @file_put_contents($dir . '/app_errores.log', date('Y-m-d H:i:s') . ' [' . $contexto . '] ' . $texto . PHP_EOL, FILE_APPEND | LOCK_EX);
}

// Devuelve el valor POST solo si es texto (evita arrays maliciosos)
function postTexto($clave) {
    $v = $_POST[$clave] ?? '';
    return is_string($v) ? $v : '';
}

function normalizarCorreo($correo) {
    if (!is_string($correo)) return '';
    return mb_strtolower(trim($correo), 'UTF-8');
}

function authEsHttps() {
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
}

// ---------------------------------------------------------------
// Sesión
// ---------------------------------------------------------------

function iniciarSesionSegura() {
    if (session_status() === PHP_SESSION_ACTIVE) return;

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');

    session_name('AZTECASESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => authEsHttps(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function enviarCabecerasSeguridad() {
    if (headers_sent()) return;
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}

function destruirSesion() {
    iniciarSesionSegura();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $p['path'],
            'domain'   => $p['domain'],
            'secure'   => $p['secure'],
            'httponly' => $p['httponly'],
            'samesite' => 'Lax',
        ]);
    }
    session_destroy();
}

// true si hay un usuario con sesión válida (y renueva su tiempo de actividad)
function sesionActiva() {
    iniciarSesionSegura();
    if (empty($_SESSION['usuario_id'])) return false;

    $ahora  = time();
    $huella = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');

    $huellaOk    = isset($_SESSION['huella']) && hash_equals((string)$_SESSION['huella'], $huella);
    $inactividad = $ahora - (int)($_SESSION['ultima_actividad'] ?? 0);
    $duracion    = $ahora - (int)($_SESSION['inicio_sesion'] ?? 0);

    if (!$huellaOk || $inactividad > AUTH_INACTIVIDAD_SEG || $duracion > AUTH_DURACION_MAX_SEG) {
        destruirSesion();
        return false;
    }

    $_SESSION['ultima_actividad'] = $ahora;
    return true;
}

function authUsuario() {
    if (empty($_SESSION['usuario_id'])) return null;
    return [
        'id'     => (int)$_SESSION['usuario_id'],
        'nombre' => (string)($_SESSION['usuario_nombre'] ?? ''),
        'correo' => (string)($_SESSION['usuario_correo'] ?? ''),
    ];
}

// Protege una PÁGINA: si no hay sesión válida redirige al login
function requerirLogin() {
    iniciarSesionSegura();
    enviarCabecerasSeguridad();
    $teniaSesion = !empty($_SESSION['usuario_id']);
    if (!sesionActiva()) {
        header('Location: login.php' . ($teniaSesion ? '?motivo=expirada' : ''));
        exit;
    }
}

// Protege un endpoint AJAX: responde 401 en JSON
function requerirLoginAjax() {
    iniciarSesionSegura();
    if (!sesionActiva()) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => false,
            'mensaje' => 'Tu sesión expiró. Inicia sesión de nuevo.',
            'sesion_expirada' => true,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

// ---------------------------------------------------------------
// CSRF
// ---------------------------------------------------------------

function tokenCsrf() {
    iniciarSesionSegura();
    if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function verificarCsrf($token) {
    iniciarSesionSegura();
    if (!is_string($token) || $token === '' || empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf'], $token);
}

function csrfInput() {
    return '<input type="hidden" name="csrf" value="' . escapar(tokenCsrf()) . '">';
}

// Para peticiones AJAX (POST): el token viaja en la cabecera X-CSRF-Token
function verificarCsrfAjax() {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') return;
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf'] ?? '');
    if (!verificarCsrf($token)) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => false,
            'mensaje' => 'Solicitud no válida (token de seguridad). Recarga la página e inténtalo de nuevo.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

// ---------------------------------------------------------------
// Mensajes de una sola vez (flash)
// ---------------------------------------------------------------

function ponerFlash($tipo, $texto) {
    iniciarSesionSegura();
    $_SESSION['flash'] = ['tipo' => $tipo, 'texto' => $texto];
}

function tomarFlash() {
    iniciarSesionSegura();
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) return null;
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}

// HTML del usuario + botón "Salir" para la barra superior
function authTopbarUsuarioHtml() {
    $u = authUsuario();
    if (!$u) return '';
    return '<span class="user-chip d-none d-md-inline-flex" title="' . escapar($u['correo']) . '">'
        . '<i class="bi bi-person-circle me-1"></i>' . escapar($u['nombre']) . '</span>'
        . '<form action="logout.php" method="post" class="m-0">'
        . csrfInput()
        . '<button type="submit" class="topbar-link topbar-logout"><i class="bi bi-box-arrow-right me-1"></i>Salir</button>'
        . '</form>';
}

// ---------------------------------------------------------------
// Base de datos: tablas de usuarios e intentos
// ---------------------------------------------------------------

function authAsegurarTablas(PDO $db) {
    static $hecho = false;
    if ($hecho) return;

    // OJO: la tabla se llama "cuentas_acceso" a propósito. El script de la base de datos del
    // proyecto ya tiene una tabla "usuarios" (con persona_id, email, PASSWORD...) y, si se usara
    // ese mismo nombre, "CREATE TABLE IF NOT EXISTS" no haría nada y el registro fallaría.
    $db->exec("CREATE TABLE IF NOT EXISTS cuentas_acceso (
        id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
        nombre        VARCHAR(100) NOT NULL,
        correo        VARCHAR(190) NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        creado_en     DATETIME NOT NULL,
        ultimo_login  DATETIME NULL,
        PRIMARY KEY (id),
        UNIQUE KEY uq_cuentas_correo (correo)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Comprobación: si ya existiera una tabla con ese nombre pero con otra estructura,
    // se detecta aquí y el error queda claro en logs/app_errores.log
    $columnas = $db->query("SHOW COLUMNS FROM cuentas_acceso")->fetchAll(PDO::FETCH_COLUMN);
    foreach (['id', 'nombre', 'correo', 'password_hash', 'creado_en', 'ultimo_login'] as $col) {
        if (!in_array($col, $columnas, true)) {
            throw new PDOException("La tabla cuentas_acceso existe pero no tiene la columna '$col'. Renombra o elimina esa tabla.");
        }
    }

    $db->exec("CREATE TABLE IF NOT EXISTS login_intentos (
        id        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tipo      VARCHAR(10) NOT NULL,
        correo    VARCHAR(190) NULL,
        ip        VARCHAR(45) NOT NULL,
        exito     TINYINT(1) NOT NULL DEFAULT 0,
        creado_en DATETIME NOT NULL,
        PRIMARY KEY (id),
        KEY idx_intentos_correo (tipo, correo, creado_en),
        KEY idx_intentos_ip (tipo, ip, creado_en)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $hecho = true;
}

// ---------------------------------------------------------------
// Límite de intentos
// ---------------------------------------------------------------

function authRegistrarIntento(PDO $db, $tipo, $correo, $exito) {
    $st = $db->prepare("INSERT INTO login_intentos (tipo, correo, ip, exito, creado_en)
                        VALUES (:t, :c, :ip, :e, :f)");
    $st->execute([
        ':t'  => $tipo,
        ':c'  => ($correo === null || $correo === '') ? null : mb_substr($correo, 0, 190, 'UTF-8'),
        ':ip' => ipCliente(),
        ':e'  => $exito ? 1 : 0,
        ':f'  => date('Y-m-d H:i:s'),
    ]);

    // Limpieza ocasional de registros viejos (más de 7 días)
    if (random_int(1, 50) === 1) {
        $db->prepare("DELETE FROM login_intentos WHERE creado_en < :limite")
           ->execute([':limite' => date('Y-m-d H:i:s', time() - 7 * 86400)]);
    }
}

// Fallos de login recientes por 'correo' o por 'ip'
function authFallosRecientes(PDO $db, $campo, $valor) {
    $col = ($campo === 'ip') ? 'ip' : 'correo';
    $st = $db->prepare("SELECT COUNT(*) AS n, MAX(creado_en) AS ultimo
                        FROM login_intentos
                        WHERE tipo = 'login' AND exito = 0 AND $col = :v AND creado_en >= :desde");
    $st->execute([
        ':v'     => $valor,
        ':desde' => date('Y-m-d H:i:s', time() - AUTH_VENTANA_SEG),
    ]);
    $r = $st->fetch();
    return ['n' => (int)($r['n'] ?? 0), 'ultimo' => $r['ultimo'] ?? null];
}

// Minutos que faltan para que termine el bloqueo (0 = no está bloqueado)
function authMinutosBloqueo(PDO $db, $correo) {
    $porCorreo = authFallosRecientes($db, 'correo', $correo);
    $porIp     = authFallosRecientes($db, 'ip', ipCliente());

    $hasta = 0;
    if ($porCorreo['n'] >= AUTH_MAX_FALLOS_CORREO && $porCorreo['ultimo']) {
        $hasta = max($hasta, strtotime($porCorreo['ultimo']) + AUTH_VENTANA_SEG);
    }
    if ($porIp['n'] >= AUTH_MAX_FALLOS_IP && $porIp['ultimo']) {
        $hasta = max($hasta, strtotime($porIp['ultimo']) + AUTH_VENTANA_SEG);
    }
    if ($hasta <= time()) return 0;
    return (int)ceil(($hasta - time()) / 60);
}

function authRegistrosRecientesIp(PDO $db) {
    $st = $db->prepare("SELECT COUNT(*) AS n FROM login_intentos
                        WHERE tipo = 'registro' AND exito = 1 AND ip = :ip AND creado_en >= :desde");
    $st->execute([
        ':ip'    => ipCliente(),
        ':desde' => date('Y-m-d H:i:s', time() - 3600),
    ]);
    $r = $st->fetch();
    return (int)($r['n'] ?? 0);
}

// ---------------------------------------------------------------
// Contraseñas
// ---------------------------------------------------------------

// Devuelve la lista de problemas (vacía = contraseña válida)
function authValidarClave($clave) {
    $errores = [];
    $largo = strlen($clave); // bytes: es lo que realmente procesa bcrypt
    if ($largo < AUTH_CLAVE_MIN) $errores[] = 'La contraseña debe tener al menos ' . AUTH_CLAVE_MIN . ' caracteres.';
    if ($largo > AUTH_CLAVE_MAX) $errores[] = 'La contraseña no puede superar ' . AUTH_CLAVE_MAX . ' caracteres.';
    if (!preg_match('/[a-z]/', $clave)) $errores[] = 'Incluye al menos una letra minúscula.';
    if (!preg_match('/[A-Z]/', $clave)) $errores[] = 'Incluye al menos una letra mayúscula.';
    if (!preg_match('/[0-9]/', $clave)) $errores[] = 'Incluye al menos un número.';
    return $errores;
}

// ---------------------------------------------------------------
// Inicio de sesión
// ---------------------------------------------------------------

// Devuelve ['ok' => bool, 'mensaje' => string]
function authIntentarLogin(PDO $db, $correo, $clave) {
    $generico = 'Correo o contraseña incorrectos.';

    if ($correo === '' || $clave === '') {
        return ['ok' => false, 'mensaje' => 'Ingresa tu correo y tu contraseña.'];
    }
    if (strlen($correo) > 190 || strlen($clave) > 1024) {
        return ['ok' => false, 'mensaje' => $generico];
    }

    // 1) ¿Está bloqueado por demasiados intentos?
    $minutos = authMinutosBloqueo($db, $correo);
    if ($minutos > 0) {
        return [
            'ok' => false,
            'mensaje' => 'Demasiados intentos fallidos. Por seguridad, espera ' . $minutos
                . ' minuto(s) antes de intentarlo de nuevo.',
        ];
    }

    // 2) Buscar usuario y verificar contraseña (siempre se hace password_verify)
    $st = $db->prepare("SELECT id, nombre, correo, password_hash FROM cuentas_acceso WHERE correo = :c LIMIT 1");
    $st->execute([':c' => $correo]);
    $u = $st->fetch();

    $hash   = $u ? $u['password_hash'] : AUTH_HASH_FALSO;
    $valida = password_verify($clave, $hash);

    if (!$u || !$valida) {
        authRegistrarIntento($db, 'login', $correo, false);
        $fallos = authFallosRecientes($db, 'correo', $correo);

        // Al llegar justo al límite, se avisa por correo al dueño de la cuenta
        if ($u && $fallos['n'] === AUTH_MAX_FALLOS_CORREO) {
            correoAlertaBloqueo($u);
        }

        $restan = AUTH_MAX_FALLOS_CORREO - $fallos['n'];
        if ($restan <= 0) {
            return ['ok' => false, 'mensaje' => $generico . ' Cuenta bloqueada temporalmente por seguridad (15 minutos).'];
        }
        if ($restan <= 3) {
            return ['ok' => false, 'mensaje' => $generico . ' Te quedan ' . $restan . ' intento(s).'];
        }
        return ['ok' => false, 'mensaje' => $generico];
    }

    // 3) Credenciales correctas
    authRegistrarIntento($db, 'login', $correo, true);
    $db->prepare("DELETE FROM login_intentos WHERE tipo = 'login' AND exito = 0 AND correo = :c")
       ->execute([':c' => $correo]);

    // Si el algoritmo de hash se actualizó en PHP, se renueva el hash guardado
    if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
        $db->prepare("UPDATE cuentas_acceso SET password_hash = :h WHERE id = :id")
           ->execute([':h' => password_hash($clave, PASSWORD_DEFAULT), ':id' => $u['id']]);
    }

    // Nueva sesión (evita fijación de sesión)
    iniciarSesionSegura();
    session_regenerate_id(true);
    $_SESSION['usuario_id']       = (int)$u['id'];
    $_SESSION['usuario_nombre']   = $u['nombre'];
    $_SESSION['usuario_correo']   = $u['correo'];
    $_SESSION['inicio_sesion']    = time();
    $_SESSION['ultima_actividad'] = time();
    $_SESSION['huella']           = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
    $_SESSION['csrf']             = bin2hex(random_bytes(32));

    $db->prepare("UPDATE cuentas_acceso SET ultimo_login = :f WHERE id = :id")
       ->execute([':f' => date('Y-m-d H:i:s'), ':id' => $u['id']]);

    // Notificación por correo (si falla, el acceso continúa pero se avisa)
    $envio = correoNotificarInicioSesion($u);
    if ($envio['ok']) {
        ponerFlash('success', 'Inicio de sesión correcto. Te enviamos una notificación a tu correo.');
    } else {
        ponerFlash('warning', 'Iniciaste sesión, pero no se pudo enviar la notificación por correo. Revisa la configuración SMTP.');
    }

    return ['ok' => true, 'mensaje' => ''];
}
