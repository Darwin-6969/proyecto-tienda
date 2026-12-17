<?php
// exportar_precios_pdf.php  ->  LISTA DE PRECIOS en PDF, agrupada por categoría
require_once 'includes/auth.php';
requerirLogin();
require_once 'config/conexion.php';
require_once 'includes/funciones.php';
require_once 'libs/fpdf/fpdf.php';

function pdfTexto($texto) {
    return mb_convert_encoding((string)($texto ?? ''), 'ISO-8859-1', 'UTF-8');
}

class PDFPrecios extends FPDF {
    private $rutaLogo = __DIR__ . '/img/logo.png';

    // Paleta: cada categoría usa un color distinto (se repite si hay más de 6)
    public $paleta = [
        [31, 63, 191],   // azul
        [142, 79, 208],  // morado
        [14, 116, 144],  // turquesa
        [22, 163, 74],   // verde
        [217, 119, 6],   // naranja
        [190, 24, 93],   // magenta
    ];

    // Encabezado de TODAS las páginas: logo + nombre + título del reporte
    public function Header() {
        $inicioY = $this->GetY();
        $anchoLogo = 20;

        if (is_file($this->rutaLogo)) {
            $this->Image($this->rutaLogo, 10, $inicioY, $anchoLogo);
        }

        $xTexto = 10 + $anchoLogo + 4;
        $this->SetXY($xTexto, $inicioY + 1);
        $this->SetFont('Arial', 'B', 15);
        $this->SetTextColor(31, 63, 191);
        $this->Cell(0, 7, pdfTexto('AZTECA TECH'), 0, 1, 'L');

        $this->SetX($xTexto);
        $this->SetFont('Arial', 'B', 11);
        $this->SetTextColor(44, 62, 80);
        $this->Cell(0, 6, pdfTexto('LISTA DE PRECIOS'), 0, 1, 'L');

        $this->SetX($xTexto);
        $this->SetFont('Arial', 'I', 8.5);
        $this->SetTextColor(110, 110, 110);
        $this->Cell(0, 5, pdfTexto('Vigente al ' . date('d/m/Y') . '  |  PVP incluye IVA del ' . round(TASA_IVA * 100) . '% (cuando el producto lo paga)'), 0, 1, 'L');

        // línea separadora
        $y = $inicioY + $anchoLogo + 3;
        $this->SetDrawColor(200, 205, 220);
        $this->Line(10, $y, 200, $y);
        $this->SetY($y + 5);
    }

    public function Footer() {
        $this->SetY(-13);
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(110, 110, 110);
        $this->Cell(0, 8, pdfTexto('Página ' . $this->PageNo() . ' de {nb}'), 0, 0, 'C');
    }

    // Barra de categoría + cabecera de columnas
    public function CabeceraCategoria($nombre, $cantidad, $indice, $continuacion = false) {
        $c = $this->paleta[$indice % count($this->paleta)];

        $titulo = mb_strtoupper($nombre, 'UTF-8') . ($continuacion ? '  (continuación)' : '');
        $this->SetFillColor($c[0], $c[1], $c[2]);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Arial', 'B', 11);
        $this->Cell(130, 8, pdfTexto($titulo), 0, 0, 'L', true);
        $this->SetFont('Arial', '', 8.5);
        $this->Cell(60, 8, pdfTexto($cantidad . ($cantidad == 1 ? ' producto' : ' productos')), 0, 1, 'R', true);

        // columnas (ancho total = 190 mm)
        $this->SetFillColor(236, 240, 250);
        $this->SetTextColor(44, 62, 80);
        $this->SetDrawColor(210, 215, 230);
        $this->SetFont('Arial', 'B', 8);
        $this->Cell(26, 6, pdfTexto('Código'), 1, 0, 'C', true);
        $this->Cell(70, 6, 'Producto', 1, 0, 'L', true);
        $this->Cell(26, 6, 'Marca', 1, 0, 'L', true);
        $this->Cell(22, 6, 'Precio', 1, 0, 'R', true);
        $this->Cell(18, 6, 'IVA', 1, 0, 'R', true);
        $this->Cell(28, 6, 'PVP', 1, 1, 'R', true);
    }

