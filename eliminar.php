<?php
// eliminar.php
// Ya no se usa desde la interfaz (la eliminación se hace por AJAX en ajax_productos.php).
// Se endurece: exige sesión y solo acepta POST con token CSRF (antes eliminaba con un simple enlace GET).
require_once 'includes/auth.php';
requerirLogin();
require_once 'config/conexion.php';
require_once 'includes/funciones.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && verificarCsrf(postTexto('csrf'))) {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    if ($id > 0) {
        eliminarProducto($conexion, $id);
    }
}

header('Location: index.php');
exit;
