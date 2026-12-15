<?php
// includes/importar_funciones.php
// Lógica del módulo "Importar datos": lectura del Excel, validación y guardado en la BD.

require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as XlDate;

const IMPORT_MAX_FILAS = 5000;
const IMPORT_MAX_BYTES = 5242880; // 5 MB
const IMPORT_ESTADOS   = ['activo', 'inagotable', 'suspendido'];

// ---------------------------------------------------------------
// Utilidades de texto / números / fechas
// ---------------------------------------------------------------

// "Código de barras *" -> "codigo_de_barras"
function importNormalizar($texto) {
    $t = mb_strtolower(trim((string)$texto), 'UTF-8');
    $t = strtr($t, [
        'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
    ]);
    $t = preg_replace('/[^a-z0-9]+/', '_', $t);
    return trim($t, '_');
}

// Nombres de columna aceptados (así el Excel de la empresa no tiene que ser idéntico a la plantilla)
function importAliasColumnas() {
    return [
        'codigo_barras' => ['codigo_barras', 'codigo_de_barras', 'codigo', 'cod', 'sku', 'barcode', 'ean', 'referencia'],
        'nombre'        => ['nombre', 'nombre_del_producto', 'producto', 'articulo', 'item'],
        'descripcion'   => ['descripcion', 'detalle', 'caracteristicas', 'especificaciones'],
        'categoria'     => ['categoria', 'linea', 'rubro', 'familia'],
        'marca'         => ['marca', 'fabricante', 'brand'],
        'precio_compra' => ['precio_compra', 'precio_de_compra', 'costo', 'costo_unitario', 'precio_costo'],
        'precio_venta'  => ['precio_venta', 'precio_de_venta', 'pvp', 'precio', 'precio_publico'],
        'stock'         => ['stock', 'existencias', 'cantidad', 'inventario', 'unidades'],
        'stock_minimo'  => ['stock_minimo', 'stock_min', 'minimo', 'existencia_minima'],
        'fecha_elab'    => ['fecha_elab', 'fecha_elaboracion', 'fecha_de_elaboracion', 'fecha'],
        'paga_iva'      => ['paga_iva', 'iva', 'grava_iva', 'aplica_iva'],
        'estado'        => ['estado', 'status'],
        'imagen'        => ['imagen', 'foto', 'archivo_imagen'],
    ];
}

// Convierte cualquier valor de celda en texto limpio
function importTexto($v) {
    if ($v === null) return '';
    if (is_bool($v)) return $v ? '1' : '0';
    if (is_float($v)) {
        if ($v == floor($v) && abs($v) < 1e15) return sprintf('%.0f', $v);
        return rtrim(rtrim(sprintf('%.6F', $v), '0'), '.');
    }
    return trim((string)$v);
}

// Convierte "$1,234.50", "1.234,50", "12,5", 12.5 ... en float. Devuelve null si está vacío; false si no es número.
function importNumero($v) {
    if ($v === null) return null;
    if (is_int($v) || is_float($v)) return (float)$v;
    $s = trim((string)$v);
    if ($s === '') return null;
    $s = preg_replace('/[\s$€]/u', '', $s);
    if ($s === '') return null;

    $tienePunto = strpos($s, '.') !== false;
    $tieneComa  = strpos($s, ',') !== false;
    if ($tienePunto && $tieneComa) {
        // El último separador es el decimal
        if (strrpos($s, ',') > strrpos($s, '.')) {
            $s = str_replace('.', '', $s);
            $s = str_replace(',', '.', $s);
        } else {
            $s = str_replace(',', '', $s);
        }
    } elseif ($tieneComa) {
        if (preg_match('/^\d{1,3}(,\d{3})+$/', $s)) {
            $s = str_replace(',', '', $s);   // 1,234 -> 1234
        } else {
            $s = str_replace(',', '.', $s);  // 12,5 -> 12.5
        }
    }
    return is_numeric($s) ? (float)$s : false;
}

