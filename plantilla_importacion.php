<?php
// plantilla_importacion.php -> descarga la plantilla Excel para importar productos
require_once 'includes/auth.php';
requerirLogin();
require_once 'config/conexion.php';
require_once 'includes/funciones.php';
require_once 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$categorias = obtenerCategorias($conexion);
$marcas     = obtenerMarcas($conexion);

$libro = new Spreadsheet();
$libro->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);

// =====================================================================
// HOJA 1: Productos
// =====================================================================
$hoja = $libro->getActiveSheet();
$hoja->setTitle('Productos');

$columnas = [
    // [encabezado, ancho, obligatorio]
    ['Código de barras', 18, true],
    ['Nombre',           34, true],
    ['Descripción',      44, false],
    ['Categoría',        26, true],
    ['Marca',            16, true],
    ['Precio compra',    14, false],
    ['Precio venta',     14, true],
    ['Stock',             9, false],
    ['Stock mínimo',     13, false],
    ['Fecha elaboración', 17, false],
    ['Paga IVA',         10, false],
    ['Estado',           13, false],
    ['Imagen',           22, false],
];

foreach ($columnas as $i => $c) {
    $letra = chr(65 + $i);
    $hoja->setCellValue($letra . '1', $c[0]);
    $hoja->getColumnDimension($letra)->setWidth($c[1]);
    $hoja->getStyle($letra . '1')->getFill()
        ->setFillType(Fill::FILL_SOLID)
        ->getStartColor()->setRGB($c[2] ? '1F3FBF' : '6B7280');
}
$ultima = chr(65 + count($columnas) - 1);
$hoja->getStyle("A1:{$ultima}1")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
$hoja->getStyle("A1:{$ultima}1")->getAlignment()
    ->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
$hoja->getRowDimension(1)->setRowHeight(28);
$hoja->freezePane('A2');

// Fila de ejemplo (el importador la ignora porque el código empieza con EJEMPLO)
$ejemplo = ['EJEMPLO-001', 'Laptop Ejemplo 15.6"', 'Procesador Core i5, 16GB RAM, 512GB SSD',
            $categorias[0]['nombre'] ?? 'Tecnología y Computación', $marcas[0]['nombre'] ?? 'HP',
            650.00, 850.00, 10, 3, '2025-06-01', 'Sí', 'activo', ''];
foreach ($ejemplo as $i => $valor) {
    $celda = chr(65 + $i) . '2';
    if ($i === 0 || $i === 9) {
        $hoja->setCellValueExplicit($celda, (string)$valor, DataType::TYPE_STRING);
    } else {
        $hoja->setCellValue($celda, $valor);
    }
}
$hoja->getStyle("A2:{$ultima}2")->getFont()->setItalic(true)->getColor()->setRGB('9CA3AF');

// Formatos de columna (hasta la fila 1000)
$hoja->getStyle('A2:A1000')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
$hoja->getStyle('F2:G1000')->getNumberFormat()->setFormatCode('#,##0.00');
$hoja->getStyle('H2:I1000')->getNumberFormat()->setFormatCode('0');
$hoja->getStyle('J2:J1000')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);

// Listas desplegables
function listaDesplegable($hoja, $rango, $formula, $titulo, $mensaje, $estricto = true) {
    $v = new DataValidation();
    $v->setType(DataValidation::TYPE_LIST);
    $v->setErrorStyle($estricto ? DataValidation::STYLE_STOP : DataValidation::STYLE_WARNING);
    $v->setAllowBlank(true);
    $v->setShowDropDown(false); // false = SÍ muestra la flecha
    $v->setShowErrorMessage(true);
    $v->setErrorTitle($titulo);
    $v->setError($mensaje);
    $v->setFormula1($formula);
    $hoja->setDataValidation($rango, $v);
}
listaDesplegable($hoja, 'K2:K1000', '"Sí,No"', 'Paga IVA', 'Elige Sí o No.');
listaDesplegable($hoja, 'L2:L1000', '"activo,inagotable,suspendido"', 'Estado', 'Elige activo, inagotable o suspendido.');
$totalCat = max(count($categorias), 1);
$totalMar = max(count($marcas), 1);
listaDesplegable($hoja, 'D2:D1000', 'Catalogos!$A$2:$A$' . ($totalCat + 1), 'Categoría',
    'Esa categoría no existe todavía. Si dejas activada la opción "Crear categorías y marcas nuevas" al importar, se creará.', false);
listaDesplegable($hoja, 'E2:E1000', 'Catalogos!$B$2:$B$' . ($totalMar + 1), 'Marca',
    'Esa marca no existe todavía. Si dejas activada la opción "Crear categorías y marcas nuevas" al importar, se creará.', false);

