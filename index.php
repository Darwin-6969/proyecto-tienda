<?php
// index.php
require_once 'includes/auth.php';
requerirLogin();            // solo usuarios con sesión iniciada
require_once 'config/conexion.php';
require_once 'includes/funciones.php';

$categorias = obtenerCategorias($conexion);
$marcas = obtenerMarcas($conexion);
$flash = tomarFlash();     // mensaje de bienvenida / aviso del inicio de sesión
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo escapar(tokenCsrf()); ?>">
    <title>Azteca Tech | Gestión de Productos</title>
    <link rel="icon" type="image/png" href="img/logo.png">
    <!-- Tipografía moderna -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- DataTables Bootstrap 5 CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">
    <!-- Estilos propios -->
    <link rel="stylesheet" href="css/styles.css">
</head>

<body>

    <!-- ================= BARRA SUPERIOR ================= -->
    <nav class="topbar">
        <div class="container d-flex align-items-center justify-content-between">
            <a href="index.php" class="brand d-flex align-items-center text-decoration-none">
                <img src="img/logo.png" alt="Azteca Tech" class="brand-logo">
                <span class="brand-text">
                    <strong>Azteca Tech</strong>
                    <small>Innovación en acción</small>
                </span>
            </a>
            <div class="topbar-nav">
                <a href="index.php" class="topbar-link active"><i class="bi bi-box-seam me-1"></i>Inventario</a>
                <a href="importar.php" class="topbar-link"><i class="bi bi-cloud-arrow-up-fill me-1"></i>Importar datos</a>
                <?php echo authTopbarUsuarioHtml(); ?>
            </div>
        </div>
    </nav>

    <main class="container pb-5">

        <!-- ================= CARRUSEL HERO ================= -->
        <section class="hero-carousel mt-4 mb-4">
            <div id="carouselTienda" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="5000" data-bs-pause="hover">
                <div class="carousel-indicators">
                    <button type="button" data-bs-target="#carouselTienda" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Slide 1"></button>
                    <button type="button" data-bs-target="#carouselTienda" data-bs-slide-to="1" aria-label="Slide 2"></button>
                    <button type="button" data-bs-target="#carouselTienda" data-bs-slide-to="2" aria-label="Slide 3"></button>
                </div>

                <div class="carousel-inner">
                    <!-- Slide 1 -->
                    <div class="carousel-item active">
                        <div class="hero-slide hero-1">
                            <div class="row align-items-center g-4 w-100">
                                <div class="col-lg-6 hero-text">
                                    <span class="hero-badge"><i class="bi bi-lightning-charge-fill me-1"></i>Tecnología</span>
                                    <h1>Tecnología y Cómputo</h1>
                                    <p>Laptops, monitores, periféricos y accesorios gamer para trabajar, estudiar y jugar al máximo nivel.</p>
                                    <a href="#seccionInventario" class="btn btn-hero">Ver inventario <i class="bi bi-arrow-right ms-1"></i></a>
                                </div>
                                <div class="col-lg-6">
                                    <div class="hero-img-wrap">
                                        <img src="img/img1.png" alt="Tecnología y cómputo">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Slide 2 -->
                    <div class="carousel-item">
                        <div class="hero-slide hero-2">
                            <div class="row align-items-center g-4 w-100">
                                <div class="col-lg-6 hero-text">
                                    <span class="hero-badge"><i class="bi bi-house-heart-fill me-1"></i>Hogar</span>
                                    <h1>Hogar y Línea Blanca</h1>
                                    <p>Lavadoras, secadoras y electrodomésticos de las mejores marcas para facilitar tu día a día.</p>
                                    <a href="#seccionInventario" class="btn btn-hero">Ver inventario <i class="bi bi-arrow-right ms-1"></i></a>
                                </div>
                                <div class="col-lg-6">
                                    <div class="hero-img-wrap">
                                        <img src="img/img2.png" alt="Hogar y línea blanca">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Slide 3 -->
                    <div class="carousel-item">
                        <div class="hero-slide hero-3">
                            <div class="row align-items-center g-4 w-100">
                                <div class="col-lg-6 hero-text">
                                    <span class="hero-badge"><i class="bi bi-snow2 me-1"></i>Refrigeración</span>
                                    <h1>Refrigeración y Cocina</h1>
                                    <p>Refrigeradoras eficientes con tecnología Inverter y diseño moderno para tu cocina.</p>
                                    <a href="#seccionInventario" class="btn btn-hero">Ver inventario <i class="bi bi-arrow-right ms-1"></i></a>
                                </div>
                                <div class="col-lg-6">
                                    <div class="hero-img-wrap">
                                        <img src="img/img3.png" alt="Refrigeración y cocina">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <button class="carousel-control-prev" type="button" data-bs-target="#carouselTienda" data-bs-slide="prev">
                    <i class="bi bi-chevron-left" aria-hidden="true"></i>
                    <span class="visually-hidden">Anterior</span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#carouselTienda" data-bs-slide="next">
                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    <span class="visually-hidden">Siguiente</span>
                </button>
            </div>
        </section>

        <!-- ================= TARJETAS DE RESUMEN ================= -->
        <section class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <div class="stat-icon stat-blue"><i class="bi bi-box-seam-fill"></i></div>
                    <div>
                        <span class="stat-label">Productos</span>
                        <strong class="stat-value" id="statTotal">0</strong>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <div class="stat-icon stat-purple"><i class="bi bi-stack"></i></div>
                    <div>
                        <span class="stat-label">Unidades en stock</span>
                        <strong class="stat-value" id="statUnidades">0</strong>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <div class="stat-icon stat-red"><i class="bi bi-exclamation-triangle-fill"></i></div>
                    <div>
                        <span class="stat-label">Stock bajo</span>
                        <strong class="stat-value" id="statBajo">0</strong>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <div class="stat-icon stat-green"><i class="bi bi-currency-dollar"></i></div>
                    <div>
                        <span class="stat-label">Valor del inventario</span>
                        <strong class="stat-value" id="statValor">$0.00</strong>
                    </div>
                </div>
            </div>
        </section>

        <!-- ================= INVENTARIO ================= -->
        <section id="seccionInventario" class="panel-card">
            <div class="panel-head">
                <div>
                    <h2 class="panel-title"><i class="bi bi-box-seam"></i> Inventario de productos</h2>
                    <p class="panel-sub mb-0">Administra, busca y exporta todo tu catálogo en un solo lugar.</p>
                </div>
                <div class="panel-actions d-flex flex-wrap gap-2">
                    <a href="importar.php" class="btn btn-soft btn-soft-info">
                        <i class="bi bi-cloud-arrow-up-fill me-1"></i> Importar datos
                    </a>
                    <button type="button" class="btn btn-brand" id="btnAbrirCrear">
                        <i class="bi bi-plus-lg me-1"></i> Nuevo producto
                    </button>
                </div>
            </div>

            <!-- ============ REPORTES ============ -->
            <div class="reportes-bar">
                <span class="reportes-title"><i class="bi bi-printer-fill me-1"></i> Reportes</span>

                <div class="reporte-item">
                    <span class="reporte-label"><i class="bi bi-box-seam-fill"></i> Lista de productos</span>
                    <div class="reporte-btns">
                        <a href="exportar_pdf.php" target="_blank" class="btn btn-soft btn-soft-danger">
                            <i class="bi bi-file-earmark-pdf-fill me-1"></i> PDF
                        </a>
                        <a href="exportar_excel.php" class="btn btn-soft btn-soft-success">
                            <i class="bi bi-file-earmark-excel-fill me-1"></i> Excel
                        </a>
                    </div>
                </div>

                <div class="reporte-item">
                    <span class="reporte-label"><i class="bi bi-tags-fill"></i> Lista de precios</span>
                    <div class="reporte-btns">
                        <a href="exportar_precios_pdf.php" target="_blank" class="btn btn-soft btn-soft-danger">
                            <i class="bi bi-file-earmark-pdf-fill me-1"></i> PDF
                        </a>
                        <a href="exportar_precios_excel.php" class="btn btn-soft btn-soft-success">
                            <i class="bi bi-file-earmark-excel-fill me-1"></i> Excel
                        </a>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table id="tablaProductos" class="table table-modern align-middle w-100">
                    <thead>
                        <tr>
                            <th>Imagen</th>
                            <th>Código</th>
                            <th>Nombre</th>
                            <th>Categoría</th>
                            <th>Marca</th>
                            <th>Precio Venta</th>
                            <th>Stock</th>
                            <th>Estado</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container text-center">
            <img src="img/logo.png" alt="" class="footer-logo">
            <span>© <?php echo date('Y'); ?> Azteca Tech · Innovación en acción</span>
        </div>
    </footer>

    <!-- ================= MODAL CREAR PRODUCTO ================= -->
    <div class="modal fade" id="modalCrear" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <form id="formCrearProducto" enctype="multipart/form-data">
                    <input type="hidden" name="accion" value="crear">
                    <div class="modal-header modal-head-primary">
                        <h5 class="modal-title"><i class="bi bi-plus-circle-fill me-1"></i> Registrar Nuevo Producto</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Código de Barras:</label>
                                <input type="text" class="form-control" name="codigo_barras" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nombre:</label>
                                <input type="text" class="form-control" name="nombre" required>
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label">Descripción:</label>
                                <textarea class="form-control" name="descripcion" rows="2"></textarea>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Precio Compra:</label>
                                <input type="number" step="0.01" min="0" class="form-control" name="precio_compra" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Precio Venta:</label>
                                <input type="number" step="0.01" min="0" class="form-control" name="precio_venta" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Stock:</label>
                                <input type="number" min="0" class="form-control" name="stock" value="0" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Stock Mínimo:</label>
                                <input type="number" min="0" class="form-control" name="stock_minimo" value="5" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Fecha Elaboración:</label>
                                <input type="date" class="form-control" name="fecha_elab">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Paga IVA:</label>
                                <select class="form-select" name="paga_iva">
                                    <option value="1" selected>Sí (1)</option>
                                    <option value="0">No (0)</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Categoría:</label>
                                <select class="form-select" name="categoria_id" required>
                                    <option value="">Seleccione...</option>
                                    <?php foreach ($categorias as $cat): ?>
                                        <option value="<?php echo (int)$cat['id']; ?>"><?php echo htmlspecialchars($cat['nombre']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Marca:</label>
                                <select class="form-select" name="marca_id" required>
                                    <option value="">Seleccione...</option>
                                    <?php foreach ($marcas as $mar): ?>
                                        <option value="<?php echo (int)$mar['id']; ?>"><?php echo htmlspecialchars($mar['nombre']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Estado:</label>
                                <select class="form-select" name="estado">
                                    <option value="activo" selected>activo</option>
                                    <option value="inagotable">inagotable</option>
                                    <option value="suspendido">suspendido</option>
                                </select>
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label">Imagen:</label>
                                <input type="file" class="form-control" name="imagen" accept="image/*">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-brand">Guardar Producto</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ================= MODAL VER PRODUCTO ================= -->
    <div class="modal fade" id="modalVer" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header modal-head-info">
                    <h5 class="modal-title"><i class="bi bi-eye-fill me-1"></i> Detalle del Producto</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="row align-items-center">
                        <div class="col-md-4 text-center mb-3 mb-md-0">
                            <img id="verImagen" src="img/default.png" alt="Imagen del producto" class="img-producto-detalle shadow-sm">
                        </div>
                        <div class="col-md-8">
                            <p class="mb-2"><strong>Código de Barras:</strong> <span id="verCodigo" class="badge bg-secondary"></span></p>
                            <p class="mb-2"><strong>Nombre:</strong> <span id="verNombre"></span></p>
                            <p class="mb-2"><strong>Descripción:</strong> <span id="verDescripcion"></span></p>
                            <p class="mb-2"><strong>Precio Compra:</strong> $<span id="verPrecioCompra"></span></p>
                            <p class="mb-2"><strong>Precio Venta:</strong> <span class="text-success fw-bold">$<span id="verPrecioVenta"></span></span></p>
                            <p class="mb-2"><strong>Stock / Mínimo:</strong> <span id="verStock"></span> / <span id="verStockMinimo"></span></p>
                            <p class="mb-2"><strong>Fecha Elaboración:</strong> <span id="verFechaElab"></span></p>
                            <p class="mb-2"><strong>Paga IVA:</strong> <span id="verPagaIva"></span></p>
                            <p class="mb-2"><strong>Categoría:</strong> <span id="verCategoria"></span></p>
                            <p class="mb-2"><strong>Marca:</strong> <span id="verMarca"></span></p>
                            <p class="mb-0"><strong>Estado:</strong> <span id="verEstado" class="badge bg-primary"></span></p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- ================= MODAL EDITAR PRODUCTO ================= -->
    <div class="modal fade" id="modalEditar" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <form id="formEditarProducto" enctype="multipart/form-data">
                    <input type="hidden" name="accion" value="editar">
                    <input type="hidden" name="id" id="editId">

                    <div class="modal-header modal-head-warning">
                        <h5 class="modal-title"><i class="bi bi-pencil-square me-1"></i> Editar Producto</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Código de Barras:</label>
                                <input type="text" class="form-control" name="codigo_barras" id="editCodigoBarras" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nombre:</label>
                                <input type="text" class="form-control" name="nombre" id="editNombre" required>
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label">Descripción:</label>
                                <textarea class="form-control" name="descripcion" id="editDescripcion" rows="2"></textarea>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Precio Compra:</label>
                                <input type="number" step="0.01" min="0" class="form-control" name="precio_compra" id="editPrecioCompra" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Precio Venta:</label>
                                <input type="number" step="0.01" min="0" class="form-control" name="precio_venta" id="editPrecioVenta" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Stock:</label>
                                <input type="number" min="0" class="form-control" name="stock" id="editStock" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Stock Mínimo:</label>
                                <input type="number" min="0" class="form-control" name="stock_minimo" id="editStockMinimo" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Fecha Elaboración:</label>
                                <input type="date" class="form-control" name="fecha_elab" id="editFechaElab">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Paga IVA:</label>
                                <select class="form-select" name="paga_iva" id="editPagaIva">
                                    <option value="1">Sí (1)</option>
                                    <option value="0">No (0)</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Categoría:</label>
                                <select class="form-select" name="categoria_id" id="editCategoriaId" required>
                                    <?php foreach ($categorias as $cat): ?>
                                        <option value="<?php echo (int)$cat['id']; ?>"><?php echo htmlspecialchars($cat['nombre']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Marca:</label>
                                <select class="form-select" name="marca_id" id="editMarcaId" required>
                                    <?php foreach ($marcas as $mar): ?>
                                        <option value="<?php echo (int)$mar['id']; ?>"><?php echo htmlspecialchars($mar['nombre']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Estado:</label>
                                <select class="form-select" name="estado" id="editEstado">
                                    <option value="activo">activo</option>
                                    <option value="inagotable">inagotable</option>
                                    <option value="suspendido">suspendido</option>
                                </select>
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label d-block">Imagen Actual:</label>
                                <img id="editImagenPreview" src="img/default.png" alt="Imagen actual" class="rounded mb-2 shadow-sm" style="width: 64px; height: 64px; object-fit: cover;">
                                <label class="form-label d-block">Cambiar Imagen (Opcional):</label>
                                <input type="file" class="form-control" name="imagen" accept="image/*">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-warning text-dark fw-semibold">Actualizar Producto</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- 1. jQuery JS -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <!-- 2. Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- 3. DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
    <!-- 4. SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        // Seguridad: token CSRF en todas las peticiones AJAX y salida si la sesión expira
        $.ajaxSetup({ headers: { 'X-CSRF-Token': $('meta[name="csrf-token"]').attr('content') } });
        $(document).ajaxError(function(evento, xhr) {
            if (xhr.status === 401) {
                window.location.href = 'login.php?motivo=expirada';
            }
        });
        <?php if ($flash): ?>
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: <?php echo json_encode($flash['tipo'] === 'warning' ? 'warning' : 'success'); ?>,
            title: <?php echo json_encode($flash['texto'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
            showConfirmButton: false,
            timer: <?php echo $flash['tipo'] === 'warning' ? 9000 : 5000; ?>,
            timerProgressBar: true
        });
        <?php endif; ?>
    </script>

    <script>
        $(document).ready(function() {
            const modalCrear = new bootstrap.Modal(document.getElementById('modalCrear'));
            const modalEditar = new bootstrap.Modal(document.getElementById('modalEditar'));
            const modalVer = new bootstrap.Modal(document.getElementById('modalVer'));

            function escaparHtml(texto) {
                if (texto === null || texto === undefined) return '';
                return String(texto)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function rutaImagen(nombreArchivo) {
    const limpio = nombreArchivo && String(nombreArchivo).trim() !== '' ? String(nombreArchivo).trim() : 'default.png';
    return '/proyecto-tienda/img/' + encodeURIComponent(limpio);
}

            const tabla = $('#tablaProductos').DataTable({
                language: {
                    lengthMenu: "Mostrar _MENU_ registros por página",
                    zeroRecords: "No se encontraron resultados",
                    info: "Mostrando página _PAGE_ de _PAGES_",
                    infoEmpty: "No hay registros disponibles",
                    infoFiltered: "(filtrado de _MAX_ registros totales)",
                    search: "Buscar:",
                    paginate: {
                        first: "Primero",
                        last: "Último",
                        next: "Siguiente",
                        previous: "Anterior"
                    }
                },
                pageLength: 10,
                lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
                order: [],
                columns: [
                    {
                        data: 'imagen',
                        orderable: false,
                        render: function(data, type, row) {
                            return `<img src="${rutaImagen(data)}" alt="${escaparHtml(row.nombre)}" class="img-producto-tabla" onerror="this.src='/proyecto-tienda/img/default.png';">`;
                        }
                    },
                    {
                        data: 'codigo_barras',
                        render: function(data) {
                            return `<span class="badge-soft badge-code">${escaparHtml(data)}</span>`;
                        }
                    },
                    {
                        data: 'nombre',
                        render: function(data) {
                            return `<span class="fw-semibold name-cell">${escaparHtml(data)}</span>`;
                        }
                    },
                    {
                        data: 'categoria',
                        render: function(data) {
                            return escaparHtml(data);
                        }
                    },
                    {
                        data: 'marca',
                        render: function(data) {
                            return escaparHtml(data);
                        }
                    },
                    {
                        data: 'precio_venta',
                        render: function(data) {
                            const num = parseFloat(data || 0).toFixed(2);
                            return `<span class="price-cell">$${num}</span>`;
                        }
                    },
                    {
                        data: null,
                        render: function(data, type, row) {
                            const stock = parseInt(row.stock, 10) || 0;
                            const minimo = row.stock_minimo !== null && row.stock_minimo !== undefined ? (parseInt(row.stock_minimo, 10) || 5) : 5;
                            if (stock <= minimo) {
                                return `<span class="badge-soft badge-danger"><i class="bi bi-arrow-down-short"></i>${stock} · Bajo</span>`;
                            }
                            return `<span class="badge-soft badge-success">${stock}</span>`;
                        }
                    },
                    {
                        data: 'estado',
                        render: function(data) {
                            const est = data || 'activo';
                            let clase = 'badge-info';
                            if (est === 'activo') clase = 'badge-success';
                            if (est === 'suspendido') clase = 'badge-dark';
                            if (est === 'inagotable') clase = 'badge-warning';
                            return `<span class="badge-soft ${clase}">${escaparHtml(est)}</span>`;
                        }
                    },
                    {
                        data: 'id',
                        orderable: false,
                        className: 'text-center',
                        render: function(id) {
                            return `
                                <div class="d-flex justify-content-center gap-1">
                                    <button type="button" class="btn-icon btn-icon-info btn-ver" data-id="${id}" title="Ver detalle">
                                        <i class="bi bi-eye-fill"></i>
                                    </button>
                                    <button type="button" class="btn-icon btn-icon-warning btn-editar" data-id="${id}" title="Editar">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    <button type="button" class="btn-icon btn-icon-danger btn-eliminar" data-id="${id}" title="Eliminar">
                                        <i class="bi bi-trash-fill"></i>
                                    </button>
                                </div>
                            `;
                        }
                    }
                ]
            });

            // Tarjetas de resumen (se calculan con los mismos datos de la tabla)
            function actualizarStats(lista) {
                let unidades = 0, bajo = 0, valor = 0;
                lista.forEach(function(p) {
                    const stock = parseInt(p.stock, 10) || 0;
                    const minimo = p.stock_minimo !== null && p.stock_minimo !== undefined ? (parseInt(p.stock_minimo, 10) || 5) : 5;
                    unidades += stock;
                    if (stock <= minimo) bajo++;
                    valor += (parseFloat(p.precio_venta) || 0) * stock;
                });
                $('#statTotal').text(lista.length.toLocaleString('en-US'));
                $('#statUnidades').text(unidades.toLocaleString('en-US'));
                $('#statBajo').text(bajo.toLocaleString('en-US'));
                $('#statValor').text('$' + valor.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
            }

            function cargarProductos() {
                $.ajax({
                    url: 'ajax_productos.php',
                    type: 'POST',
                    data: { accion: 'listar' },
                    dataType: 'json',
                    success: function(resp) {
                        if (resp.ok) {
                            tabla.clear();
                            tabla.rows.add(resp.data || []);
                            tabla.draw();
                            actualizarStats(resp.data || []);
                        } else {
                            Swal.fire('Error', resp.mensaje || 'No se pudieron cargar los productos.', 'error');
                        }
                    },
                    error: function() {
                        Swal.fire('Error', 'Error de comunicación con el servidor al listar.', 'error');
                    }
                });
            }

            cargarProductos();

            // Abrir modal crear limpio
            $('#btnAbrirCrear').on('click', function() {
                $('#formCrearProducto')[0].reset();
                modalCrear.show();
            });

            // Enviar formulario crear por AJAX
            $('#formCrearProducto').on('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);

                $.ajax({
                    url: 'ajax_productos.php',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    dataType: 'json',
                    success: function(resp) {
                        if (resp.ok) {
                            modalCrear.hide();
                            cargarProductos();
                            Swal.fire({
                                icon: 'success',
                                title: 'Guardado',
                                text: resp.mensaje || 'Producto registrado correctamente.',
                                timer: 1800,
                                showConfirmButton: false
                            });
                        } else {
                            Swal.fire('Atención', resp.mensaje || 'No se pudo guardar el producto.', 'warning');
                        }
                    },
                    error: function() {
                        Swal.fire('Error', 'Error de comunicación al registrar el producto.', 'error');
                    }
                });
            });

            // Ver detalle por AJAX
            $('#tablaProductos tbody').on('click', '.btn-ver', function() {
                const id = $(this).data('id');
                $.ajax({
                    url: 'ajax_productos.php',
                    type: 'POST',
                    data: { accion: 'obtener', id: id },
                    dataType: 'json',
                    success: function(resp) {
                        if (resp.ok && resp.data) {
                            const p = resp.data;
                            $('#verImagen').attr('src', rutaImagen(p.imagen));
                            $('#verCodigo').text(p.codigo_barras);
                            $('#verNombre').text(p.nombre);
                            $('#verDescripcion').text(p.descripcion || 'Sin descripción');
                            $('#verPrecioCompra').text(parseFloat(p.precio_compra || 0).toFixed(2));
                            $('#verPrecioVenta').text(parseFloat(p.precio_venta || 0).toFixed(2));
                            $('#verStock').text(p.stock);
                            $('#verStockMinimo').text(p.stock_minimo ?? 5);
                            $('#verFechaElab').text(p.fecha_elab || 'No registrada');
                            $('#verPagaIva').text(parseInt(p.paga_iva, 10) === 1 ? 'Sí' : 'No');
                            $('#verCategoria').text(p.categoria);
                            $('#verMarca').text(p.marca);
                            $('#verEstado').text(p.estado || 'activo');
                            modalVer.show();
                        } else {
                            Swal.fire('Error', resp.mensaje || 'No se encontró el producto.', 'error');
                        }
                    },
                    error: function() {
                        Swal.fire('Error', 'Error al consultar el detalle del producto.', 'error');
                    }
                });
            });

            // Cargar datos en modal editar por AJAX
            $('#tablaProductos tbody').on('click', '.btn-editar', function() {
                const id = $(this).data('id');
                $.ajax({
                    url: 'ajax_productos.php',
                    type: 'POST',
                    data: { accion: 'obtener', id: id },
                    dataType: 'json',
                    success: function(resp) {
                        if (resp.ok && resp.data) {
                            const p = resp.data;
                            $('#formEditarProducto')[0].reset();
                            $('#editId').val(p.id);
                            $('#editCodigoBarras').val(p.codigo_barras);
                            $('#editNombre').val(p.nombre);
                            $('#editDescripcion').val(p.descripcion || '');
                            $('#editPrecioCompra').val(p.precio_compra);
                            $('#editPrecioVenta').val(p.precio_venta);
                            $('#editStock').val(p.stock);
                            $('#editStockMinimo').val(p.stock_minimo ?? 5);
                            $('#editFechaElab').val(p.fecha_elab || '');
                            $('#editPagaIva').val(parseInt(p.paga_iva, 10) === 0 ? '0' : '1');
                            $('#editCategoriaId').val(p.categoria_id);
                            $('#editMarcaId').val(p.marca_id);
                            $('#editEstado').val(p.estado || 'activo');
                            $('#editImagenPreview').attr('src', rutaImagen(p.imagen));
                            modalEditar.show();
                        } else {
                            Swal.fire('Error', resp.mensaje || 'No se pudo cargar el producto.', 'error');
                        }
                    },
                    error: function() {
                        Swal.fire('Error', 'Error de comunicación al cargar datos de edición.', 'error');
                    }
                });
            });

            // Enviar formulario editar por AJAX
            $('#formEditarProducto').on('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);

                $.ajax({
                    url: 'ajax_productos.php',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    dataType: 'json',
                    success: function(resp) {
                        if (resp.ok) {
                            modalEditar.hide();
                            cargarProductos();
                            Swal.fire({
                                icon: 'success',
                                title: 'Actualizado',
                                text: resp.mensaje || 'Producto actualizado correctamente.',
                                timer: 1800,
                                showConfirmButton: false
                            });
                        } else {
                            Swal.fire('Atención', resp.mensaje || 'No se pudo actualizar el producto.', 'warning');
                        }
                    },
                    error: function() {
                        Swal.fire('Error', 'Error de comunicación al actualizar el producto.', 'error');
                    }
                });
            });

            // Confirmar y eliminar con SweetAlert2 + AJAX
            $('#tablaProductos tbody').on('click', '.btn-eliminar', function() {
                const id = $(this).data('id');

                Swal.fire({
                    title: '¿Eliminar producto?',
                    text: 'Esta acción eliminará el registro y su imagen si aplica.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: 'ajax_productos.php',
                            type: 'POST',
                            data: { accion: 'eliminar', id: id },
                            dataType: 'json',
                            success: function(resp) {
                                if (resp.ok) {
                                    cargarProductos();
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Eliminado',
                                        text: resp.mensaje || 'Producto eliminado correctamente.',
                                        timer: 1600,
                                        showConfirmButton: false
                                    });
                                } else {
                                    Swal.fire('No eliminado', resp.mensaje || 'No se pudo eliminar el producto.', 'error');
                                }
                            },
                            error: function() {
                                Swal.fire('Error', 'Error de comunicación al eliminar el producto.', 'error');
                            }
                        });
                    }
                });
            });
        });
    </script>
</body>

</html>