// Devuelve 'Y-m-d', null (vacío) o false (no se entiende)
function importFecha($v) {
    if ($v === null || $v === '') return null;
    if (is_int($v) || is_float($v) || (is_string($v) && is_numeric(trim($v)))) {
        $n = (float)$v;
        if ($n > 20000 && $n < 90000) {
            return XlDate::excelToDateTimeObject($n)->format('Y-m-d');
        }
        return false;
    }
    $s = trim((string)$v);
    if ($s === '') return null;
    foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d', 'd.m.Y'] as $fmt) {
        $d = DateTime::createFromFormat('!' . $fmt, $s);
        $err = DateTime::getLastErrors();
        if ($d && (!$err || ($err['warning_count'] == 0 && $err['error_count'] == 0))) {
            return $d->format('Y-m-d');
        }
    }
    return false;
}

// ---------------------------------------------------------------
// Lectura del Excel
// ---------------------------------------------------------------

// Devuelve ['filas' => [ ['fila' => n, 'datos' => [campo => valor]] ... ], 'columnas_detectadas' => [...], 'hoja' => 'nombre']
function importLeerExcel($ruta) {
    $reader = IOFactory::createReaderForFile($ruta);
    $reader->setReadDataOnly(true);
    $libro = $reader->load($ruta);

    $hoja = $libro->getSheetByName('Productos');
    if ($hoja === null) {
        $hoja = $libro->getSheet(0);
    }
    $matriz = $hoja->toArray(null, true, false, false);
    $nombreHoja = $hoja->getTitle();
    $libro->disconnectWorksheets();
    unset($libro);

    $alias = importAliasColumnas();
    $mapa = [];          // índice de columna => campo
    $filaEncabezado = -1;

    $limite = min(count($matriz), 15);
    for ($i = 0; $i < $limite; $i++) {
        $candidato = [];
        foreach ($matriz[$i] as $col => $valor) {
            $norm = importNormalizar($valor);
            if ($norm === '') continue;
            foreach ($alias as $campo => $lista) {
                if (in_array($norm, $lista, true) && !in_array($campo, $candidato, true)) {
                    $candidato[$col] = $campo;
                    break;
                }
            }
        }
        if (in_array('codigo_barras', $candidato, true) && in_array('nombre', $candidato, true)) {
            $mapa = $candidato;
            $filaEncabezado = $i;
            break;
        }
    }

    if ($filaEncabezado < 0) {
        throw new RuntimeException('No se encontró la fila de encabezados. El Excel debe tener al menos las columnas "Código de barras" y "Nombre".');
    }

    $filas = [];
    for ($i = $filaEncabezado + 1; $i < count($matriz); $i++) {
        $registro = [];
        $vacia = true;
        foreach ($mapa as $col => $campo) {
            $valor = $matriz[$i][$col] ?? null;
            if ($valor !== null && trim((string)$valor) !== '') $vacia = false;
            $registro[$campo] = $valor;
        }
        if ($vacia) continue;
        $filas[] = ['fila' => $i + 1, 'datos' => $registro];
        if (count($filas) > IMPORT_MAX_FILAS) {
            throw new RuntimeException('El archivo supera el máximo de ' . IMPORT_MAX_FILAS . ' productos por importación. Divídelo en varios archivos.');
        }
    }

    return [
        'filas'               => $filas,
        'columnas_detectadas' => array_values($mapa),
        'hoja'                => $nombreHoja,
    ];
}

// ---------------------------------------------------------------
// Validación
// ---------------------------------------------------------------

function importMapaCatalogo(PDO $db, $tabla) {
    $mapa = [];
    foreach ($db->query("SELECT id, nombre FROM $tabla") as $r) {
        $mapa[importNormalizar($r['nombre'])] = (int)$r['id'];
    }
    return $mapa;
}

/**
 * Valida todas las filas contra la BD sin guardar nada.
 * $opts: duplicados = 'omitir'|'actualizar' ; crear_catalogos = bool
 */
