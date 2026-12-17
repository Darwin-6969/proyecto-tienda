<?php
// ajax_productos.php
require_once 'includes/auth.php';
requerirLoginAjax();
verificarCsrfAjax();

header('Content-Type: application/json; charset=utf-8');

require_once 'config/conexion.php';
require_once 'includes/funciones.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'mensaje' => 'Método no permitido.']);
    exit;
}

$accion = $_POST['accion'] ?? '';

try {
    switch ($accion) {
        case 'listar':
            $productos = obtenerProductos($conexion);
            echo json_encode(['ok' => true, 'data' => $productos]);
            break;

        case 'obtener':
            $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
            if ($id <= 0) {
                echo json_encode(['ok' => false, 'mensaje' => 'ID inválido.']);
                exit;
            }
            $producto = obtenerProductoDetallePorId($conexion, $id);
            if (!$producto) {
                echo json_encode(['ok' => false, 'mensaje' => 'Producto no encontrado.']);
                exit;
            }
            echo json_encode(['ok' => true, 'data' => $producto]);
            break;

        case 'crear':
            if (empty(trim($_POST['codigo_barras'] ?? '')) || empty(trim($_POST['nombre'] ?? ''))) {
                echo json_encode(['ok' => false, 'mensaje' => 'Código de barras y nombre son obligatorios.']);
                exit;
            }
            $res = insertarProducto($conexion, $_POST, $_FILES);
            echo json_encode($res);
            break;

        case 'editar':
            $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
            if ($id <= 0 || empty(trim($_POST['codigo_barras'] ?? '')) || empty(trim($_POST['nombre'] ?? ''))) {
                echo json_encode(['ok' => false, 'mensaje' => 'Datos incompletos para actualizar.']);
                exit;
            }
            $res = actualizarProducto($conexion, $_POST, $_FILES);
            echo json_encode($res);
            break;

        case 'eliminar':
            $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
            if ($id <= 0) {
                echo json_encode(['ok' => false, 'mensaje' => 'ID inválido para eliminar.']);
                exit;
            }
            $res = eliminarProducto($conexion, $id);
            echo json_encode($res);
            break;

        default:
            echo json_encode(['ok' => false, 'mensaje' => 'Acción no reconocida.']);
            break;
    }
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        echo json_encode(['ok' => false, 'mensaje' => 'El código de barras ya existe o hay un conflicto de integridad.']);
    } else {
        echo json_encode(['ok' => false, 'mensaje' => 'Error en la base de datos.']);
    }
}