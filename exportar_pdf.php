<?php
// exportar_pdf.php
require_once 'config/conexion.php';
require_once 'includes/funciones.php';
require_once 'libs/fpdf/fpdf.php';

function pdfTexto($texto) {
    return mb_convert_encoding((string)($texto ?? ''), 'ISO-8859-1', 'UTF-8');
}

class PDFProductos extends FPDF {
    private $rutaLogo = 'img/logo.png'; // Cambia por el nombre de tu logo en img/
    private $nombreInstitucion = 'INSTITUTO / TIENDA PROY_TIENDA';
    private $subtituloInstitucion = 'Reporte General de Productos e Inventario';

    public function Header() {
        $inicioY = $this->GetY();
        $anchoLogo = 22;

        // Colocar logotipo si el archivo existe y no es WebP
        if (is_file($this->rutaLogo)) {
            $ext = strtolower(pathinfo($this->rutaLogo, PATHINFO_EXTENSION));
            if (in_array($ext, ['png', 'jpg', 'jpeg'], true)) {
                $this->Image($this->rutaLogo, 10, $inicioY, $anchoLogo);
            }
        }

        // Texto institucional al lado del logo
        $xTexto = 10 + $anchoLogo + 4;
        $this->SetXY($xTexto, $inicioY);
        $this->SetFont('Arial', 'B', 13);
        $this->SetTextColor(44, 62, 80);
        $this->Cell(0, 7, pdfTexto($this->nombreInstitucion), 0, 1, 'L');

        $this->SetX($xTexto);
        $this->SetFont('Arial', '', 10);
        $this->SetTextColor(80, 90, 100);
        $this->Cell(0, 6, pdfTexto($this->subtituloInstitucion), 0, 1, 'L');

        $this->SetX($xTexto);
        $this->SetFont('Arial', 'I', 8.5);
        $this->SetTextColor(110, 110, 110);
        $this->Cell(0, 5, pdfTexto('Generado el: ' . date('d/m/Y H:i')), 0, 1, 'L');

        // Asegurar que la tabla empiece debajo del logo
        $finEncabezadoY = max($this->GetY() + 3, $inicioY + $anchoLogo + 4);
        $this->SetY($finEncabezadoY);

        // Encabezado de la tabla (ancho total en A4 horizontal = 277 mm con márgenes de 10 mm)
        $this->SetFont('Arial', 'B', 8.5);
        $this->SetFillColor(231, 76, 60);
        $this->SetTextColor(255, 255, 255);
        $this->Cell(12, 8, 'ID', 1, 0, 'C', true);
        $this->Cell(28, 8, pdfTexto('Código'), 1, 0, 'C', true);
        $this->Cell(72, 8, 'Nombre', 1, 0, 'L', true);
        $this->Cell(46, 8, pdfTexto('Categoría'), 1, 0, 'L', true);
        $this->Cell(30, 8, 'Marca', 1, 0, 'L', true);
        $this->Cell(24, 8, 'P. Venta', 1, 0, 'R', true);
        $this->Cell(18, 8, 'Stock', 1, 0, 'C', true);
        $this->Cell(25, 8, 'Estado', 1, 1, 'C', true);
    }

    public function Footer() {
        $this->SetY(-13);
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(110, 110, 110);
        $this->Cell(0, 8, pdfTexto('Página ' . $this->PageNo() . ' de {nb}'), 0, 0, 'C');
    }
}

$productos = obtenerProductos($conexion);

$pdf = new PDFProductos('L', 'mm', 'A4');
$pdf->SetMargins(10, 10, 10);
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetFont('Arial', '', 8.5);
$pdf->SetTextColor(33, 37, 41);

$fill = false;
foreach ($productos as $prod) {
    $pdf->SetFillColor($fill ? 245 : 255, $fill ? 247 : 255, $fill ? 250 : 255);

    $nombreCorto = mb_strimwidth((string)$prod['nombre'], 0, 44, '...');
    $catCorta    = mb_strimwidth((string)$prod['categoria'], 0, 27, '...');
    $marcaCorta  = mb_strimwidth((string)$prod['marca'], 0, 17, '...');

    $pdf->Cell(12, 7, (int)$prod['id'], 1, 0, 'C', $fill);
    $pdf->Cell(28, 7, pdfTexto($prod['codigo_barras']), 1, 0, 'C', $fill);
    $pdf->Cell(72, 7, pdfTexto($nombreCorto), 1, 0, 'L', $fill);
    $pdf->Cell(46, 7, pdfTexto($catCorta), 1, 0, 'L', $fill);
    $pdf->Cell(30, 7, pdfTexto($marcaCorta), 1, 0, 'L', $fill);
    $pdf->Cell(24, 7, '$' . number_format((float)$prod['precio_venta'], 2), 1, 0, 'R', $fill);
    $pdf->Cell(18, 7, (int)$prod['stock'], 1, 0, 'C', $fill);
    $pdf->Cell(25, 7, pdfTexto($prod['estado']), 1, 1, 'C', $fill);

    $fill = !$fill;
}

$nombrePdf = 'reporte_productos_' . date('Y-m-d_His') . '.pdf';
$pdf->Output('I', $nombrePdf);
exit;