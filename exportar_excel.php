<?php
// exportar_excel.php  (versión con fórmulas)
require_once 'includes/auth.php';
requerirLogin();
require_once 'config/conexion.php';
require_once 'includes/funciones.php';
require_once 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$productos = obtenerProductos($conexion);
$productos = array_reverse($productos); // de menor a mayor ID

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Productos');

const FMT_DINERO = '$#,##0.00';
const FMT_PORC   = '0.00%';

// Aplica color de fondo + texto blanco + negrita + centrado a un rango
function estiloCabecera($sheet, $rango, $colorFondo) {
    $sheet->getStyle($rango)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
    $sheet->getStyle($rango)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($colorFondo);
    $sheet->getStyle($rango)->getAlignment()
          ->setHorizontal(Alignment::HORIZONTAL_CENTER)
          ->setVertical(Alignment::VERTICAL_CENTER)
          ->setWrapText(true);
}

function bordes($sheet, $rango) {
    $sheet->getStyle($rango)->applyFromArray([
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CCCCCC']]],
    ]);
}

// ---------------------------------------------------------------
// HOJA 1: PRODUCTOS
// Filas: 1 título | 2 fecha | 3 tasa IVA | 4 encabezados | 5.. datos
// ---------------------------------------------------------------
$sheet->mergeCells('A1:Q1');
$sheet->setCellValue('A1', 'REPORTE DE PRODUCTOS - PROY_TIENDA');
estiloCabecera($sheet, 'A1:Q1', '2C3E50');
$sheet->getStyle('A1')->getFont()->setSize(14);
$sheet->getRowDimension(1)->setRowHeight(26);

