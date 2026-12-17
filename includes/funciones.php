<?php
// includes/funciones.php

// Obtener todos los productos con sus relaciones
function obtenerProductos($conexion) {
    $sql = "SELECT p.*, c.nombre AS categoria, m.nombre AS marca 
            FROM productos p
            INNER JOIN categorias c ON p.categoria_id = c.id
            INNER JOIN marcas m ON p.marca_id = m.id
            ORDER BY p.id DESC";
    $stmt = $conexion->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Obtener detalle completo de un producto por ID (con nombres de categoría y marca)
function obtenerProductoDetallePorId($conexion, $id) {
    $sql = "SELECT p.*, c.nombre AS categoria, m.nombre AS marca 
            FROM productos p
            INNER JOIN categorias c ON p.categoria_id = c.id
            INNER JOIN marcas m ON p.marca_id = m.id
            WHERE p.id = :id";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Obtener un producto por su ID
function obtenerProductoPorId($conexion, $id) {
    $sql = "SELECT * FROM productos WHERE id = :id";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();    
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Listar categorías
function obtenerCategorias($conexion) {
    $stmt = $conexion->query("SELECT * FROM categorias ORDER BY nombre ASC");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Listar marcas
function obtenerMarcas($conexion) {
    $stmt = $conexion->query("SELECT * FROM marcas ORDER BY nombre ASC");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Subir imagen validando extensión y carpeta destino
function subirImagenProducto($file, $carpetaDestino = __DIR__ . '/../img/') {
    if (!isset($file['imagen']) || $file['imagen']['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => true, 'nombre' => 'default.png'];
    }

    $ext = strtolower(pathinfo($file['imagen']['name'], PATHINFO_EXTENSION));
    $permitidas = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    if (!in_array($ext, $permitidas, true)) {
        return ['ok' => false, 'error' => 'Formato de imagen no permitido (usa JPG, PNG, WEBP o GIF).'];
    }

    $nombreImagen = uniqid('prod_', true) . '.' . $ext;
    $rutaDestino = rtrim($carpetaDestino, '/\\') . DIRECTORY_SEPARATOR . $nombreImagen;

    if (!move_uploaded_file($file['imagen']['tmp_name'], $rutaDestino)) {
        return ['ok' => false, 'error' => 'No se pudo guardar la imagen en la carpeta img/.'];
    }

    return ['ok' => true, 'nombre' => $nombreImagen];
}

// Borrar imagen de forma segura sin tocar default.png ni vacíos
function eliminarArchivoImagen($nombreImagen, $carpetaDestino = __DIR__ . '/../img/') {
    $nombreLimpio = basename((string)$nombreImagen);
    if ($nombreLimpio === '' || $nombreLimpio === 'default.png') {
        return;
    }
    $ruta = rtrim($carpetaDestino, '/\\') . DIRECTORY_SEPARATOR . $nombreLimpio;
    if (is_file($ruta)) {
        @unlink($ruta);
    }
}

// Insertar nuevo producto
function insertarProducto($conexion, $post, $file) {
    $subida = subirImagenProducto($file);
    if (!$subida['ok']) {
        return ['ok' => false, 'mensaje' => $subida['error']];
    }

    $fechaElab = !empty($post['fecha_elab']) ? $post['fecha_elab'] : null;
    $stockMinimo = isset($post['stock_minimo']) && $post['stock_minimo'] !== '' ? (int)$post['stock_minimo'] : 5;
    $pagaIva = isset($post['paga_iva']) ? (int)$post['paga_iva'] : 1;
    $estadoPermitido = ['activo', 'inagotable', 'suspendido'];
    $estado = (isset($post['estado']) && in_array($post['estado'], $estadoPermitido, true)) ? $post['estado'] : 'activo';

    $sql = "INSERT INTO productos (
                codigo_barras, nombre, descripcion, precio_compra, precio_venta,
                stock, stock_minimo, fecha_elab, paga_iva, categoria_id, marca_id, imagen, estado
            ) VALUES (
                :codigo_barras, :nombre, :descripcion, :precio_compra, :precio_venta,
                :stock, :stock_minimo, :fecha_elab, :paga_iva, :categoria_id, :marca_id, :imagen, :estado
            )";

    $stmt = $conexion->prepare($sql);
    $stmt->bindValue(':codigo_barras', trim($post['codigo_barras']));
    $stmt->bindValue(':nombre', trim($post['nombre']));
    $stmt->bindValue(':descripcion', trim($post['descripcion'] ?? ''));
    $stmt->bindValue(':precio_compra', $post['precio_compra']);
    $stmt->bindValue(':precio_venta', $post['precio_venta']);
    $stmt->bindValue(':stock', (int)$post['stock'], PDO::PARAM_INT);
    $stmt->bindValue(':stock_minimo', $stockMinimo, PDO::PARAM_INT);
    $stmt->bindValue(':fecha_elab', $fechaElab);
    $stmt->bindValue(':paga_iva', $pagaIva, PDO::PARAM_INT);
    $stmt->bindValue(':categoria_id', (int)$post['categoria_id'], PDO::PARAM_INT);
    $stmt->bindValue(':marca_id', (int)$post['marca_id'], PDO::PARAM_INT);
    $stmt->bindValue(':imagen', $subida['nombre']);
    $stmt->bindValue(':estado', $estado);

    $ok = $stmt->execute();
    if (!$ok && $subida['nombre'] !== 'default.png') {
        eliminarArchivoImagen($subida['nombre']);
    }

    return [
        'ok' => $ok,
        'mensaje' => $ok ? 'Producto registrado correctamente.' : 'No se pudo registrar el producto.'
    ];
}

// Actualizar producto
function actualizarProducto($conexion, $post, $file) {
    $id = isset($post['id']) ? (int)$post['id'] : 0;
    $actual = obtenerProductoPorId($conexion, $id);
    if (!$actual) {
        return ['ok' => false, 'mensaje' => 'El producto no existe.'];
    }

    $nombreImagen = !empty($actual['imagen']) ? $actual['imagen'] : 'default.png';
    $imagenAnterior = $nombreImagen;
    $subioNueva = false;

    if (isset($file['imagen']) && $file['imagen']['error'] === UPLOAD_ERR_OK) {
        $subida = subirImagenProducto($file);
        if (!$subida['ok']) {
            return ['ok' => false, 'mensaje' => $subida['error']];
        }
        $nombreImagen = $subida['nombre'];
        $subioNueva = true;
    }

    $fechaElab = !empty($post['fecha_elab']) ? $post['fecha_elab'] : null;
    $stockMinimo = isset($post['stock_minimo']) && $post['stock_minimo'] !== '' ? (int)$post['stock_minimo'] : 5;
    $pagaIva = isset($post['paga_iva']) ? (int)$post['paga_iva'] : 1;
    $estadoPermitido = ['activo', 'inagotable', 'suspendido'];
    $estado = (isset($post['estado']) && in_array($post['estado'], $estadoPermitido, true)) ? $post['estado'] : 'activo';

    $sql = "UPDATE productos SET 
                codigo_barras = :codigo_barras, 
                nombre = :nombre, 
                descripcion = :descripcion, 
                precio_compra = :precio_compra, 
                precio_venta = :precio_venta, 
                stock = :stock,
                stock_minimo = :stock_minimo,
                fecha_elab = :fecha_elab,
                paga_iva = :paga_iva,
                categoria_id = :categoria_id, 
                marca_id = :marca_id, 
                imagen = :imagen,
                estado = :estado
            WHERE id = :id";

    $stmt = $conexion->prepare($sql);
    $stmt->bindValue(':codigo_barras', trim($post['codigo_barras']));
    $stmt->bindValue(':nombre', trim($post['nombre']));
    $stmt->bindValue(':descripcion', trim($post['descripcion'] ?? ''));
    $stmt->bindValue(':precio_compra', $post['precio_compra']);
    $stmt->bindValue(':precio_venta', $post['precio_venta']);
    $stmt->bindValue(':stock', (int)$post['stock'], PDO::PARAM_INT);
    $stmt->bindValue(':stock_minimo', $stockMinimo, PDO::PARAM_INT);
    $stmt->bindValue(':fecha_elab', $fechaElab);
    $stmt->bindValue(':paga_iva', $pagaIva, PDO::PARAM_INT);
    $stmt->bindValue(':categoria_id', (int)$post['categoria_id'], PDO::PARAM_INT);
    $stmt->bindValue(':marca_id', (int)$post['marca_id'], PDO::PARAM_INT);
    $stmt->bindValue(':imagen', $nombreImagen);
    $stmt->bindValue(':estado', $estado);
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);

    $ok = $stmt->execute();

    if ($ok && $subioNueva) {
        eliminarArchivoImagen($imagenAnterior);
    } elseif (!$ok && $subioNueva) {
        eliminarArchivoImagen($nombreImagen);
    }

    return [
        'ok' => $ok,
        'mensaje' => $ok ? 'Producto actualizado correctamente.' : 'No se pudo actualizar el producto.'
    ];
}

// Eliminar producto
function eliminarProducto($conexion, $id) {
    $id = (int)$id;
    $prod = obtenerProductoPorId($conexion, $id);
    if (!$prod) {
        return ['ok' => false, 'mensaje' => 'Producto no encontrado.'];
    }

    try {
        $sql = "DELETE FROM productos WHERE id = :id";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $ok = $stmt->execute();

        if ($ok) {
            eliminarArchivoImagen($prod['imagen']);
            return ['ok' => true, 'mensaje' => 'Producto eliminado correctamente.'];
        }
        return ['ok' => false, 'mensaje' => 'No se pudo eliminar el producto.'];
    } catch (PDOException $e) {
        return ['ok' => false, 'mensaje' => 'No se puede eliminar el producto (puede estar asociado a otros registros).'];
    }
}

// Contar el total de productos para la paginación
function contarProductos($conexion) {
    $stmt = $conexion->query("SELECT COUNT(*) AS total FROM productos");
    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
    return (int)$resultado['total'];
}

// Obtener productos paginados
function obtenerProductosPaginados($conexion, $inicio, $porPagina) {
    $sql = "SELECT p.*, c.nombre AS categoria, m.nombre AS marca 
            FROM productos p
            INNER JOIN categorias c ON p.categoria_id = c.id
            INNER JOIN marcas m ON p.marca_id = m.id
            ORDER BY p.id DESC 
            LIMIT :inicio, :porPagina";

    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':inicio', $inicio, PDO::PARAM_INT);
    $stmt->bindParam(':porPagina', $porPagina, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Tasa de IVA usada en los reportes de precios (15% = 0.15). Cámbiala aquí si varía.
if (!defined('TASA_IVA')) {
    define('TASA_IVA', 0.15);
}

// Lista de precios: productos agrupados por categoría (A-Z) y ordenados por nombre.
// No incluye los productos 'suspendido'. Devuelve: ['CATEGORIA' => [producto, producto, ...], ...]
function obtenerListaPrecios($conexion) {
    $sql = "SELECT p.id, p.codigo_barras, p.nombre, p.precio_venta, p.paga_iva, p.estado,
                   c.nombre AS categoria, m.nombre AS marca
            FROM productos p
            INNER JOIN categorias c ON p.categoria_id = c.id
            INNER JOIN marcas m ON p.marca_id = m.id
            WHERE p.estado <> 'suspendido'
            ORDER BY c.nombre ASC, p.nombre ASC";
    $stmt = $conexion->prepare($sql);
    $stmt->execute();

    $grupos = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
        $grupos[$fila['categoria']][] = $fila;
    }
    return $grupos;
}
?>