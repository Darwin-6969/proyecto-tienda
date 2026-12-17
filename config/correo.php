<?php
// config/correo.php
// ---------------------------------------------------------------------
// CONFIGURACIÓN DEL CORREO (SMTP con PHPMailer)
//
// ⚠ Este archivo contiene una contraseña: NO lo subas a un repositorio público.
//
// ► Gmail (recomendado):
//   1. Activa la verificación en 2 pasos en tu cuenta de Google.
//   2. Entra a https://myaccount.google.com/apppasswords y crea una
//      "contraseña de aplicación" (16 letras). Ésa va en 'clave' (NO tu clave normal).
//   3. En 'usuario' y 'remitente' pon tu correo de Gmail.
//
// ► Otros proveedores:
//   Outlook/Hotmail: host 'smtp-mail.outlook.com', puerto 587, cifrado 'tls'
//   Mailtrap (pruebas): host 'sandbox.smtp.mailtrap.io', puerto 2525, cifrado 'tls'
// ---------------------------------------------------------------------
return [
    'habilitado'       => true,
    'host'             => 'smtp.gmail.com',
    'puerto'           => 465,                 // 587 con 'tls'  |  465 con 'ssl'
    'cifrado'          => 'ssl',               // 'tls' (STARTTLS) o 'ssl' (SMTPS)
    'usuario'          => 'jkl152497@gmail.com',
    'clave'            => 'gdwg wkuo xdxj bnao',
    'remitente'        => 'jkl152497@gmail.com',
    'remitente_nombre' => 'Azteca Tech - Seguridad',

    // Déjalo en true. Solo ponlo en false en TU PC de pruebas si aparece el error
    // "certificate verify failed" (algunos XAMPP en Windows no traen certificados).
    'verificar_ssl'    => true,

    // true = escribe la conversación SMTP en el log de errores de PHP (para depurar)
    'depurar'          => false,
];
