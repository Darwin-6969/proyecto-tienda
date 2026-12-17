<?php
// includes/correo.php
// Envío de correos con PHPMailer por SMTP: notificación de inicio de sesión y alerta de bloqueo.

function correoH($texto) {
    return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
}

// Registra errores de envío en logs/correo_errores.log (nunca incluye contraseñas)
function correoLog($mensaje) {
    $dir = __DIR__ . '/../logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $linea = date('Y-m-d H:i:s') . ' ' . str_replace(["\r", "\n"], ' ', (string)$mensaje) . PHP_EOL;
    @file_put_contents($dir . '/correo_errores.log', $linea, FILE_APPEND | LOCK_EX);
}

function correoConfig() {
    $defecto = [
        'habilitado'       => true,
        'host'             => 'smtp.gmail.com',
        'puerto'           => 587,
        'cifrado'          => 'tls',
        'usuario'          => '',
        'clave'            => '',
        'remitente'        => '',
        'remitente_nombre' => 'Azteca Tech - Seguridad',
        'verificar_ssl'    => true,
        'depurar'          => false,
    ];
    $archivo = __DIR__ . '/../config/correo.php';
    if (is_file($archivo)) {
        $cfg = require $archivo;
        if (is_array($cfg)) {
            $defecto = array_merge($defecto, $cfg);
        }
    }
    return $defecto;
}

// Carga PHPMailer: primero por Composer, si no desde libs/PHPMailer/src
function correoCargarLibreria() {
    $clase = '\\PHPMailer\\PHPMailer\\PHPMailer';

    $autoload = __DIR__ . '/../vendor/autoload.php';
    if (is_file($autoload)) {
        require_once $autoload;
    }
    if (class_exists($clase)) return true;

    $manual = __DIR__ . '/../libs/PHPMailer/src/';
    if (is_file($manual . 'PHPMailer.php') && is_file($manual . 'SMTP.php') && is_file($manual . 'Exception.php')) {
        require_once $manual . 'Exception.php';
        require_once $manual . 'PHPMailer.php';
        require_once $manual . 'SMTP.php';
    }
    return class_exists($clase);
}

