<?php
// login.php  ->  Inicio de sesión (correo + contraseña). Al entrar se envía una notificación por correo.
require_once 'includes/auth.php';
require_once 'config/conexion.php';

iniciarSesionSegura();
enviarCabecerasSeguridad();

// Si ya tiene una sesión válida, va directo a la página principal
if (sesionActiva()) {
    header('Location: index.php');
    exit;
}

$error  = '';
$correo = '';
$aviso  = null; // [tipo, texto]

try {
    authAsegurarTablas($conexion);
} catch (PDOException $e) {
    authLogError('login:tablas', $e);
    $error = 'No se pudo preparar la base de datos de usuarios. Verifica la conexión y los permisos de MySQL.';
}

if ($error === '' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!verificarCsrf(postTexto('csrf'))) {
        $error = 'El formulario expiró. Vuelve a intentarlo.';
    } else {
        $correo = normalizarCorreo(postTexto('correo'));
        $clave  = postTexto('clave');
        try {
            $resultado = authIntentarLogin($conexion, $correo, $clave);
            if ($resultado['ok']) {
                header('Location: index.php');
                exit;
            }
            $error = $resultado['mensaje'];
        } catch (PDOException $e) {
            authLogError('login:interno', $e);
            $error = 'Ocurrió un error interno. Inténtalo de nuevo en unos minutos.';
        }
    }
}

// Mensajes informativos (solo valores permitidos)
$motivo = isset($_GET['motivo']) && is_string($_GET['motivo']) ? $_GET['motivo'] : '';
if ($motivo === 'expirada') {
    $aviso = ['warning', 'Tu sesión expiró. Inicia sesión de nuevo.'];
} elseif ($motivo === 'salio') {
    $aviso = ['success', 'Cerraste sesión correctamente.'];
}
$flash = tomarFlash();
if ($flash) {
    $aviso = [$flash['tipo'], $flash['texto']];
}
$claseAviso = ['success' => 'alert-success', 'warning' => 'alert-warning', 'error' => 'alert-danger'];
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Azteca Tech | Iniciar sesión</title>
    <link rel="icon" type="image/png" href="img/logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="css/auth.css">
</head>

<body class="auth-body">
    <main class="auth-wrap">

        <section class="auth-hero d-none d-lg-flex">
            <img src="img/logo.png" alt="Azteca Tech" class="auth-hero-logo">
            <h1>Bienvenido a Azteca Tech</h1>
            <p>Gestiona tu inventario de forma segura. Inicia sesión para continuar.</p>
            <ul class="auth-points">
                <li><i class="bi bi-envelope-check-fill"></i><span>Te avisamos por correo cada vez que alguien inicia sesión en tu cuenta.</span></li>
                <li><i class="bi bi-shield-lock-fill"></i><span>Contraseñas cifradas y bloqueo automático ante intentos sospechosos.</span></li>
                <li><i class="bi bi-clock-history"></i><span>Tu sesión se cierra sola tras 30 minutos de inactividad.</span></li>
            </ul>
        </section>

        <section class="auth-card">
            <h2>Iniciar sesión</h2>
            <p class="auth-sub">Ingresa con tu correo y tu contraseña.</p>

            <?php if ($aviso): ?>
                <div class="alert <?php echo escapar($claseAviso[$aviso[0]] ?? 'alert-info'); ?> auth-alert" role="alert">
                    <?php echo escapar($aviso[1]); ?>
                </div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger auth-alert" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i><?php echo escapar($error); ?>
                </div>
            <?php endif; ?>

            <form method="post" action="login.php" id="formLogin" novalidate>
                <?php echo csrfInput(); ?>

                <div class="mb-3">
                    <label for="correo" class="form-label">Correo electrónico</label>
                    <div class="input-icon">
                        <i class="bi bi-envelope lead-icon"></i>
                        <input type="email" class="form-control" id="correo" name="correo" maxlength="190"
                            value="<?php echo escapar($correo); ?>" placeholder="tucorreo@ejemplo.com"
                            autocomplete="email" required autofocus>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="clave" class="form-label">Contraseña</label>
                    <div class="input-icon">
                        <i class="bi bi-lock lead-icon"></i>
                        <input type="password" class="form-control has-toggle" id="clave" name="clave" maxlength="1024"
                            placeholder="Tu contraseña" autocomplete="current-password" required>
                        <button type="button" class="toggle-pass" id="btnVerClave" aria-label="Mostrar u ocultar contraseña">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-auth" id="btnEntrar">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Entrar
                </button>
            </form>

            <p class="auth-alt">¿No tienes cuenta? <a href="registro.php">Crear una cuenta</a></p>

            <div class="auth-note">
                <i class="bi bi-info-circle-fill"></i>
                <span>Por seguridad, enviaremos un correo a tu cuenta cada vez que se inicie sesión.</span>
            </div>
        </section>
    </main>

    <script>
        (function() {
            var form = document.getElementById('formLogin');
            var boton = document.getElementById('btnEntrar');
            var clave = document.getElementById('clave');
            var ver = document.getElementById('btnVerClave');

            ver.addEventListener('click', function() {
                var visible = clave.type === 'text';
                clave.type = visible ? 'password' : 'text';
                ver.firstElementChild.className = visible ? 'bi bi-eye' : 'bi bi-eye-slash';
            });

            form.addEventListener('submit', function(e) {
                var correo = document.getElementById('correo');
                if (!correo.value.trim() || !clave.value) {
                    e.preventDefault();
                    (correo.value.trim() ? clave : correo).focus();
                    return;
                }
                boton.disabled = true;
                boton.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Verificando...';
            });

            // Si el usuario vuelve con el botón "atrás", se restablece el botón
            window.addEventListener('pageshow', function(ev) {
                if (ev.persisted) {
                    boton.disabled = false;
                    boton.innerHTML = '<i class="bi bi-box-arrow-in-right me-1"></i> Entrar';
                }
            });
        })();
    </script>
</body>

</html>
