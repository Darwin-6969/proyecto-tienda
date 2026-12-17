<?php
// importar.php  ->  Apartado "Importar datos" (Excel de una empresa hacia la aplicación)
require_once 'includes/auth.php';
requerirLogin();
require_once 'config/conexion.php';
require_once 'includes/funciones.php';
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo escapar(tokenCsrf()); ?>">
    <title>Azteca Tech | Importar datos</title>
    <link rel="icon" type="image/png" href="img/logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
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
                <a href="index.php" class="topbar-link"><i class="bi bi-box-seam me-1"></i>Inventario</a>
                <a href="importar.php" class="topbar-link active"><i class="bi bi-cloud-arrow-up-fill me-1"></i>Importar datos</a>
                <?php echo authTopbarUsuarioHtml(); ?>
            </div>
        </div>
    </nav>

    <main class="container pb-5 mt-4">

        <section class="panel-card mb-4">
            <div class="panel-head mb-0">
                <div>
                    <h2 class="panel-title"><i class="bi bi-cloud-arrow-up-fill"></i> Importar datos</h2>
                    <p class="panel-sub mb-0">Carga el catálogo de productos de una empresa desde un archivo de Excel. Primero revisas, después confirmas.</p>
                </div>
                <div class="panel-actions">
                    <a href="index.php" class="btn btn-soft btn-soft-info"><i class="bi bi-arrow-left me-1"></i> Volver al inventario</a>
                </div>
            </div>
        </section>

        <!-- ============ PASO 1: PLANTILLA ============ -->
        <section class="panel-card mb-4" id="paso1">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                    <span class="step-num">1</span>
                    <div>
                        <h3 class="step-title mb-1">Descarga la plantilla</h3>
                        <p class="panel-sub mb-0">Incluye las columnas, listas desplegables con tus categorías y marcas, y una hoja de instrucciones. Si la empresa ya tiene su propio Excel, también puedes subirlo: se reconocen nombres de columna comunes (SKU, Costo, PVP, Existencias...).</p>
                    </div>
                </div>
                <a href="plantilla_importacion.php" class="btn btn-soft btn-soft-success flex-shrink-0">
                    <i class="bi bi-file-earmark-excel-fill me-1"></i> Descargar plantilla
                </a>
            </div>
        </section>

        <!-- ============ PASO 2: SUBIR ============ -->
        <section class="panel-card mb-4" id="paso2">
            <div class="d-flex align-items-center gap-3 mb-3">
                <span class="step-num">2</span>
                <div>
                    <h3 class="step-title mb-1">Sube el archivo Excel</h3>
                    <p class="panel-sub mb-0">Formatos .xlsx o .xls · máximo 5 MB y 5000 productos.</p>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-lg-7">
                    <label for="inputArchivo" class="dropzone" id="dropzone">
                        <i class="bi bi-file-earmark-arrow-up dropzone-icon"></i>
                        <strong id="dropTitulo">Arrastra tu Excel aquí o haz clic para elegirlo</strong>
                        <span id="dropSub" class="text-muted small">Se analizará sin guardar nada hasta que confirmes.</span>
                    </label>
                    <input type="file" id="inputArchivo" accept=".xlsx,.xls" class="d-none">
                </div>
                <div class="col-lg-5">
                    <div class="opciones-box">
                        <p class="opciones-title"><i class="bi bi-sliders me-1"></i> Opciones de importación</p>

                        <p class="form-label mb-1">Si el código de barras ya existe:</p>
                        <div class="form-check mb-1">
                            <input class="form-check-input" type="radio" name="duplicados" id="dupOmitir" value="omitir" checked>
                            <label class="form-check-label" for="dupOmitir">Omitir (no modificar el producto actual)</label>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="radio" name="duplicados" id="dupActualizar" value="actualizar">
                            <label class="form-check-label" for="dupActualizar">Actualizar con los datos del Excel</label>
                        </div>

                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="crearCatalogos" checked>
                            <label class="form-check-label" for="crearCatalogos">Crear categorías y marcas nuevas automáticamente</label>
                        </div>
                    </div>
                </div>
            </div>

            <div id="cargando" class="text-center py-4 d-none">
                <div class="spinner-border text-primary" role="status"></div>
                <p class="mt-2 mb-0 text-muted">Analizando archivo...</p>
            </div>
        </section>

        <!-- ============ PASO 3: REVISIÓN ============ -->
        <section class="panel-card mb-4 d-none" id="paso3">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
                <div class="d-flex align-items-center gap-3">
                    <span class="step-num">3</span>
                    <div>
                        <h3 class="step-title mb-1">Revisa y confirma</h3>
                        <p class="panel-sub mb-0">Archivo: <strong id="nombreArchivo"></strong> · Hoja: <span id="nombreHoja"></span></p>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-secondary-soft" id="btnCancelar"><i class="bi bi-x-lg me-1"></i> Cancelar</button>
                    <button type="button" class="btn btn-brand" id="btnConfirmar"><i class="bi bi-check2-circle me-1"></i> Confirmar importación</button>
                </div>
            </div>

            <div class="row g-3 mb-3" id="resumenCards"></div>

            <div class="filtros mb-2" id="filtros">
                <button type="button" class="filtro active" data-filtro="todos">Todos</button>
                <button type="button" class="filtro" data-filtro="nuevo">Nuevos</button>
                <button type="button" class="filtro" data-filtro="actualizar">Por actualizar</button>
                <button type="button" class="filtro" data-filtro="omitir">Omitidos</button>
                <button type="button" class="filtro" data-filtro="error">Con errores</button>
            </div>

            <div class="tabla-import-wrap">
                <table class="table table-modern align-middle w-100 mb-0" id="tablaImport">
                    <thead>
                        <tr>
                            <th>Fila</th>
                            <th>Estado</th>
                            <th>Código</th>
                            <th>Nombre</th>
                            <th>Categoría</th>
                            <th>Marca</th>
                            <th class="text-end">P. venta</th>
                            <th class="text-end">Stock</th>
                            <th>Observaciones</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
            <p class="panel-sub mt-2 mb-0"><i class="bi bi-info-circle me-1"></i>Las filas con errores no se importan; el resto sí. Corrige el Excel y vuelve a subirlo para incluirlas.</p>
        </section>

        <!-- ============ PASO 4: RESULTADO ============ -->
        <section class="panel-card mb-4 d-none" id="paso4">
            <div class="text-center py-3">
                <div class="resultado-icon"><i class="bi bi-check-circle-fill"></i></div>
                <h3 class="step-title mt-2">Importación finalizada</h3>
                <div class="row g-3 justify-content-center my-3" id="resultadoCards"></div>
                <div id="resultadoErrores" class="text-start mt-3"></div>
                <div class="d-flex flex-wrap justify-content-center gap-2 mt-3">
                    <a href="index.php" class="btn btn-brand"><i class="bi bi-box-seam me-1"></i> Ver inventario</a>
                    <button type="button" class="btn btn-secondary-soft" id="btnOtra"><i class="bi bi-arrow-repeat me-1"></i> Importar otro archivo</button>
                </div>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container text-center">
            <img src="img/logo.png" alt="" class="footer-logo">
            <span>© <?php echo date('Y'); ?> Azteca Tech · Innovación en acción</span>
        </div>
    </footer>

    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        // Seguridad: token CSRF en todas las peticiones AJAX y salida si la sesión expira
        $.ajaxSetup({ headers: { 'X-CSRF-Token': $('meta[name="csrf-token"]').attr('content') } });
        $(document).ajaxError(function(evento, xhr) {
            if (xhr.status === 401) {
                window.location.href = 'login.php?motivo=expirada';
            }
        });
    </script>

    <script>
        $(function() {
            let hayArchivo = false;
            let filtroActual = 'todos';
            let ultimasFilas = [];

            const ETIQUETAS = {
                nuevo: ['Nuevo', 'badge-success'],
                actualizar: ['Actualizar', 'badge-info'],
                omitir: ['Omitir', 'badge-dark'],
                error: ['Error', 'badge-danger']
            };

            function esc(t) {
                if (t === null || t === undefined) return '';
                return String(t).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;').replace(/'/g, '&#039;');
            }

            function opciones() {
                return {
                    duplicados: $('input[name="duplicados"]:checked').val(),
                    crear_catalogos: $('#crearCatalogos').is(':checked') ? '1' : '0'
                };
            }

            // ---------- Subida / análisis ----------
            function analizar(archivo) {
                const fd = new FormData();
                fd.append('accion', 'analizar');
                const o = opciones();
                fd.append('duplicados', o.duplicados);
                fd.append('crear_catalogos', o.crear_catalogos);
                if (archivo) fd.append('archivo', archivo);

                $('#cargando').removeClass('d-none');
                $.ajax({
                    url: 'importar_ajax.php',
                    type: 'POST',
                    data: fd,
                    processData: false,
                    contentType: false,
                    dataType: 'json'
                }).done(function(resp) {
                    $('#cargando').addClass('d-none');
                    if (!resp.ok) {
                        Swal.fire('No se pudo analizar', resp.mensaje || 'Error desconocido.', 'warning');
                        if (archivo) reiniciar();
                        return;
                    }
                    hayArchivo = true;
                    pintarRevision(resp);
                }).fail(function(xhr) {
                    $('#cargando').addClass('d-none');
                    const msg = xhr.responseJSON && xhr.responseJSON.mensaje ? xhr.responseJSON.mensaje : 'Error de comunicación con el servidor.';
                    Swal.fire('Error', msg, 'error');
                    if (archivo) reiniciar();
                });
            }

            function reiniciar() {
                hayArchivo = false;
                ultimasFilas = [];
                $('#inputArchivo').val('');
                $('#dropTitulo').text('Arrastra tu Excel aquí o haz clic para elegirlo');
                $('#dropzone').removeClass('has-file');
                $('#paso3, #paso4').addClass('d-none');
                $('#paso2').removeClass('d-none');
            }

            function tomarArchivo(archivo) {
                if (!archivo) return;
                const ext = archivo.name.split('.').pop().toLowerCase();
                if (!['xlsx', 'xls'].includes(ext)) {
                    Swal.fire('Formato no permitido', 'Sube un archivo Excel (.xlsx o .xls).', 'warning');
                    return;
                }
                if (archivo.size > 5 * 1024 * 1024) {
                    Swal.fire('Archivo muy grande', 'El máximo permitido es 5 MB.', 'warning');
                    return;
                }
                $('#dropTitulo').text(archivo.name);
                $('#dropzone').addClass('has-file');
                analizar(archivo);
            }

            $('#inputArchivo').on('change', function() {
                tomarArchivo(this.files[0]);
            });

            const dz = $('#dropzone');
            dz.on('dragover dragenter', function(e) { e.preventDefault(); dz.addClass('drag'); });
            dz.on('dragleave dragend drop', function(e) { e.preventDefault(); dz.removeClass('drag'); });
            dz.on('drop', function(e) {
                const f = e.originalEvent.dataTransfer.files[0];
                if (f) tomarArchivo(f);
            });

            // Si cambian las opciones con un archivo ya cargado, se vuelve a analizar
            $('input[name="duplicados"], #crearCatalogos').on('change', function() {
                if (hayArchivo) analizar(null);
            });

            // ---------- Vista previa ----------
            function pintarRevision(resp) {
                $('#nombreArchivo').text(resp.archivo);
                $('#nombreHoja').text(resp.hoja);
                const r = resp.resumen;

                const tarjeta = (n, etiqueta, clase, icono) => `
                    <div class="col-6 col-lg">
                        <div class="stat-card">
                            <div class="stat-icon ${clase}"><i class="bi ${icono}"></i></div>
                            <div><span class="stat-label">${etiqueta}</span><strong class="stat-value">${n}</strong></div>
                        </div>
                    </div>`;
                $('#resumenCards').html(
                    tarjeta(r.total, 'Filas leídas', 'stat-blue', 'bi-table') +
                    tarjeta(r.nuevo, 'Nuevos', 'stat-green', 'bi-plus-circle-fill') +
                    tarjeta(r.actualizar, 'A actualizar', 'stat-purple', 'bi-arrow-repeat') +
                    tarjeta(r.omitir, 'Omitidos', 'stat-gray', 'bi-skip-forward-fill') +
                    tarjeta(r.error, 'Con errores', 'stat-red', 'bi-exclamation-triangle-fill')
                );

                ultimasFilas = resp.filas;
                pintarTabla();

                const importables = r.nuevo + r.actualizar;
                $('#btnConfirmar').prop('disabled', importables === 0)
                    .html('<i class="bi bi-check2-circle me-1"></i> Importar ' + importables + ' producto' + (importables === 1 ? '' : 's'));

                $('#paso3').removeClass('d-none');
                $('html, body').animate({ scrollTop: $('#paso3').offset().top - 90 }, 300);
            }

            function pintarTabla() {
                const filas = ultimasFilas.filter(f => filtroActual === 'todos' || f.accion === filtroActual);
                if (!filas.length) {
                    $('#tablaImport tbody').html('<tr><td colspan="9" class="text-center text-muted py-4">No hay filas en este filtro.</td></tr>');
                    return;
                }
                const html = filas.map(function(f) {
                    const et = ETIQUETAS[f.accion];
                    const obs = f.errores.map(m => `<div class="obs obs-error"><i class="bi bi-x-circle-fill"></i> ${esc(m)}</div>`).join('') +
                        f.avisos.map(m => `<div class="obs obs-aviso"><i class="bi bi-exclamation-circle-fill"></i> ${esc(m)}</div>`).join('');
                    const precio = f.precio_venta !== null ? '$' + Number(f.precio_venta).toFixed(2) : '—';
                    const stock = f.stock !== null ? f.stock : '—';
                    return `<tr class="fila-${f.accion}">
                        <td class="text-muted">${f.fila}</td>
                        <td><span class="badge-soft ${et[1]}">${et[0]}</span></td>
                        <td><span class="badge-soft badge-code">${esc(f.codigo) || '—'}</span></td>
                        <td class="name-cell fw-semibold">${esc(f.nombre) || '—'}</td>
                        <td>${esc(f.categoria) || '—'}</td>
                        <td>${esc(f.marca) || '—'}</td>
                        <td class="text-end">${precio}</td>
                        <td class="text-end">${stock}</td>
                        <td class="obs-cell">${obs || '<span class="text-muted">—</span>'}</td>
                    </tr>`;
                }).join('');
                $('#tablaImport tbody').html(html);
            }

            $('#filtros').on('click', '.filtro', function() {
                $('#filtros .filtro').removeClass('active');
                $(this).addClass('active');
                filtroActual = $(this).data('filtro');
                pintarTabla();
            });

            // ---------- Cancelar ----------
            $('#btnCancelar').on('click', function() {
                $.post('importar_ajax.php', { accion: 'cancelar' }, function() {}, 'json');
                filtroActual = 'todos';
                $('#filtros .filtro').removeClass('active').first().addClass('active');
                reiniciar();
            });

            // ---------- Confirmar ----------
            $('#btnConfirmar').on('click', function() {
                const r = ultimasFilas;
                const nuevos = r.filter(f => f.accion === 'nuevo').length;
                const act = r.filter(f => f.accion === 'actualizar').length;
                const err = r.filter(f => f.accion === 'error').length;

                let texto = `Se agregarán <b>${nuevos}</b> producto(s)`;
                if (act) texto += ` y se actualizarán <b>${act}</b>`;
                texto += '.';
                if (err) texto += `<br><span class="text-danger">${err} fila(s) con errores no se importarán.</span>`;

                Swal.fire({
                    title: '¿Confirmar importación?',
                    html: texto,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, importar',
                    cancelButtonText: 'Revisar de nuevo',
                    confirmButtonColor: '#1f3fbf'
                }).then(function(res) {
                    if (!res.isConfirmed) return;
                    ejecutarImportacion();
                });
            });

            function ejecutarImportacion() {
                const o = opciones();
                Swal.fire({ title: 'Importando...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

                $.ajax({
                    url: 'importar_ajax.php',
                    type: 'POST',
                    data: { accion: 'importar', duplicados: o.duplicados, crear_catalogos: o.crear_catalogos },
                    dataType: 'json'
                }).done(function(resp) {
                    Swal.close();
                    if (!resp.ok) {
                        Swal.fire('No se pudo importar', resp.mensaje || 'Error desconocido.', 'error');
                        return;
                    }
                    pintarResultado(resp);
                }).fail(function(xhr) {
                    Swal.close();
                    const msg = xhr.responseJSON && xhr.responseJSON.mensaje ? xhr.responseJSON.mensaje : 'Error de comunicación con el servidor.';
                    Swal.fire('Error', msg, 'error');
                });
            }

            function pintarResultado(resp) {
                const r = resp.resultado;
                const tarjeta = (n, etiqueta, clase, icono) => `
                    <div class="col-6 col-md-3">
                        <div class="stat-card">
                            <div class="stat-icon ${clase}"><i class="bi ${icono}"></i></div>
                            <div class="text-start"><span class="stat-label">${etiqueta}</span><strong class="stat-value">${n}</strong></div>
                        </div>
                    </div>`;
                $('#resultadoCards').html(
                    tarjeta(r.insertados, 'Agregados', 'stat-green', 'bi-plus-circle-fill') +
                    tarjeta(r.actualizados, 'Actualizados', 'stat-purple', 'bi-arrow-repeat') +
                    tarjeta(r.omitidos, 'Omitidos', 'stat-gray', 'bi-skip-forward-fill') +
                    tarjeta(r.con_error, 'Con error', 'stat-red', 'bi-exclamation-triangle-fill')
                );

                const problemas = (resp.rechazadas || []).concat((r.errores || []));
                if (problemas.length) {
                    const filas = problemas.map(p => `<tr><td>${p.fila}</td><td>${esc(p.codigo) || '—'}</td><td>${esc(p.mensaje)}</td></tr>`).join('');
                    $('#resultadoErrores').html(`
                        <p class="fw-semibold mb-2"><i class="bi bi-exclamation-triangle-fill text-danger me-1"></i> Filas que no se importaron</p>
                        <div class="tabla-import-wrap" style="max-height:240px">
                            <table class="table table-modern mb-0"><thead><tr><th>Fila</th><th>Código</th><th>Motivo</th></tr></thead><tbody>${filas}</tbody></table>
                        </div>`);
                } else {
                    $('#resultadoErrores').empty();
                }

                $('#paso1, #paso2, #paso3').addClass('d-none');
                $('#paso4').removeClass('d-none');
                $('html, body').animate({ scrollTop: 0 }, 200);
            }

            $('#btnOtra').on('click', function() {
                filtroActual = 'todos';
                $('#filtros .filtro').removeClass('active').first().addClass('active');
                $('#paso1').removeClass('d-none');
                reiniciar();
            });
        });
    </script>
</body>

</html>
