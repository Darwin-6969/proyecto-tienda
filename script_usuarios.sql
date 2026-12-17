-- ========================================================================
-- TABLAS DE SEGURIDAD (login). Es OPCIONAL ejecutarlo: la aplicación crea
-- estas tablas sola la primera vez que se abre login.php o registro.php.
--
-- NOTA: la tabla de cuentas se llama "cuentas_acceso" (y no "usuarios") porque tu
-- script principal ya define otra tabla "usuarios" (persona_id, email, PASSWORD...)
-- y los nombres chocaban. La tabla "usuarios" original NO se toca.
-- ========================================================================
USE proy_tienda;

CREATE TABLE IF NOT EXISTS cuentas_acceso (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre        VARCHAR(100) NOT NULL,
  correo        VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  creado_en     DATETIME NOT NULL,
  ultimo_login  DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cuentas_correo (correo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_intentos (
  id        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tipo      VARCHAR(10) NOT NULL,
  correo    VARCHAR(190) NULL,
  ip        VARCHAR(45) NOT NULL,
  exito     TINYINT(1) NOT NULL DEFAULT 0,
  creado_en DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_intentos_correo (tipo, correo, creado_en),
  KEY idx_intentos_ip (tipo, ip, creado_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