function importAnalizar(PDO $db, array $lectura, array $opts) {
    $duplicados     = ($opts['duplicados'] ?? 'omitir') === 'actualizar' ? 'actualizar' : 'omitir';
    $crearCatalogos = !empty($opts['crear_catalogos']);

    $existentes = [];
    foreach ($db->query("SELECT id, codigo_barras FROM productos") as $r) {
        $existentes[(string)$r['codigo_barras']] = (int)$r['id'];
    }
    $categorias = importMapaCatalogo($db, 'categorias');
    $marcas     = importMapaCatalogo($db, 'marcas');

    $vistosEnArchivo = [];
    $resultado = [];
    $carpetaImg = __DIR__ . '/../img/';

    foreach ($lectura['filas'] as $f) {
        $d = $f['datos'];
        $codigo = importTexto($d['codigo_barras'] ?? null);

        // Fila de ejemplo de la plantilla: se ignora
        if (stripos($codigo, 'EJEMPLO') === 0) continue;

        $errores = [];
        $avisos  = [];

        $nombre = importTexto($d['nombre'] ?? null);
        $descripcion = importTexto($d['descripcion'] ?? null);
        $catTxt = importTexto($d['categoria'] ?? null);
        $marTxt = importTexto($d['marca'] ?? null);

        if ($codigo === '') $errores[] = 'Falta el código de barras.';
        if ($nombre === '') $errores[] = 'Falta el nombre.';
        if (mb_strlen($nombre, 'UTF-8') > 255) $errores[] = 'El nombre supera los 255 caracteres.';

        // Códigos repetidos dentro del mismo archivo
        if ($codigo !== '') {
            if (isset($vistosEnArchivo[$codigo])) {
                $errores[] = 'Código repetido (ya aparece en la fila ' . $vistosEnArchivo[$codigo] . ').';
            } else {
                $vistosEnArchivo[$codigo] = $f['fila'];
            }
        }

        // Categoría y marca
        $crearCategoria = false;
        $crearMarca = false;
        if ($catTxt === '') {
            $errores[] = 'Falta la categoría.';
        } elseif (!isset($categorias[importNormalizar($catTxt)])) {
            if ($crearCatalogos) { $crearCategoria = true; $avisos[] = 'Se creará la categoría "' . $catTxt . '".'; }
            else { $errores[] = 'La categoría "' . $catTxt . '" no existe.'; }
        }
        if ($marTxt === '') {
            $errores[] = 'Falta la marca.';
        } elseif (!isset($marcas[importNormalizar($marTxt)])) {
            if ($crearCatalogos) { $crearMarca = true; $avisos[] = 'Se creará la marca "' . $marTxt . '".'; }
            else { $errores[] = 'La marca "' . $marTxt . '" no existe.'; }
        }

        // Precios
        $precioVenta = importNumero($d['precio_venta'] ?? null);
        if ($precioVenta === null) { $errores[] = 'Falta el precio de venta.'; }
        elseif ($precioVenta === false || $precioVenta < 0) { $errores[] = 'Precio de venta inválido.'; $precioVenta = null; }

        $precioCompra = importNumero($d['precio_compra'] ?? null);
        if ($precioCompra === null) { $precioCompra = 0.0; $avisos[] = 'Sin precio de compra: se guardará en 0.'; }
        elseif ($precioCompra === false || $precioCompra < 0) { $errores[] = 'Precio de compra inválido.'; $precioCompra = null; }

        if ($precioVenta !== null && $precioCompra !== null && $precioVenta < $precioCompra) {
            $avisos[] = 'El precio de venta es menor al de compra.';
        }

        // Stock
        $stock = importNumero($d['stock'] ?? null);
        if ($stock === null) { $stock = 0; }
        elseif ($stock === false || $stock < 0 || $stock != floor($stock)) { $errores[] = 'Stock inválido (debe ser un entero ≥ 0).'; $stock = null; }
        else { $stock = (int)$stock; }

        $stockMin = importNumero($d['stock_minimo'] ?? null);
        if ($stockMin === null) { $stockMin = 5; }
        elseif ($stockMin === false || $stockMin < 0 || $stockMin != floor($stockMin)) { $errores[] = 'Stock mínimo inválido.'; $stockMin = null; }
        else { $stockMin = (int)$stockMin; }

        // Fecha
        $fecha = importFecha($d['fecha_elab'] ?? null);
        if ($fecha === false) { $avisos[] = 'Fecha de elaboración no reconocida: se dejó vacía.'; $fecha = null; }

        // IVA
        $ivaTxt = importNormalizar(importTexto($d['paga_iva'] ?? null));
        if ($ivaTxt === '') { $iva = 1; }
        elseif (in_array($ivaTxt, ['si', 's', '1', 'true', 'yes', 'y', 'x'], true)) { $iva = 1; }
        elseif (in_array($ivaTxt, ['no', 'n', '0', 'false'], true)) { $iva = 0; }
        else { $errores[] = 'Paga IVA debe ser Sí o No.'; $iva = null; }

        // Estado
        $estadoTxt = importNormalizar(importTexto($d['estado'] ?? null));
        if ($estadoTxt === '') { $estado = 'activo'; }
        elseif (in_array($estadoTxt, IMPORT_ESTADOS, true)) { $estado = $estadoTxt; }
        else { $errores[] = 'Estado inválido (usa activo, inagotable o suspendido).'; $estado = null; }

        // Imagen (opcional): nombre de un archivo que ya esté en la carpeta img/
        $imagen = null;
        $imgTxt = basename(importTexto($d['imagen'] ?? null));
        if ($imgTxt !== '') {
            if (is_file($carpetaImg . $imgTxt)) { $imagen = $imgTxt; }
            else { $avisos[] = 'La imagen "' . $imgTxt . '" no existe en la carpeta img/: se usará la imagen por defecto.'; }
        }

        // Acción final
        $accion = 'nuevo';
        $idExistente = null;
        if (empty($errores) && isset($existentes[$codigo])) {
            $idExistente = $existentes[$codigo];
            if ($duplicados === 'actualizar') {
                $accion = 'actualizar';
                $avisos[] = 'El producto ya existe: se actualizarán sus datos.';
            } else {
                $accion = 'omitir';
                $avisos[] = 'El producto ya existe: se omitirá.';
            }
        }
        if (!empty($errores)) $accion = 'error';

        $resultado[] = [
            'fila'      => $f['fila'],
            'codigo'    => $codigo,
            'nombre'    => $nombre,
            'categoria' => $catTxt,
            'marca'     => $marTxt,
            'precio_venta' => $precioVenta,
            'stock'     => $stock,
            'accion'    => $accion,
            'errores'   => $errores,
            'avisos'    => $avisos,
            // valores listos para guardar
            'valores'   => [
                'codigo_barras' => $codigo,
                'nombre'        => $nombre,
                'descripcion'   => $descripcion,
                'categoria'     => $catTxt,
                'marca'         => $marTxt,
                'precio_compra' => $precioCompra,
                'precio_venta'  => $precioVenta,
                'stock'         => $stock,
                'stock_minimo'  => $stockMin,
                'fecha_elab'    => $fecha,
                'paga_iva'      => $iva,
                'estado'        => $estado,
                'imagen'        => $imagen,
                'id_existente'  => $idExistente,
            ],
        ];
    }

    return $resultado;
}

