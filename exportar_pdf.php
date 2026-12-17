<?php
// exportar_pdf.php
require_once 'includes/auth.php';
requerirLogin();
require_once 'config/conexion.php';
require_once 'includes/funciones.php';
require_once 'libs/fpdf/fpdf.php';

function pdfTexto($texto) {
    return mb_convert_encoding((string)($texto ?? ''), 'ISO-8859-1', 'UTF-8');
}

class PDFProductos extends FPDF {
    private $rutaLogo = 'img/logo.png';
    private $nombreInstitucion = 'INSTITUTO / TIENDA PROY_TIENDA';
    private $subtituloInstitucion = 'Reporte General de Productos e Inventario';

    // Si es false, el Header solo dibuja logo y títulos (sin cabecera de tabla).
    // Se usa cuando la última página lleva únicamente el bloque de firmas.
    public $conTabla = true;

    public function Header() {
        $inicioY = $this->GetY();
        $anchoLogo = 22;

        // Logo (se repite en TODAS las páginas)
        if (is_file($this->rutaLogo)) {
            $ext = strtolower(pathinfo($this->rutaLogo, PATHINFO_EXTENSION));
            if (in_array($ext, ['png', 'jpg', 'jpeg'], true)) {
                $this->Image($this->rutaLogo, 10, $inicioY, $anchoLogo);
            }
        }

        // Título al lado del logo (también en todas las páginas)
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

        $finEncabezadoY = max($this->GetY() + 3, $inicioY + $anchoLogo + 4);
        $this->SetY($finEncabezadoY);

        if (!$this->conTabla) {
            return;
        }

        // Cabecera de la tabla (se repite en cada página). Ancho total = 255 mm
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

    // Bloque de firmas al final del reporte
    public function BloqueFirmas() {
        $alto = 68; // altura aproximada del bloque

        // Si no cabe en la página actual, pasa a una nueva (solo con logo y título)
        if ($this->GetY() + $alto > $this->GetPageHeight() - 20) {
            $this->conTabla = false;
            $this->AddPage();
        }

        $this->SetAutoPageBreak(false);
        $this->Ln(6);

        // Barra de título
        $this->SetFont('Arial', 'B', 10);
        $this->SetFillColor(44, 62, 80);
        $this->SetTextColor(255, 255, 255);
        $this->Cell(277, 7, pdfTexto('FIRMAS DE RESPONSABILIDAD'), 0, 1, 'C', true);

        // Nota de conformidad
        $this->Ln(2);
        $this->SetFont('Arial', 'I', 8.5);
        $this->SetTextColor(90, 90, 90);
        $this->Cell(277, 5, pdfTexto('Con su firma, los responsables certifican que el inventario detallado en este reporte corresponde a la fecha de emisión.'), 0, 1, 'C');

        // Espacio para firmar
        $this->Ln(16);
        $y = $this->GetY();

        $firmas = [
            ['Elaborado por',  'Responsable de Inventario'],
            ['Revisado por',   'Jefe de Bodega / Contabilidad'],
            ['Aprobado por',   'Gerente General'],
        ];

        $ancho = 85;
        $separacion = 11;
        foreach ($firmas as $i => $f) {
            $x = 10 + $i * ($ancho + $separacion);

            $this->SetDrawColor(60, 60, 60);
            $this->Line($x, $y, $x + $ancho, $y);

            $this->SetXY($x, $y + 1);
            $this->SetFont('Arial', 'B', 9.5);
            $this->SetTextColor(44, 62, 80);
            $this->Cell($ancho, 5, pdfTexto($f[0]), 0, 2, 'C');

            $this->SetFont('Arial', '', 8.5);
            $this->SetTextColor(80, 80, 80);
            $this->Cell($ancho, 5, pdfTexto($f[1]), 0, 2, 'C');
            $this->Cell($ancho, 5, pdfTexto('Nombre y C.I.: ____________________'), 0, 2, 'L');
            $this->Cell($ancho, 5, pdfTexto('Fecha: ____ / ____ / ________'), 0, 2, 'L');
        }

        $this->SetAutoPageBreak(true, 20);
    }
}

$productos = obtenerProductos($conexion);
// La consulta viene ordenada por id DESC; en el reporte se muestra de menor a mayor
$productos = array_reverse($productos);

$pdf = new PDFProductos('L', 'mm', 'A4');
$pdf->SetMargins(10, 10, 10);
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetFont('Arial', '', 8.5);
$pdf->SetTextColor(33, 37, 41);

$fill = false;
$totalStock = 0;
$valorVenta = 0.0;

foreach ($productos as $prod) {
    $pdf->SetFillColor($fill ? 245 : 255, $fill ? 247 : 255, $fill ? 250 : 255);
    $pdf->SetTextColor(33, 37, 41);
    $pdf->SetFont('Arial', '', 8.5);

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

    $totalStock += (int)$prod['stock'];
    $valorVenta += (float)$prod['precio_venta'] * (int)$prod['stock'];
    $fill = !$fill;
}

// Fila de totales
$pdf->SetFont('Arial', 'B', 8.5);
$pdf->SetFillColor(236, 240, 241);
$pdf->SetTextColor(33, 37, 41);
$pdf->Cell(188, 8, pdfTexto('TOTAL: ' . count($productos) . ' productos   |   Valor inventario a precio de venta: $' . number_format($valorVenta, 2)), 1, 0, 'R', true);
$pdf->Cell(24, 8, '', 1, 0, 'C', true);
$pdf->Cell(18, 8, $totalStock, 1, 0, 'C', true);
$pdf->Cell(25, 8, '', 1, 1, 'C', true);

// Apartado de firmas
$pdf->BloqueFirmas();

$nombrePdf = 'reporte_productos_' . date('Y-m-d_His') . '.pdf';
$pdf->Output('I', $nombrePdf);
exit;