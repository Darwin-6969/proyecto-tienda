<?php
// eliminar.php
require_once 'config/conexion.php';
require_once 'includes/funciones.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    eliminarProducto($conexion, $id);
}

header("Location: index.php");
exit();
?>