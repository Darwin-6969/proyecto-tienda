<?php
// logout.php  ->  Cierra la sesión (solo por POST con token CSRF, para evitar cierres forzados desde otros sitios)
require_once 'includes/auth.php';

iniciarSesionSegura();
enviarCabecerasSeguridad();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && verificarCsrf(postTexto('csrf'))) {
    destruirSesion();
    header('Location: login.php?motivo=salio');
    exit;
}

header('Location: index.php');
exit;
