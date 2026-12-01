<?php
// exportar_excel.php
require_once 'config/conexion.php';
require_once 'includes/funciones.php';
require_once 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$productos = obtenerProductos($conexion);

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Productos');

// Título del reporte
$sheet->mergeCells('A1:J1');
$sheet->setCellValue('A1', 'REPORTE DE PRODUCTOS - PROY_TIENDA');
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('FFFFFF');
$sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('2C3E50');
$sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet->getRowDimension(1)->setRowHeight(26);

// Encabezados de columnas
$encabezados = [
    'A2' => 'ID',
    'B2' => 'Código de Barras',
    'C2' => 'Nombre',
    'D2' => 'Categoría',
    'E2' => 'Marca',
    'F2' => 'P. Compra',
    'G2' => 'P. Venta',
    'H2' => 'Stock',
    'I2' => 'Paga IVA',
    'J2' => 'Estado',
];

foreach ($encabezados as $celda => $texto) {
    $sheet->setCellValue($celda, $texto);
}

$sheet->getStyle('A2:J2')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
$sheet->getStyle('A2:J2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1E8449');
$sheet->getStyle('A2:J2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet->getRowDimension(2)->setRowHeight(22);

// Filas de datos
$fila = 3;
foreach ($productos as $prod) {
    $sheet->setCellValue('A' . $fila, (int)$prod['id']);
    $sheet->setCellValue('B' . $fila, $prod['codigo_barras']);
    $sheet->setCellValue('C' . $fila, $prod['nombre']);
    $sheet->setCellValue('D' . $fila, $prod['categoria']);
    $sheet->setCellValue('E' . $fila, $prod['marca']);
    $sheet->setCellValue('F' . $fila, (float)$prod['precio_compra']);
    $sheet->setCellValue('G' . $fila, (float)$prod['precio_venta']);
    $sheet->setCellValue('H' . $fila, (int)$prod['stock']);
    $sheet->setCellValue('I' . $fila, ((int)$prod['paga_iva'] === 1) ? 'Sí' : 'No');
    $sheet->setCellValue('J' . $fila, $prod['estado']);

    $sheet->getStyle('F' . $fila . ':G' . $fila)->getNumberFormat()->setFormatCode('$#,##0.00');
    $sheet->getStyle('A' . $fila)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('H' . $fila)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('I' . $fila)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('J' . $fila)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

    $fila++;
}

$ultimaFila = max(2, $fila - 1);
$sheet->getStyle('A2:J' . $ultimaFila)->applyFromArray([
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['rgb' => 'CCCCCC'],
        ],
    ],
]);

foreach (range('A', 'J') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

$nombreArchivo = 'reporte_productos_' . date('Y-m-d_His') . '.xlsx';

// Limpiar cualquier salida previa antes de enviar cabeceras
if (ob_get_length()) {
    ob_end_clean();
}

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $nombreArchivo . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;