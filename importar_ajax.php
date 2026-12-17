<?php
// importar_ajax.php
// accion = analizar  -> sube (o reutiliza) el Excel y devuelve la vista previa SIN guardar nada
// accion = importar  -> guarda en la BD las filas válidas del último archivo analizado
require_once 'includes/auth.php';
requerirLoginAjax();   // 401 si no hay sesión
verificarCsrfAjax();   // 403 si falta el token CSRF
header('Content-Type: application/json; charset=utf-8');
@ini_set('memory_limit', '256M');
@set_time_limit(120);

require_once 'config/conexion.php';
require_once 'includes/funciones.php';
require_once 'includes/importar_funciones.php';

function responder($datos, $codigo = 200) {
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(['ok' => false, 'mensaje' => 'Método no permitido.'], 405);
}

$accion = $_POST['accion'] ?? '';
$opts = [
    'duplicados'      => ($_POST['duplicados'] ?? 'omitir') === 'actualizar' ? 'actualizar' : 'omitir',
    'crear_catalogos' => ($_POST['crear_catalogos'] ?? '1') === '1',
];

try {
    // ---------------------------------------------------------
    if ($accion === 'analizar') {
        importLimpiarTemporales();

        if (isset($_FILES['archivo']) && $_FILES['archivo']['error'] !== UPLOAD_ERR_NO_FILE) {
            $f = $_FILES['archivo'];

            if ($f['error'] !== UPLOAD_ERR_OK) {
                $causa = in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                    ? 'El archivo es demasiado grande (máximo 5 MB).'
                    : 'No se pudo subir el archivo. Inténtalo de nuevo.';
                responder(['ok' => false, 'mensaje' => $causa]);
            }
            if ($f['size'] > IMPORT_MAX_BYTES) {
                responder(['ok' => false, 'mensaje' => 'El archivo es demasiado grande (máximo 5 MB).']);
            }
            $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['xlsx', 'xls'], true)) {
                responder(['ok' => false, 'mensaje' => 'Formato no permitido. Sube un archivo Excel (.xlsx o .xls).']);
            }

            // Reemplaza cualquier archivo anterior de esta sesión
            if (!empty($_SESSION['import']['ruta']) && is_file($_SESSION['import']['ruta'])) {
                @unlink($_SESSION['import']['ruta']);
            }

            $ruta = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'import_tienda_' . bin2hex(random_bytes(8)) . '.' . $ext;
            if (!move_uploaded_file($f['tmp_name'], $ruta)) {
                responder(['ok' => false, 'mensaje' => 'No se pudo guardar el archivo temporal.']);
            }
            $_SESSION['import'] = ['ruta' => $ruta, 'nombre' => basename($f['name'])];
        }

        if (empty($_SESSION['import']['ruta']) || !is_file($_SESSION['import']['ruta'])) {
            responder(['ok' => false, 'mensaje' => 'Primero sube un archivo Excel.']);
        }

        try {
            $lectura = importLeerExcel($_SESSION['import']['ruta']);
        } catch (RuntimeException $e) {
            responder(['ok' => false, 'mensaje' => $e->getMessage()]);
        } catch (Throwable $e) {
            responder(['ok' => false, 'mensaje' => 'No se pudo leer el archivo. Verifica que sea un Excel válido.']);
        }

        if (empty($lectura['filas'])) {
            responder(['ok' => false, 'mensaje' => 'El archivo no contiene productos para importar.']);
        }

        $analisis = importAnalizar($conexion, $lectura, $opts);

        // Para la tabla solo se envía lo necesario (no los "valores" internos)
        $filas = array_map(function ($r) {
            unset($r['valores']);
            return $r;
        }, $analisis);

        responder([
            'ok'       => true,
            'archivo'  => $_SESSION['import']['nombre'],
            'hoja'     => $lectura['hoja'],
            'columnas' => $lectura['columnas_detectadas'],
            'resumen'  => importResumen($analisis),
            'filas'    => $filas,
        ]);
    }

    // ---------------------------------------------------------
    if ($accion === 'importar') {
        if (empty($_SESSION['import']['ruta']) || !is_file($_SESSION['import']['ruta'])) {
            responder(['ok' => false, 'mensaje' => 'La sesión de importación expiró. Sube el archivo de nuevo.']);
        }

        $lectura  = importLeerExcel($_SESSION['import']['ruta']);
        $analisis = importAnalizar($conexion, $lectura, $opts);
        $resultado = importEjecutar($conexion, $analisis);

        // Fin: se borra el archivo temporal
        @unlink($_SESSION['import']['ruta']);
        unset($_SESSION['import']);

        // Filas que no se importaron por error de validación (para mostrarlas en el informe)
        $rechazadas = [];
        foreach ($analisis as $fila) {
            if ($fila['accion'] === 'error') {
                $rechazadas[] = [
                    'fila'    => $fila['fila'],
                    'codigo'  => $fila['codigo'],
                    'mensaje' => implode(' ', $fila['errores']),
                ];
            }
        }

        responder([
            'ok'        => true,
            'resultado' => $resultado,
            'rechazadas' => $rechazadas,
        ]);
    }

    // ---------------------------------------------------------
    if ($accion === 'cancelar') {
        if (!empty($_SESSION['import']['ruta']) && is_file($_SESSION['import']['ruta'])) {
            @unlink($_SESSION['import']['ruta']);
        }
        unset($_SESSION['import']);
        responder(['ok' => true]);
    }

    responder(['ok' => false, 'mensaje' => 'Acción no reconocida.']);
} catch (Throwable $e) {
    responder(['ok' => false, 'mensaje' => 'Ocurrió un error inesperado durante la importación.'], 500);
}
