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


## Inicio de sesión y notificaciones por correo
- `login.php` / `registro.php` / `logout.php`: acceso a la aplicación. Todas las demás páginas exigen sesión.
- Al iniciar sesión se envía un correo de aviso (fecha, IP y dispositivo) con **PHPMailer + SMTP**.
- Configuración SMTP: `config/correo.php` (usa una *contraseña de aplicación* de Gmail).
- Instalar PHPMailer: `composer require phpmailer/phpmailer`
  (o copiar la carpeta `src` de PHPMailer en `libs/PHPMailer/src/`).
- Errores de envío: `logs/correo_errores.log`.
- Las tablas `cuentas_acceso` y `login_intentos` se crean solas (o con `script_usuarios.sql`). La tabla `usuarios` del script principal no se usa para el inicio de sesión.
- Seguridad: contraseñas con `password_hash`, token CSRF, bloqueo tras 5 intentos fallidos (15 min),
  sesión que expira a los 30 min de inactividad, cookies HttpOnly/SameSite y consultas preparadas.
