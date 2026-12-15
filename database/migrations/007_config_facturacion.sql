-- =============================================================
-- Migración 007 — Configuración editable de facturación + permiso RBAC
-- Crea la tabla de configuración única tb_config_facturacion con
-- valores iniciales para JyM Limpieza y registra el permiso
-- manage_billing asignado al rol Administrador.
--
-- Compatible con MySQL 8.0+ y MariaDB 10.x+ (idempotente).
-- Aplicar en producción:
--   mysql -u <user> -p <database> < database/migrations/007_config_facturacion.sql
-- En Docker:
--   docker exec -i sistema_ventas_db mysql -u sistema_user -psistema_pass sistemadeventas < database/migrations/007_config_facturacion.sql
--
-- Reversible:
--   DROP TABLE IF EXISTS `tb_config_facturacion`;
--   DELETE FROM `tb_permisos` WHERE `clave` = 'manage_billing';
-- =============================================================

CREATE TABLE IF NOT EXISTS `tb_config_facturacion` (
  `id_config`             INT(11)      NOT NULL,
  `razon_social`          VARCHAR(150) NOT NULL,
  `cuit_nit`              VARCHAR(50)  DEFAULT NULL,
  `condicion_iva`         VARCHAR(100) DEFAULT NULL,
  `direccion`             VARCHAR(255) DEFAULT NULL,
  `telefonos`             VARCHAR(100) DEFAULT NULL,
  `ciudad_pais`           VARCHAR(120) DEFAULT NULL,
  `email`                 VARCHAR(150) DEFAULT NULL,
  `logo`                  VARCHAR(255) NOT NULL DEFAULT '',
  `titulo_documento`      VARCHAR(80)  NOT NULL DEFAULT 'COMPROBANTE DE VENTA',
  `subtitulo_copia`       VARCHAR(100) DEFAULT 'ORIGINAL',
  `nro_autorizacion`      VARCHAR(80)  DEFAULT NULL,
  `etiqueta_doc_cliente`  VARCHAR(30)  NOT NULL DEFAULT 'DNI/CUIT',
  `leyenda_legal`         TEXT         DEFAULT NULL,
  `mensaje_pie`           VARCHAR(255) DEFAULT NULL,
  `mostrar_qr`            TINYINT(1)   NOT NULL DEFAULT 1,
  `mostrar_monto_literal` TINYINT(1)   NOT NULL DEFAULT 1,
  `fyh_creacion`          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fyh_actualizacion`     DATETIME     DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_config`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Fila inicial por defecto (JyM Limpieza)
INSERT IGNORE INTO `tb_config_facturacion` (
  `id_config`,
  `razon_social`,
  `cuit_nit`,
  `condicion_iva`,
  `direccion`,
  `telefonos`,
  `ciudad_pais`,
  `email`,
  `logo`,
  `titulo_documento`,
  `subtitulo_copia`,
  `nro_autorizacion`,
  `etiqueta_doc_cliente`,
  `leyenda_legal`,
  `mensaje_pie`,
  `mostrar_qr`,
  `mostrar_monto_literal`
) VALUES (
  1,
  'JyM Limpieza',
  NULL,
  NULL,
  'Sargento Cabral',
  NULL,
  'San Salvador de Jujuy - Argentina',
  NULL,
  '',
  'COMPROBANTE DE VENTA',
  'ORIGINAL',
  NULL,
  'DNI/CUIT',
  'Documento no válido como factura fiscal.',
  'Gracias por su preferencia',
  1,
  1
);

-- Permiso RBAC para administrar configuración de facturación
INSERT IGNORE INTO `tb_permisos` (`clave`, `descripcion`, `modulo`) VALUES
('manage_billing', 'Configurar estructura de facturación', 'configuracion');

-- Asignar permiso al rol Administrador (idempotente)
INSERT INTO `tb_rol_permiso` (`id_rol`, `id_permiso`)
SELECT r.id_rol, p.id_permiso
FROM `tb_roles` r
JOIN `tb_permisos` p ON p.clave = 'manage_billing'
WHERE r.rol = 'Administrador'
  AND NOT EXISTS (
    SELECT 1 FROM `tb_rol_permiso` rp
    WHERE rp.id_rol = r.id_rol AND rp.id_permiso = p.id_permiso
  );

-- Invalidar caché de permisos de sesiones activas de Administrador
UPDATE `tb_roles`
SET `permisos_version` = `permisos_version` + 1
WHERE `rol` = 'Administrador';
