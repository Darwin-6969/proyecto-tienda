<?php
// exportar_precios_excel.php  ->  LISTA DE PRECIOS en Excel (con fórmulas), agrupada por categoría
require_once 'includes/auth.php';
requerirLogin();
require_once 'config/conexion.php';
require_once 'includes/funciones.php';
require_once 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

const FMT_DINERO = '$#,##0.00';

$grupos = obtenerListaPrecios($conexion);

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Lista de precios');
$sheet->setShowGridlines(false);

// Colores por categoría (se repiten si hay más de 6)
$paleta = ['1F3FBF', '8E4FD0', '0E7490', '16A34A', 'D97706', 'BE185D'];

// Anchos de columna
foreach (['A' => 18, 'B' => 44, 'C' => 18, 'D' => 11, 'E' => 16, 'F' => 13, 'G' => 16] as $col => $w) {
    $sheet->getColumnDimension($col)->setWidth($w);
}

// ---------------- ENCABEZADO: logo + título ----------------
foreach ([1, 2, 3, 4] as $f) {
    $sheet->getRowDimension($f)->setRowHeight(20);
}
$rutaLogo = __DIR__ . '/img/logo.png';
if (is_file($rutaLogo)) {
    $logo = new Drawing();
    $logo->setName('Logo');
    $logo->setPath($rutaLogo);
    $logo->setHeight(80);
    $logo->setCoordinates('A1');
    $logo->setOffsetX(10);
    $logo->setOffsetY(4);
    $logo->setWorksheet($sheet);
}

$sheet->mergeCells('B1:G2');
$sheet->setCellValue('B1', 'AZTECA TECH - LISTA DE PRECIOS');
$sheet->getStyle('B1')->getFont()->setBold(true)->setSize(18)->getColor()->setRGB('1F3FBF');
$sheet->getStyle('B1')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

$sheet->mergeCells('B3:G3');
$sheet->setCellValue('B3', 'Precios vigentes al ' . date('d/m/Y'));
$sheet->getStyle('B3')->getFont()->setItalic(true)->getColor()->setRGB('6B7280');