// =====================================================================
// HOJA 2: Instrucciones
// =====================================================================
$ins = $libro->createSheet();
$ins->setTitle('Instrucciones');
$ins->setShowGridlines(false);
$ins->getColumnDimension('A')->setWidth(22);
$ins->getColumnDimension('B')->setWidth(18);
$ins->getColumnDimension('C')->setWidth(80);

$ins->setCellValue('A1', 'Plantilla de importación de productos');
$ins->getStyle('A1')->getFont()->setBold(true)->setSize(16)->getColor()->setRGB('1F3FBF');
$ins->setCellValue('A2', 'Llena la hoja "Productos" (una fila por producto) y súbela en el apartado Importar datos.');
$ins->getStyle('A2')->getFont()->setItalic(true)->getColor()->setRGB('6B7280');

$filasIns = [
    ['Columna', 'Obligatoria', 'Qué debe contener'],
    ['Código de barras', 'Sí', 'Identificador único del producto. Si ya existe en el sistema, se omite o se actualiza según la opción que elijas al importar.'],
    ['Nombre', 'Sí', 'Nombre del producto (máximo 255 caracteres).'],
    ['Descripción', 'No', 'Características del producto: procesador, capacidad, color, etc.'],
    ['Categoría', 'Sí', 'Nombre de la categoría (ver hoja Catalogos). Si no existe, puede crearse automáticamente.'],
    ['Marca', 'Sí', 'Nombre de la marca (ver hoja Catalogos). Si no existe, puede crearse automáticamente.'],
    ['Precio compra', 'No', 'Costo del producto. Número con punto o coma decimal (ej. 650.00). Si se deja vacío se guarda 0.'],
    ['Precio venta', 'Sí', 'Precio al público. Número mayor o igual a 0.'],
    ['Stock', 'No', 'Unidades disponibles. Número entero. Vacío = 0.'],
    ['Stock mínimo', 'No', 'Nivel de alerta de stock bajo. Entero. Vacío = 5.'],
    ['Fecha elaboración', 'No', 'Formato AAAA-MM-DD (ej. 2025-06-01) o DD/MM/AAAA. También sirve una fecha de Excel.'],
    ['Paga IVA', 'No', 'Sí o No. Vacío = Sí.'],
    ['Estado', 'No', 'activo, inagotable o suspendido. Vacío = activo.'],
    ['Imagen', 'No', 'Nombre de un archivo que ya esté en la carpeta img/ (ej. avena-integral.jpg). Vacío = imagen por defecto.'],
];
$r = 4;
foreach ($filasIns as $k => $fila) {
    $ins->setCellValue("A$r", $fila[0]);
    $ins->setCellValue("B$r", $fila[1]);
    $ins->setCellValue("C$r", $fila[2]);
    $ins->getStyle("C$r")->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
    $ins->getStyle("A$r:B$r")->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
    if ($k === 0) {
        $ins->getStyle("A$r:C$r")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $ins->getStyle("A$r:C$r")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1F3FBF');
    } else {
        $ins->getStyle("A$r:C$r")->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E5E7EB');
    }
    $r++;
}
$r++;
$notas = [
    'Notas:',
    '• Encabezados azules = obligatorios · encabezados grises = opcionales.',
    '• La fila 2 de la hoja Productos es solo un ejemplo (código EJEMPLO-001): se ignora al importar. Puedes borrarla.',
    '• Los nombres de columna no tienen que ser idénticos: el sistema reconoce variantes comunes (SKU, Costo, PVP, Existencias...).',
    '• Máximo 5000 productos y 5 MB por archivo.',
];
foreach ($notas as $k => $n) {
    $ins->setCellValue("A$r", $n);
    if ($k === 0) $ins->getStyle("A$r")->getFont()->setBold(true);
    $r++;
}

// =====================================================================
// HOJA 3: Catalogos
// =====================================================================
$cat = $libro->createSheet();
$cat->setTitle('Catalogos');
$cat->setCellValue('A1', 'Categorías existentes');
$cat->setCellValue('B1', 'Marcas existentes');
$cat->getStyle('A1:B1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
$cat->getStyle('A1:B1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('8E4FD0');
$cat->getColumnDimension('A')->setWidth(36);
$cat->getColumnDimension('B')->setWidth(24);
foreach ($categorias as $i => $c) { $cat->setCellValue('A' . ($i + 2), $c['nombre']); }
foreach ($marcas as $i => $m)     { $cat->setCellValue('B' . ($i + 2), $m['nombre']); }

$libro->setActiveSheetIndex(0);

// =====================================================================
// Descarga
// =====================================================================
$nombreArchivo = 'plantilla_importacion_productos.xlsx';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
header('Cache-Control: max-age=0');

$escritor = new Xlsx($libro);
$escritor->save('php://output');
exit;
