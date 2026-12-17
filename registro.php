<?php
// registro.php  ->  Crear una cuenta nueva
require_once 'includes/auth.php';
require_once 'config/conexion.php';

iniciarSesionSegura();
enviarCabecerasSeguridad();

if (sesionActiva()) {
    header('Location: index.php');
    exit;
}

$errores = [];
$nombre  = '';
$correo  = '';

$tablasOk = true;
try {
    authAsegurarTablas($conexion);
} catch (PDOException $e) {
    authLogError('registro:tablas', $e);
    $tablasOk = false;
    $errores[] = 'No se pudo preparar la base de datos de usuarios. Verifica la conexión y los permisos de MySQL.';
}

if ($tablasOk && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!verificarCsrf(postTexto('csrf'))) {
        $errores[] = 'El formulario expiró. Vuelve a intentarlo.';
    } else {
        $nombre = preg_replace('/\s+/u', ' ', trim(postTexto('nombre')));
        $nombre = is_string($nombre) ? $nombre : '';
        $correo = normalizarCorreo(postTexto('correo'));
        $clave  = postTexto('clave');
        $clave2 = postTexto('clave2');

        // --- Validaciones ---
        $largoNombre = mb_strlen($nombre, 'UTF-8');
        if ($largoNombre < 2 || $largoNombre > 100) {
            $errores[] = 'El nombre debe tener entre 2 y 100 caracteres.';
        } elseif (preg_match('/[\x00-\x1F\x7F<>]/', $nombre)) {
            $errores[] = 'El nombre contiene caracteres no permitidos.';
        }

        if ($correo === '' || strlen($correo) > 190 || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $errores[] = 'Ingresa un correo electrónico válido.';
        }

        foreach (authValidarClave($clave) as $problema) {
            $errores[] = $problema;
        }
        if ($clave !== $clave2) {
            $errores[] = 'Las contraseñas no coinciden.';
        }

        // --- Límite de cuentas nuevas por IP ---
        try {
            if (empty($errores) && authRegistrosRecientesIp($conexion) >= AUTH_MAX_REGISTROS_HORA) {
                $errores[] = 'Se crearon demasiadas cuentas desde este equipo. Inténtalo más tarde.';
            }

            // --- Guardar ---
            if (empty($errores)) {
                try {
                    $st = $conexion->prepare("INSERT INTO cuentas_acceso (nombre, correo, password_hash, creado_en)
                                              VALUES (:n, :c, :h, :f)");
                    $st->execute([
                        ':n' => $nombre,
                        ':c' => $correo,
                        ':h' => password_hash($clave, PASSWORD_DEFAULT),
                        ':f' => date('Y-m-d H:i:s'),
                    ]);
                    authRegistrarIntento($conexion, 'registro', $correo, true);

                    ponerFlash('success', 'Cuenta creada correctamente. Ya puedes iniciar sesión.');
                    header('Location: login.php');
                    exit;
                } catch (PDOException $e) {
                    authRegistrarIntento($conexion, 'registro', $correo, false);
                    if ($e->getCode() !== '23000') {
                        authLogError('registro:insert', $e);
                    }
                    if ($e->getCode() === '23000') {
                        $errores[] = 'Ese correo ya está registrado. Intenta iniciar sesión.';
                    } else {
                        $errores[] = 'No se pudo crear la cuenta. Inténtalo de nuevo.';
                    }
                }
            }
        } catch (PDOException $e) {
            authLogError('registro:interno', $e);
            $errores[] = 'Ocurrió un error interno. Inténtalo de nuevo en unos minutos.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Azteca Tech | Crear cuenta</title>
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
            <h1>Crea tu cuenta</h1>
            <p>Regístrate para acceder al panel de inventario de Azteca Tech.</p>
            <ul class="auth-points">
                <li><i class="bi bi-person-check-fill"></i><span>Usa un correo real: ahí recibirás los avisos de seguridad.</span></li>
                <li><i class="bi bi-key-fill"></i><span>Tu contraseña se guarda cifrada; nadie puede leerla, ni siquiera el administrador.</span></li>
                <li><i class="bi bi-envelope-check-fill"></i><span>Cada inicio de sesión te llegará como notificación a tu correo.</span></li>
            </ul>
        </section>

        <section class="auth-card">
            <h2>Crear cuenta</h2>
            <p class="auth-sub">Completa los datos para registrarte.</p>

            <?php if (!empty($errores)): ?>
                <div class="alert alert-danger auth-alert" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i><strong>Revisa lo siguiente:</strong>
                    <ul class="mb-0 mt-1 ps-3">
                        <?php foreach ($errores as $err): ?>
                            <li><?php echo escapar($err); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="alert alert-danger auth-alert d-none" role="alert" id="errorCliente"></div>

            <form method="post" action="registro.php" id="formRegistro" novalidate>
                <?php echo csrfInput(); ?>

                <div class="mb-3">
                    <label for="nombre" class="form-label">Nombre completo</label>
                    <div class="input-icon">
                        <i class="bi bi-person lead-icon"></i>
                        <input type="text" class="form-control" id="nombre" name="nombre" maxlength="100"
                            value="<?php echo escapar($nombre); ?>" placeholder="Tu nombre" autocomplete="name" required autofocus>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="correo" class="form-label">Correo electrónico</label>
                    <div class="input-icon">
                        <i class="bi bi-envelope lead-icon"></i>
                        <input type="email" class="form-control" id="correo" name="correo" maxlength="190"
                            value="<?php echo escapar($correo); ?>" placeholder="tucorreo@ejemplo.com" autocomplete="email" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="clave" class="form-label">Contraseña</label>
                    <div class="input-icon">
                        <i class="bi bi-lock lead-icon"></i>
                        <input type="password" class="form-control has-toggle" id="clave" name="clave" maxlength="72"
                            placeholder="Crea una contraseña segura" autocomplete="new-password" required>
                        <button type="button" class="toggle-pass" id="btnVerClave" aria-label="Mostrar u ocultar contraseña">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    <ul class="pass-reqs" id="reqs">
                        <li data-req="largo"><i class="bi bi-circle"></i> 8 caracteres o más</li>
                        <li data-req="minus"><i class="bi bi-circle"></i> Una minúscula</li>
                        <li data-req="mayus"><i class="bi bi-circle"></i> Una mayúscula</li>
                        <li data-req="num"><i class="bi bi-circle"></i> Un número</li>
                    </ul>
                </div>

                <div class="mb-4">
                    <label for="clave2" class="form-label">Confirmar contraseña</label>
                    <div class="input-icon">
                        <i class="bi bi-lock-fill lead-icon"></i>
                        <input type="password" class="form-control" id="clave2" name="clave2" maxlength="72"
                            placeholder="Repite la contraseña" autocomplete="new-password" required>
                    </div>
                    <div class="small mt-1" id="msgCoincide" style="min-height:1.1em;"></div>
                </div>

                <button type="submit" class="btn btn-auth" id="btnCrear">
                    <i class="bi bi-person-plus-fill me-1"></i> Crear cuenta
                </button>
            </form>

            <p class="auth-alt">¿Ya tienes cuenta? <a href="login.php">Iniciar sesión</a></p>
        </section>
    </main>

    <script>
        (function() {
            var form = document.getElementById('formRegistro');
            var boton = document.getElementById('btnCrear');
            var clave = document.getElementById('clave');
            var clave2 = document.getElementById('clave2');
            var ver = document.getElementById('btnVerClave');
            var msg = document.getElementById('msgCoincide');

            function cumple(req, v) {
                if (req === 'largo') return v.length >= 8;
                if (req === 'minus') return /[a-z]/.test(v);
                if (req === 'mayus') return /[A-Z]/.test(v);
                if (req === 'num') return /[0-9]/.test(v);
                return false;
            }

            function revisar() {
                var v = clave.value;
                var items = document.querySelectorAll('#reqs li');
                for (var i = 0; i < items.length; i++) {
                    var ok = cumple(items[i].getAttribute('data-req'), v);
                    items[i].className = ok ? 'ok' : '';
                    items[i].firstElementChild.className = ok ? 'bi bi-check-circle-fill' : 'bi bi-circle';
                }
                if (clave2.value === '') {
                    msg.textContent = '';
                } else if (clave2.value === v) {
                    msg.textContent = 'Las contraseñas coinciden.';
                    msg.style.color = '#15803d';
                } else {
                    msg.textContent = 'Las contraseñas no coinciden.';
                    msg.style.color = '#b91c1c';
                }
            }

            clave.addEventListener('input', revisar);
            clave2.addEventListener('input', revisar);

            ver.addEventListener('click', function() {
                var visible = clave.type === 'text';
                clave.type = visible ? 'password' : 'text';
                clave2.type = clave.type;
                ver.firstElementChild.className = visible ? 'bi bi-eye' : 'bi bi-eye-slash';
            });

            form.addEventListener('submit', function(e) {
                var problemas = [];
                if (document.getElementById('nombre').value.trim().length < 2) problemas.push('Escribe tu nombre completo.');
                if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(document.getElementById('correo').value.trim())) problemas.push('Ingresa un correo electrónico válido.');
                var okTodo = ['largo', 'minus', 'mayus', 'num'].every(function(r) { return cumple(r, clave.value); });
                if (!okTodo) problemas.push('La contraseña debe tener 8 o más caracteres, una minúscula, una mayúscula y un número.');
                if (clave.value !== clave2.value) problemas.push('Las contraseñas no coinciden.');

                var caja = document.getElementById('errorCliente');
                if (problemas.length) {
                    e.preventDefault();
                    revisar();
                    caja.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-1"></i>' + problemas.join('<br>');
                    caja.classList.remove('d-none');
                    caja.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    return;
                }
                caja.classList.add('d-none');
                boton.disabled = true;
                boton.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Creando...';
            });

            window.addEventListener('pageshow', function(ev) {
                if (ev.persisted) {
                    boton.disabled = false;
                    boton.innerHTML = '<i class="bi bi-person-plus-fill me-1"></i> Crear cuenta';
                }
            });

            revisar();
        })();
    </script>
</body>

</html>