// Resumen numérico para las tarjetas de la vista previa
function importResumen(array $analisis) {
    $r = ['total' => count($analisis), 'nuevo' => 0, 'actualizar' => 0, 'omitir' => 0, 'error' => 0, 'avisos' => 0];
    foreach ($analisis as $fila) {
        $r[$fila['accion']]++;
        if (!empty($fila['avisos']) && $fila['accion'] !== 'error') $r['avisos']++;
    }
    return $r;
}

// ---------------------------------------------------------------
// Guardado
// ---------------------------------------------------------------

function importObtenerOCrear(PDO $db, $tabla, $nombre, array &$cache) {
    $clave = importNormalizar($nombre);
    if (isset($cache[$clave])) return $cache[$clave];

    if ($tabla === 'categorias') {
        $stmt = $db->prepare("INSERT INTO categorias (nombre, descripcion) VALUES (:n, :d)");
        $stmt->execute([':n' => $nombre, ':d' => 'Creada desde importación']);
    } else {
        $stmt = $db->prepare("INSERT INTO marcas (nombre) VALUES (:n)");
        $stmt->execute([':n' => $nombre]);
    }
    $id = (int)$db->lastInsertId();
    $cache[$clave] = $id;
    return $id;
}

/**
 * Guarda en la BD las filas válidas (nuevo / actualizar). Todo dentro de una transacción.
 * Si una fila falla al guardar, se registra el error y se continúa con las demás.
 */