    public function Limite() {
        return $this->GetPageHeight() - 18; // deja espacio para el pie de página
    }
}

$grupos = obtenerListaPrecios($conexion);

$pdf = new PDFPrecios('P', 'mm', 'A4');
$pdf->SetMargins(10, 10, 10);
$pdf->SetAutoPageBreak(false);   // los saltos de página se controlan a mano
$pdf->AliasNbPages();
$pdf->AddPage();

$altoFila = 7;
$totalProductos = 0;
$indice = 0;

if (empty($grupos)) {
    $pdf->SetFont('Arial', 'I', 11);
    $pdf->SetTextColor(110, 110, 110);
    $pdf->Cell(0, 10, pdfTexto('No hay productos para mostrar.'), 0, 1, 'C');
}

foreach ($grupos as $categoria => $items) {
    // La barra + cabecera + al menos una fila deben caber juntas; si no, nueva página
    if ($pdf->GetY() + 8 + 6 + $altoFila > $pdf->Limite()) {
        $pdf->AddPage();
    }
    $pdf->CabeceraCategoria($categoria, count($items), $indice);

    $fill = false;
    foreach ($items as $p) {
        if ($pdf->GetY() + $altoFila > $pdf->Limite()) {
            $pdf->AddPage();
            $pdf->CabeceraCategoria($categoria, count($items), $indice, true);
            $fill = false;
        }

        $precio = (float)$p['precio_venta'];
        $iva    = ((int)$p['paga_iva'] === 1) ? round($precio * TASA_IVA, 2) : 0.0;
        $pvp    = $precio + $iva;

        $pdf->SetFillColor($fill ? 247 : 255, $fill ? 249 : 255, $fill ? 252 : 255);
        $pdf->SetTextColor(33, 37, 41);
        $pdf->SetDrawColor(225, 229, 240);
        $pdf->SetFont('Arial', '', 8.5);
        $pdf->Cell(26, $altoFila, pdfTexto($p['codigo_barras']), 1, 0, 'C', $fill);
        $pdf->Cell(70, $altoFila, pdfTexto(mb_strimwidth((string)$p['nombre'], 0, 40, '...')), 1, 0, 'L', $fill);
        $pdf->Cell(26, $altoFila, pdfTexto(mb_strimwidth((string)$p['marca'], 0, 15, '...')), 1, 0, 'L', $fill);
        $pdf->Cell(22, $altoFila, '$' . number_format($precio, 2), 1, 0, 'R', $fill);
        $pdf->Cell(18, $altoFila, '$' . number_format($iva, 2), 1, 0, 'R', $fill);
        $pdf->SetFont('Arial', 'B', 8.5);
        $pdf->Cell(28, $altoFila, '$' . number_format($pvp, 2), 1, 1, 'R', $fill);

        $fill = !$fill;
        $totalProductos++;
    }

    $pdf->Ln(6);   // espacio entre categorías
    $indice++;
}

// Nota final
if (!empty($grupos)) {
    if ($pdf->GetY() + 14 > $pdf->Limite()) {
        $pdf->AddPage();
    }
    $pdf->SetFont('Arial', 'B', 9);
    $pdf->SetTextColor(44, 62, 80);
    $pdf->Cell(0, 6, pdfTexto('Total de productos en la lista: ' . $totalProductos), 0, 1, 'L');
    $pdf->SetFont('Arial', 'I', 8);
    $pdf->SetTextColor(110, 110, 110);
    $pdf->MultiCell(0, 4.5, pdfTexto('Los precios están sujetos a cambios sin previo aviso. No incluye productos suspendidos. PVP = Precio + IVA.'), 0, 'L');
}

$pdf->Output('I', 'lista_precios_' . date('Y-m-d') . '.pdf');
exit;