$sheet->setCellValue('B4', 'Tasa de IVA:');
$sheet->getStyle('B4')->getFont()->setBold(true);
$sheet->getStyle('B4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
$sheet->setCellValue('C4', TASA_IVA);   // editable: IVA y PVP se recalculan solos
$sheet->getStyle('C4')->getNumberFormat()->setFormatCode('0%');
$sheet->getStyle('C4')->getFont()->setBold(true);
$sheet->getStyle('C4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet->getStyle('C4')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFF3B0');
$sheet->mergeCells('D4:G4');
$sheet->setCellValue('D4', '<- editable: recalcula IVA y PVP');
$sheet->getStyle('D4')->getFont()->setItalic(true)->getColor()->setRGB('9CA3AF');

// ---------------- CATEGORÍAS ----------------
$fila = 6;
$indice = 0;
$rangosPrecio = [];   // E ini:fin de cada categoría
$rangosPvp = [];      // G ini:fin de cada categoría

if (empty($grupos)) {
    $sheet->mergeCells("A$fila:G$fila");
    $sheet->setCellValue("A$fila", 'No hay productos para mostrar.');
    $sheet->getStyle("A$fila")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
}

foreach ($grupos as $categoria => $items) {
    $color = $paleta[$indice % count($paleta)];

    // Barra con el nombre de la categoría
    $sheet->mergeCells("A$fila:G$fila");
    $sheet->setCellValue("A$fila", mb_strtoupper($categoria, 'UTF-8'));
    $sheet->getStyle("A$fila:G$fila")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($color);
    $sheet->getStyle("A$fila")->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('FFFFFF');
    $sheet->getStyle("A$fila")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setIndent(1);
    $sheet->getRowDimension($fila)->setRowHeight(24);
    $fila++;

    // Cabecera de columnas
    $cab = ['A' => 'Código', 'B' => 'Producto', 'C' => 'Marca', 'D' => 'Paga IVA', 'E' => 'Precio (sin IVA)', 'F' => 'IVA', 'G' => 'PVP (con IVA)'];
    foreach ($cab as $col => $texto) {
        $sheet->setCellValue($col . $fila, $texto);
    }
    $sheet->getStyle("A$fila:G$fila")->getFont()->setBold(true)->getColor()->setRGB('1F2937');
    $sheet->getStyle("A$fila:G$fila")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('EEF2FF');
    $sheet->getStyle("A$fila:G$fila")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
    $sheet->getRowDimension($fila)->setRowHeight(22);
    $filaCab = $fila;
    $fila++;

    // Productos
    $ini = $fila;
    foreach ($items as $p) {
        $sheet->setCellValueExplicit("A$fila", (string)$p['codigo_barras'], DataType::TYPE_STRING);
        $sheet->setCellValue("B$fila", $p['nombre']);
        $sheet->setCellValue("C$fila", $p['marca']);
        $sheet->setCellValue("D$fila", ((int)$p['paga_iva'] === 1) ? 'Sí' : 'No');
        $sheet->setCellValue("E$fila", (float)$p['precio_venta']);
        // FÓRMULAS: IVA y PVP dependen de la tasa en $C$4
        $sheet->setCellValue("F$fila", "=IF(D$fila=\"Sí\",ROUND(E$fila*\$C\$4,2),0)");
        $sheet->setCellValue("G$fila", "=E$fila+F$fila");
        $fila++;
    }
    $fin = $fila - 1;

    $sheet->getStyle("E$ini:G$fin")->getNumberFormat()->setFormatCode(FMT_DINERO);
    $sheet->getStyle("G$ini:G$fin")->getFont()->setBold(true);
    $sheet->getStyle("A$ini:A$fin")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle("D$ini:D$fin")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle("A$filaCab:G$fin")->applyFromArray([
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D9DEEC']]],
    ]);

    // Fila de promedios de la categoría (fórmulas)
    $sheet->mergeCells("A$fila:D$fila");
    $sheet->setCellValue("A$fila", "=\"Promedio de la categoría (\"&COUNT(E$ini:E$fin)&\" productos)\"");
    $sheet->setCellValue("E$fila", "=AVERAGE(E$ini:E$fin)");
    $sheet->setCellValue("F$fila", "=AVERAGE(F$ini:F$fin)");
    $sheet->setCellValue("G$fila", "=AVERAGE(G$ini:G$fin)");
    $sheet->getStyle("A$fila:G$fila")->getFont()->setBold(true)->setItalic(true);
    $sheet->getStyle("A$fila:G$fila")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F3F4F6');
    $sheet->getStyle("A$fila")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
    $sheet->getStyle("E$fila:G$fila")->getNumberFormat()->setFormatCode(FMT_DINERO);
    $sheet->getStyle("A$fila:G$fila")->applyFromArray([
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D9DEEC']]],
    ]);

    $rangosPrecio[] = "E$ini:E$fin";
    $rangosPvp[]    = "G$ini:G$fin";

    $fila += 2;   // fila vacía de separación
    $indice++;
}

// ---------------- RESUMEN GENERAL (fórmulas sobre todas las categorías) ----------------
if (!empty($rangosPrecio)) {
    $listaE = implode(',', $rangosPrecio);
    $listaG = implode(',', $rangosPvp);

    $sheet->mergeCells("A$fila:G$fila");
    $sheet->setCellValue("A$fila", 'RESUMEN GENERAL');
    $sheet->getStyle("A$fila:G$fila")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1F2937');
    $sheet->getStyle("A$fila")->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('FFFFFF');
    $sheet->getStyle("A$fila")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setIndent(1);
    $sheet->getRowDimension($fila)->setRowHeight(24);
    $fila++;

    $resumen = [
        ['Total de productos',               "=COUNT($listaE)",   '#,##0'],
        ['Precio promedio (sin IVA)',        "=AVERAGE($listaE)", FMT_DINERO],
        ['PVP promedio (con IVA)',           "=AVERAGE($listaG)", FMT_DINERO],
        ['Producto más económico (sin IVA)', "=MIN($listaE)",     FMT_DINERO],
        ['Producto más caro (sin IVA)',      "=MAX($listaE)",     FMT_DINERO],
    ];
    $iniRes = $fila;
    foreach ($resumen as $r) {
        $sheet->mergeCells("A$fila:D$fila");
        $sheet->mergeCells("E$fila:G$fila");
        $sheet->setCellValue("A$fila", $r[0]);
        $sheet->setCellValue("E$fila", $r[1]);
        $sheet->getStyle("E$fila")->getNumberFormat()->setFormatCode($r[2]);
        $sheet->getStyle("E$fila")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("E$fila")->getFont()->setBold(true);
        $fila++;
    }
    $sheet->getStyle("A$iniRes:A" . ($fila - 1))->getFont()->setBold(true);
    $sheet->getStyle("A$iniRes:G" . ($fila - 1))->applyFromArray([
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D9DEEC']]],
    ]);
}

// ---------------- IMPRESIÓN ----------------
$sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_PORTRAIT);
$sheet->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4);
$sheet->getPageSetup()->setFitToPage(true);
$sheet->getPageSetup()->setFitToWidth(1);
$sheet->getPageSetup()->setFitToHeight(0);

// ---------------- DESCARGA ----------------
$nombreArchivo = 'lista_precios_' . date('Y-m-d') . '.xlsx';

if (ob_get_length()) {
    ob_end_clean();
}
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $nombreArchivo . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