// Envía un correo. Devuelve ['ok' => bool, 'error' => string]
function correoEnviar($para, $nombrePara, $asunto, $html, $texto) {
    $cfg = correoConfig();

    if (empty($cfg['habilitado'])) {
        return ['ok' => false, 'error' => 'Envío de correos deshabilitado en config/correo.php.'];
    }

    $usuario = trim((string)$cfg['usuario']);
    $clave   = (string)$cfg['clave'];
    // Las contraseñas de aplicación de Gmail se muestran con espacios (abcd efgh ijkl mnop): se quitan
    if (stripos((string)$cfg['host'], 'gmail') !== false) {
        $clave = preg_replace('/\s+/', '', $clave);
    }
    if ($usuario === '' || $clave === '' || $usuario === 'tu_correo@gmail.com' || $clave === 'tu_clave_de_aplicacion') {
        correoLog('SMTP sin configurar: edita config/correo.php con tu usuario y contraseña de aplicación.');
        return ['ok' => false, 'error' => 'SMTP sin configurar.'];
    }

    if (!correoCargarLibreria()) {
        correoLog('No se encontró PHPMailer. Ejecuta "composer require phpmailer/phpmailer" o copia la carpeta src en libs/PHPMailer/src/.');
        return ['ok' => false, 'error' => 'PHPMailer no está instalado.'];
    }

    try {
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = (string)$cfg['host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $usuario;
        $mail->Password   = $clave;
        $mail->Port       = (int)$cfg['puerto'];
        $mail->SMTPSecure = ($cfg['cifrado'] === 'ssl')
            ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
            : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Timeout    = 10;
        $mail->CharSet    = 'UTF-8';

        if (empty($cfg['verificar_ssl'])) {
            $mail->SMTPOptions = ['ssl' => [
                'verify_peer'       => false,
                'verify_peer_name'  => false,
                'allow_self_signed' => true,
            ]];
        }
        if (!empty($cfg['depurar'])) {
            $mail->SMTPDebug   = 2;
            $mail->Debugoutput = 'error_log';
        }

        $remitente = trim((string)$cfg['remitente']) !== '' ? trim((string)$cfg['remitente']) : $usuario;
        $mail->setFrom($remitente, (string)$cfg['remitente_nombre']);
        $mail->addAddress($para, (string)$nombrePara);

        $mail->isHTML(true);
        $mail->Subject = $asunto;
        $mail->Body    = $html;
        $mail->AltBody = $texto;

        $mail->send();
        return ['ok' => true, 'error' => ''];
    } catch (\Throwable $e) {
        correoLog('Error al enviar a ' . $para . ': ' . $e->getMessage());
        return ['ok' => false, 'error' => 'No se pudo enviar el correo.'];
    }
}

// "Chrome en Windows", "Safari en iOS", etc.
function correoDescribirNavegador($ua) {
    $ua = (string)$ua;
    $nav = 'Navegador desconocido';
    if (preg_match('/Edg(e|A|iOS)?\//', $ua))        $nav = 'Microsoft Edge';
    elseif (preg_match('/OPR\/|Opera/', $ua))         $nav = 'Opera';
    elseif (preg_match('/Firefox\/|FxiOS\//', $ua))   $nav = 'Firefox';
    elseif (preg_match('/Chrome\/|CriOS\//', $ua))    $nav = 'Chrome';
    elseif (preg_match('/Safari\//', $ua))            $nav = 'Safari';

    $so = 'sistema desconocido';
    if (preg_match('/Windows/i', $ua))                      $so = 'Windows';
    elseif (preg_match('/Android/i', $ua))                  $so = 'Android';
    elseif (preg_match('/iPhone|iPad|iPod/i', $ua))         $so = 'iOS';
    elseif (preg_match('/Macintosh|Mac OS X/i', $ua))       $so = 'macOS';
    elseif (preg_match('/Linux/i', $ua))                    $so = 'Linux';

    return $nav . ' en ' . $so;
}

function correoDescribirIp($ip) {
    if ($ip === '127.0.0.1' || $ip === '::1') {
        return $ip . ' (este mismo equipo)';
    }
    return $ip;
}

function correoPlantilla($titulo, $contenido) {
    return '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"></head>'
        . '<body style="margin:0;padding:0;background:#f4f6fb;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6fb;padding:24px 0;"><tr><td align="center">'
        . '<table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e5e9f2;">'
        . '<tr><td style="background:#1f3fbf;background-image:linear-gradient(135deg,#1f3fbf,#8e4fd0);padding:22px 28px;color:#ffffff;font-size:20px;font-weight:bold;">Azteca Tech</td></tr>'
        . '<tr><td style="padding:28px;">'
        . '<h2 style="margin:0 0 14px;font-size:20px;color:#0f172a;">' . correoH($titulo) . '</h2>'
        . $contenido
        . '</td></tr>'
        . '<tr><td style="padding:16px 28px;background:#fafbff;color:#64748b;font-size:12px;">'
        . 'Este es un mensaje automático de seguridad. Por favor no respondas a este correo.</td></tr>'
        . '</table></td></tr></table></body></html>';
}

function correoFilaDato($etiqueta, $valor) {
    return '<tr>'
        . '<td style="padding:8px 12px;background:#f8faff;border:1px solid #e5e9f2;font-size:13px;color:#64748b;width:38%;">' . correoH($etiqueta) . '</td>'
        . '<td style="padding:8px 12px;border:1px solid #e5e9f2;font-size:14px;font-weight:bold;">' . correoH($valor) . '</td>'
        . '</tr>';
}

// Correo "Nuevo inicio de sesión" (se envía cada vez que alguien entra a la cuenta)
function correoNotificarInicioSesion($usuario) {
    $ip     = correoDescribirIp(ipCliente());
    $equipo = correoDescribirNavegador($_SERVER['HTTP_USER_AGENT'] ?? '');
    $fecha  = date('d/m/Y H:i:s') . ' (UTC' . date('P') . ')';
    $nombre = (string)$usuario['nombre'];

    $contenido =
        '<p style="margin:0 0 14px;font-size:15px;line-height:1.5;">Hola <strong>' . correoH($nombre) . '</strong>, '
        . 'se inició sesión en tu cuenta de Azteca Tech.</p>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:0 0 18px;">'
        . correoFilaDato('Fecha y hora', $fecha)
        . correoFilaDato('Dirección IP', $ip)
        . correoFilaDato('Dispositivo', $equipo)
        . '</table>'
        . '<p style="margin:0 0 8px;font-size:14px;line-height:1.5;">Si fuiste tú, no tienes que hacer nada.</p>'
        . '<p style="margin:0;font-size:14px;line-height:1.5;color:#b91c1c;"><strong>Si no reconoces este acceso</strong>, '
        . 'avisa de inmediato al administrador del sistema para proteger tu cuenta.</p>';

    $texto = "Hola $nombre,\n\nSe inició sesión en tu cuenta de Azteca Tech.\n\n"
        . "Fecha y hora: $fecha\nDirección IP: $ip\nDispositivo: $equipo\n\n"
        . "Si fuiste tú, no tienes que hacer nada.\n"
        . "Si no reconoces este acceso, avisa de inmediato al administrador del sistema.\n";

    return correoEnviar(
        (string)$usuario['correo'],
        $nombre,
        'Nuevo inicio de sesión en Azteca Tech',
        correoPlantilla('Nuevo inicio de sesión', $contenido),
        $texto
    );
}

// Correo de alerta cuando la cuenta se bloquea por intentos fallidos
function correoAlertaBloqueo($usuario) {
    $ip     = correoDescribirIp(ipCliente());
    $equipo = correoDescribirNavegador($_SERVER['HTTP_USER_AGENT'] ?? '');
    $fecha  = date('d/m/Y H:i:s') . ' (UTC' . date('P') . ')';
    $nombre = (string)$usuario['nombre'];
    $max    = (int)AUTH_MAX_FALLOS_CORREO;
    $min    = (int)(AUTH_VENTANA_SEG / 60);

    $contenido =
        '<p style="margin:0 0 14px;font-size:15px;line-height:1.5;">Hola <strong>' . correoH($nombre) . '</strong>, '
        . 'detectamos <strong>' . $max . ' intentos fallidos</strong> de inicio de sesión en tu cuenta. '
        . 'Por seguridad, el acceso quedó bloqueado temporalmente durante ' . $min . ' minutos.</p>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:0 0 18px;">'
        . correoFilaDato('Fecha y hora', $fecha)
        . correoFilaDato('Dirección IP', $ip)
        . correoFilaDato('Dispositivo', $equipo)
        . '</table>'
        . '<p style="margin:0;font-size:14px;line-height:1.5;color:#b91c1c;"><strong>Si no fuiste tú</strong>, '
        . 'alguien podría estar intentando adivinar tu contraseña. Avisa al administrador del sistema.</p>';

    $texto = "Hola $nombre,\n\nDetectamos $max intentos fallidos de inicio de sesión en tu cuenta de Azteca Tech. "
        . "El acceso quedó bloqueado temporalmente durante $min minutos.\n\n"
        . "Fecha y hora: $fecha\nDirección IP: $ip\nDispositivo: $equipo\n\n"
        . "Si no fuiste tú, avisa al administrador del sistema.\n";

    return correoEnviar(
        (string)$usuario['correo'],
        $nombre,
        'Alerta de seguridad: intentos fallidos en tu cuenta',
        correoPlantilla('Alerta de seguridad', $contenido),
        $texto
    );
}
