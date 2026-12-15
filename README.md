"# proyecto-tienda" 
"# proyecto-tienda" 

## Reportes
| Reporte | PDF | Excel |
|---|---|---|
| Lista de productos (inventario completo) | `exportar_pdf.php` | `exportar_excel.php` |
| Lista de precios (agrupada por categoría) | `exportar_precios_pdf.php` | `exportar_precios_excel.php` |

La tasa de IVA de los reportes de precios se cambia en `includes/funciones.php` (`TASA_IVA`).


## Importar datos (Excel -> aplicación)
Menú superior: **Importar datos** (`importar.php`).

| Archivo | Función |
|---|---|
| `importar.php` | Pantalla: plantilla, subida, vista previa y resultado |
| `importar_ajax.php` | Analiza el Excel (sin guardar) y confirma la importación |
| `plantilla_importacion.php` | Descarga la plantilla .xlsx (con listas desplegables) |
| `includes/importar_funciones.php` | Lectura, validación y guardado (con transacción) |

Opciones: omitir/actualizar productos con código repetido, y crear categorías/marcas nuevas automáticamente.