function importEjecutar(PDO $db, array $analisis) {
    $categorias = importMapaCatalogo($db, 'categorias');
    $marcas     = importMapaCatalogo($db, 'marcas');

    $res = ['insertados' => 0, 'actualizados' => 0, 'omitidos' => 0, 'con_error' => 0, 'errores' => []];

    $sqlInsert = "INSERT INTO productos (
                    codigo_barras, nombre, descripcion, precio_compra, precio_venta,
                    stock, stock_minimo, fecha_elab, paga_iva, categoria_id, marca_id, imagen, estado
                  ) VALUES (
                    :codigo_barras, :nombre, :descripcion, :precio_compra, :precio_venta,
                    :stock, :stock_minimo, :fecha_elab, :paga_iva, :categoria_id, :marca_id, :imagen, :estado
                  )";
    $sqlUpdate = "UPDATE productos SET
                    nombre = :nombre, descripcion = :descripcion, precio_compra = :precio_compra,
                    precio_venta = :precio_venta, stock = :stock, stock_minimo = :stock_minimo,
                    fecha_elab = :fecha_elab, paga_iva = :paga_iva, categoria_id = :categoria_id,
                    marca_id = :marca_id, imagen = COALESCE(:imagen, imagen), estado = :estado
                  WHERE id = :id";
    $stInsert = $db->prepare($sqlInsert);
    $stUpdate = $db->prepare($sqlUpdate);

    $db->beginTransaction();
    try {
        foreach ($analisis as $fila) {
            if ($fila['accion'] === 'error') { $res['con_error']++; continue; }
            if ($fila['accion'] === 'omitir') { $res['omitidos']++; continue; }

            $v = $fila['valores'];
            try {
                $categoriaId = importObtenerOCrear($db, 'categorias', $v['categoria'], $categorias);
                $marcaId     = importObtenerOCrear($db, 'marcas', $v['marca'], $marcas);

                $params = [
                    ':nombre'        => $v['nombre'],
                    ':descripcion'   => $v['descripcion'],
                    ':precio_compra' => $v['precio_compra'],
                    ':precio_venta'  => $v['precio_venta'],
                    ':stock'         => $v['stock'],
                    ':stock_minimo'  => $v['stock_minimo'],
                    ':fecha_elab'    => $v['fecha_elab'],
                    ':paga_iva'      => $v['paga_iva'],
                    ':categoria_id'  => $categoriaId,
                    ':marca_id'      => $marcaId,
                    ':estado'        => $v['estado'],
                ];

                if ($fila['accion'] === 'nuevo') {
                    $params[':codigo_barras'] = $v['codigo_barras'];
                    $params[':imagen'] = $v['imagen'] ?? 'default.png';
                    $stInsert->execute($params);
                    $res['insertados']++;
                } else {
                    $params[':id'] = $v['id_existente'];
                    $params[':imagen'] = $v['imagen']; // null = conservar la imagen actual
                    $stUpdate->execute($params);
                    $res['actualizados']++;
                }
            } catch (PDOException $e) {
                $res['con_error']++;
                $msg = $e->getCode() === '23000'
                    ? 'Conflicto de datos (código duplicado o referencia inválida).'
                    : 'No se pudo guardar en la base de datos.';
                $res['errores'][] = ['fila' => $fila['fila'], 'codigo' => $fila['codigo'], 'mensaje' => $msg];
            }
        }
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }

    return $res;
}

// Borra archivos temporales de importaciones antiguas (más de 1 hora)
function importLimpiarTemporales() {
    foreach (glob(sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'import_tienda_*') ?: [] as $f) {
        if (is_file($f) && filemtime($f) < time() - 3600) @unlink($f);
    }
}