$sheet->setCellValue('B2', 'Generado el:');
$sheet->setCellValue('C2', date('d/m/Y H:i'));
$sheet->setCellValue('B3', 'Tasa de IVA:');
$sheet->setCellValue('C3', 0.15); // editable: todas las fórmulas de PVP e IVA dependen de esta celda
$sheet->getStyle('C3')->getNumberFormat()->setFormatCode('0%');
$sheet->getStyle('C3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFF3B0');
$sheet->getStyle('C3')->getFont()->setBold(true);
$sheet->getStyle('C3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet->setCellValue('D3', '← puedes cambiarla y se recalcula todo');
$sheet->getStyle('D3')->getFont()->setItalic(true)->getColor()->setRGB('7F8C8D');
$sheet->getStyle('B2:B3')->getFont()->setBold(true);
$sheet->getStyle('B2:B3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

// Filas 2 y 3 más altas para dar espacio al logo (debajo de la barra del título)
$sheet->getRowDimension(2)->setRowHeight(30);
$sheet->getRowDimension(3)->setRowHeight(30);
$sheet->getStyle('B2:D3')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

// LOGO de la tienda (esquina izquierda, filas 2-3)
$rutaLogo = __DIR__ . '/img/logo.png';
if (is_file($rutaLogo)) {
    $logo = new Drawing();
    $logo->setName('Logo');
    $logo->setPath($rutaLogo);
    $logo->setHeight(76);
    $logo->setCoordinates('A2');
    $logo->setOffsetX(6);
    $logo->setOffsetY(3);
    $logo->setWorksheet($sheet);
}

$encabezados = [
    'A' => 'ID',
    'B' => 'Código de Barras',
    'C' => 'Nombre',
    'D' => 'Categoría',
    'E' => 'Marca',
    'F' => 'P. Compra',
    'G' => 'P. Venta',
    'H' => 'Stock',
    'I' => 'Stock Mín.',
    'J' => 'Paga IVA',
    'K' => 'Margen Unit.',
    'L' => 'Margen %',
    'M' => 'Valor Inv. (Compra)',
    'N' => 'Valor Inv. (Venta)',
    'O' => 'PVP con IVA',
    'P' => 'Alerta Stock',
    'Q' => 'Estado',
];
foreach ($encabezados as $col => $texto) {
    $sheet->setCellValue($col . '4', $texto);
}
estiloCabecera($sheet, 'A4:Q4', '1E8449');
$sheet->getRowDimension(4)->setRowHeight(32);

$filaIni = 5;
$fila = $filaIni;
foreach ($productos as $prod) {
    $sheet->setCellValue('A' . $fila, (int)$prod['id']);
    $sheet->setCellValueExplicit('B' . $fila, (string)$prod['codigo_barras'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
    $sheet->setCellValue('C' . $fila, $prod['nombre']);
    $sheet->setCellValue('D' . $fila, $prod['categoria']);
    $sheet->setCellValue('E' . $fila, $prod['marca']);
    $sheet->setCellValue('F' . $fila, (float)$prod['precio_compra']);
    $sheet->setCellValue('G' . $fila, (float)$prod['precio_venta']);
    $sheet->setCellValue('H' . $fila, (int)$prod['stock']);
    $sheet->setCellValue('I' . $fila, (int)$prod['stock_minimo']);
    $sheet->setCellValue('J' . $fila, ((int)$prod['paga_iva'] === 1) ? 'Sí' : 'No');

    // ---- FÓRMULAS por fila ----
    $sheet->setCellValue('K' . $fila, "=G$fila-F$fila");                                   // margen unitario
    $sheet->setCellValue('L' . $fila, "=IF(G$fila=0,0,K$fila/G$fila)");                    // margen % sobre venta
    $sheet->setCellValue('M' . $fila, "=F$fila*H$fila");                                   // inventario a costo
    $sheet->setCellValue('N' . $fila, "=G$fila*H$fila");                                   // inventario a venta
    $sheet->setCellValue('O' . $fila, "=IF(J$fila=\"Sí\",G$fila*(1+\$C\$3),G$fila)");      // PVP con IVA
    $sheet->setCellValue('P' . $fila, "=IF(H$fila=0,\"SIN STOCK\",IF(H$fila<=I$fila,\"REPONER\",\"OK\"))");

    $sheet->setCellValue('Q' . $fila, $prod['estado']);
    $fila++;
}

$filaFin = max($filaIni, $fila - 1);   // última fila de datos
$filaSuma = $filaFin + 1;              // fila de totales
$filaProm = $filaFin + 2;              // fila de promedios

// Formatos de los datos
$sheet->getStyle("F$filaIni:G$filaFin")->getNumberFormat()->setFormatCode(FMT_DINERO);
$sheet->getStyle("K$filaIni:K$filaFin")->getNumberFormat()->setFormatCode(FMT_DINERO);
$sheet->getStyle("M$filaIni:O$filaFin")->getNumberFormat()->setFormatCode(FMT_DINERO);
$sheet->getStyle("L$filaIni:L$filaFin")->getNumberFormat()->setFormatCode(FMT_PORC);
foreach (['A', 'B', 'H', 'I', 'J', 'P', 'Q'] as $c) {
    $sheet->getStyle("$c$filaIni:$c$filaFin")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
}
bordes($sheet, "A4:Q$filaFin");

// ---- Fila de TOTALES (SUBTOTAL 109 = suma que respeta los filtros) ----
$sheet->mergeCells("A$filaSuma:E$filaSuma");
$sheet->setCellValue("A$filaSuma", 'TOTALES');
$sheet->setCellValue("H$filaSuma", "=SUBTOTAL(109,H$filaIni:H$filaFin)");
$sheet->setCellValue("M$filaSuma", "=SUBTOTAL(109,M$filaIni:M$filaFin)");
$sheet->setCellValue("N$filaSuma", "=SUBTOTAL(109,N$filaIni:N$filaFin)");
$sheet->setCellValue("O$filaSuma", "=SUBTOTAL(109,O$filaIni:O$filaFin)");

// ---- Fila de PROMEDIOS (SUBTOTAL 101 = promedio que respeta los filtros) ----
$sheet->mergeCells("A$filaProm:E$filaProm");
$sheet->setCellValue("A$filaProm", 'PROMEDIOS');
foreach (['F', 'G', 'H', 'I', 'K', 'L', 'M', 'N', 'O'] as $c) {
    $sheet->setCellValue("$c$filaProm", "=SUBTOTAL(101,$c$filaIni:$c$filaFin)");
}

$sheet->getStyle("A$filaSuma:Q$filaProm")->getFont()->setBold(true);
$sheet->getStyle("A$filaSuma:Q$filaProm")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('D5F5E3');
$sheet->getStyle("A$filaSuma:E$filaProm")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
$sheet->getStyle("F$filaSuma:G$filaProm")->getNumberFormat()->setFormatCode(FMT_DINERO);
$sheet->getStyle("K$filaSuma:K$filaProm")->getNumberFormat()->setFormatCode(FMT_DINERO);
$sheet->getStyle("M$filaSuma:O$filaProm")->getNumberFormat()->setFormatCode(FMT_DINERO);
$sheet->getStyle("L$filaSuma:L$filaProm")->getNumberFormat()->setFormatCode(FMT_PORC);
$sheet->getStyle("H$filaProm:I$filaProm")->getNumberFormat()->setFormatCode('0.0');
$sheet->getStyle("H$filaSuma:I$filaProm")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
bordes($sheet, "A$filaSuma:Q$filaProm");

// Resaltado condicional de la columna "Alerta Stock"
$rangoAlerta = "P$filaIni:P$filaFin";

$condRep = new Conditional();
$condRep->setConditionType(Conditional::CONDITION_CELLIS)
        ->setOperatorType(Conditional::OPERATOR_EQUAL)
        ->addCondition('"REPONER"');
$condRep->getStyle()->getFont()->getColor()->setRGB('9C5700');
$condRep->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getEndColor()->setRGB('FFEB9C');

$condSin = new Conditional();
$condSin->setConditionType(Conditional::CONDITION_CELLIS)
        ->setOperatorType(Conditional::OPERATOR_EQUAL)
        ->addCondition('"SIN STOCK"');
$condSin->getStyle()->getFont()->getColor()->setRGB('9C0006');
$condSin->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getEndColor()->setRGB('FFC7CE');

$sheet->getStyle($rangoAlerta)->setConditionalStyles([$condRep, $condSin]);

// Anchos, filtro, inmovilizar encabezados e impresión
$anchos = ['A' => 9, 'B' => 17, 'C' => 34, 'D' => 26, 'E' => 12, 'F' => 12, 'G' => 12, 'H' => 8, 'I' => 10,
           'J' => 9, 'K' => 13, 'L' => 10, 'M' => 15, 'N' => 15, 'O' => 13, 'P' => 13, 'Q' => 12];
foreach ($anchos as $col => $w) {
    $sheet->getColumnDimension($col)->setWidth($w);
}
$sheet->setAutoFilter("A4:Q$filaFin");
$sheet->freezePane('D5');
$sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
$sheet->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4);
$sheet->getPageSetup()->setFitToPage(true);
$sheet->getPageSetup()->setFitToWidth(1);
$sheet->getPageSetup()->setFitToHeight(0);
$sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(4, 4);

// ---------------------------------------------------------------
// HOJA 2: RESUMEN (todo con fórmulas que leen la hoja Productos)
// ---------------------------------------------------------------
$res = $spreadsheet->createSheet();
$res->setTitle('Resumen');

function rango($col, $ini, $fin) {
    return "Productos!\$$col\$$ini:\$$col\$$fin";
}
$A = rango('A', $filaIni, $filaFin);
$C = rango('C', $filaIni, $filaFin);
$D = rango('D', $filaIni, $filaFin);
$E = rango('E', $filaIni, $filaFin);
$F = rango('F', $filaIni, $filaFin);
$G = rango('G', $filaIni, $filaFin);
$H = rango('H', $filaIni, $filaFin);
$J = rango('J', $filaIni, $filaFin);
$L = rango('L', $filaIni, $filaFin);
$M = rango('M', $filaIni, $filaFin);
$N = rango('N', $filaIni, $filaFin);
$P = rango('P', $filaIni, $filaFin);

$res->mergeCells('A1:E1');
$res->setCellValue('A1', 'RESUMEN DE INVENTARIO');
estiloCabecera($res, 'A1:E1', '2C3E50');
$res->getStyle('A1')->getFont()->setSize(14);
$res->getRowDimension(1)->setRowHeight(26);

$res->setCellValue('A3', 'Indicador');
$res->setCellValue('B3', 'Valor');
estiloCabecera($res, 'A3:B3', '1E8449');

$indicadores = [
    // [etiqueta, fórmula, formato]
    ['Total de productos',                 "=COUNTA($A)",                                   '0'],
    ['Total de unidades en stock',         "=SUM($H)",                                      '#,##0'],
    ['Valor del inventario (a costo)',     "=SUM($M)",                                      FMT_DINERO],
    ['Valor del inventario (a venta)',     "=SUM($N)",                                      FMT_DINERO],
    ['Utilidad potencial',                 '=B7-B6',                                        FMT_DINERO],
    ['IVA estimado sobre inventario',      "=SUMIF($J,\"Sí\",$N)*Productos!\$C\$3",         FMT_DINERO],
    ['Precio de compra promedio',          "=AVERAGE($F)",                                  FMT_DINERO],
    ['Precio de venta promedio',           "=AVERAGE($G)",                                  FMT_DINERO],
    ['Margen promedio (%)',                "=AVERAGE($L)",                                  FMT_PORC],
    ['Stock promedio por producto',        "=AVERAGE($H)",                                  '0.0'],
    ['Precio de venta máximo',             "=MAX($G)",                                      FMT_DINERO],
    ['Precio de venta mínimo',             "=MIN($G)",                                      FMT_DINERO],
    ['Producto más caro',                  "=INDEX($C,MATCH(MAX($G),$G,0))",                '@'],
    ['Producto más económico',             "=INDEX($C,MATCH(MIN($G),$G,0))",                '@'],
    ['Productos a reponer',                "=COUNTIF($P,\"REPONER\")",                      '0'],
    ['Productos sin stock',                "=COUNTIF($P,\"SIN STOCK\")",                    '0'],
];
$r = 4;
foreach ($indicadores as $ind) {
    $res->setCellValue("A$r", $ind[0]);
    $res->setCellValue("B$r", $ind[1]);
    $res->getStyle("B$r")->getNumberFormat()->setFormatCode($ind[2]);
    $res->getStyle("B$r")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
    $r++;
}
bordes($res, 'A3:B' . ($r - 1));
$res->getStyle('A4:A' . ($r - 1))->getFont()->setBold(true);

// ---- Tabla por categoría / marca (listas únicas generadas desde los datos) ----
function tablaAgrupada($res, $filaTitulo, $titulo, $etiquetaCol, $valores, $rangoGrupo, $G, $H, $N, $colorFondo) {
    $res->setCellValue("A$filaTitulo", $titulo);
    $res->mergeCells("A$filaTitulo:E$filaTitulo");
    estiloCabecera($res, "A$filaTitulo:E$filaTitulo", '2C3E50');

    $h = $filaTitulo + 1;
    $res->setCellValue("A$h", $etiquetaCol);
    $res->setCellValue("B$h", 'N° Productos');
    $res->setCellValue("C$h", 'Unidades');
    $res->setCellValue("D$h", 'Valor Inv. (Venta)');
    $res->setCellValue("E$h", 'P. Venta Promedio');
    estiloCabecera($res, "A$h:E$h", $colorFondo);

    $ini = $h + 1;
    $r = $ini;
    foreach ($valores as $v) {
        $res->setCellValue("A$r", $v);
        $res->setCellValue("B$r", "=COUNTIF($rangoGrupo,A$r)");
        $res->setCellValue("C$r", "=SUMIF($rangoGrupo,A$r,$H)");
        $res->setCellValue("D$r", "=SUMIF($rangoGrupo,A$r,$N)");
        $res->setCellValue("E$r", "=IFERROR(AVERAGEIF($rangoGrupo,A$r,$G),0)");
        $r++;
    }
    $fin = $r - 1;

    $res->setCellValue("A$r", 'TOTAL');
    $res->setCellValue("B$r", "=SUM(B$ini:B$fin)");
    $res->setCellValue("C$r", "=SUM(C$ini:C$fin)");
    $res->setCellValue("D$r", "=SUM(D$ini:D$fin)");
    $res->setCellValue("E$r", "=AVERAGE($G)");
    $res->getStyle("A$r:E$r")->getFont()->setBold(true);
    $res->getStyle("A$r:E$r")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('D5F5E3');

    $res->getStyle("D$ini:E$r")->getNumberFormat()->setFormatCode(FMT_DINERO);
    $res->getStyle("B$ini:C$r")->getNumberFormat()->setFormatCode('#,##0');
    bordes($res, "A$h:E$r");
    return $r; // última fila usada
}

$categorias = array_values(array_unique(array_column($productos, 'categoria')));
$marcas     = array_values(array_unique(array_column($productos, 'marca')));
sort($categorias);
sort($marcas);

$siguiente = tablaAgrupada($res, $r + 1, 'RESUMEN POR CATEGORÍA', 'Categoría', $categorias, $D, $G, $H, $N, '1E8449');
tablaAgrupada($res, $siguiente + 2, 'RESUMEN POR MARCA', 'Marca', $marcas, $E, $G, $H, $N, '1E8449');

foreach (['A' => 34, 'B' => 22, 'C' => 14, 'D' => 20, 'E' => 20] as $col => $w) {
    $res->getColumnDimension($col)->setWidth($w);
}

$spreadsheet->setActiveSheetIndex(0);

$nombreArchivo = 'reporte_productos_' . date('Y-m-d_His') . '.xlsx';

if (ob_get_length()) {
    ob_end_clean();
}

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $nombreArchivo . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;