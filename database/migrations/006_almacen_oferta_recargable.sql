-- =============================================================
-- Migración 006 — Agregar columnas oferta y recargable a tb_almacen
-- Habilita flags booleanos de producto en el sistema de gestión
-- para visualización en la landing (listón de oferta e indicador
-- de producto recargable).
--
-- Compatible con MySQL 8.0+ y MariaDB 10.x+ (idempotente).
-- Aplicar en producción:
--   mysql -u <user> -p <database> < database/migrations/006_almacen_oferta_recargable.sql
-- En Docker:
--   docker exec -i sistema_ventas_db mysql -u sistema_user -psistema_pass sistemadeventas < database/migrations/006_almacen_oferta_recargable.sql
--
-- Reversible:
--   ALTER TABLE `tb_almacen` DROP COLUMN `recargable`, DROP COLUMN `oferta`;
-- =============================================================

-- 1. Columna `oferta` (TINYINT(1) DEFAULT 0)
SET @col_oferta_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'tb_almacen'
    AND COLUMN_NAME = 'oferta'
);
SET @sql_oferta := IF(
  @col_oferta_exists = 0,
  'ALTER TABLE `tb_almacen` ADD COLUMN `oferta` TINYINT(1) NOT NULL DEFAULT 0 AFTER `imagen`',
  'SELECT 1'                                                                                                                                                                                    
);
PREPARE stmt_oferta FROM @sql_oferta;
EXECUTE stmt_oferta;
DEALLOCATE PREPARE stmt_oferta;

-- 2. Columna `recargable` (TINYINT(1) DEFAULT 0)
SET @col_recargable_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'tb_almacen'
    AND COLUMN_NAME = 'recargable'
);
SET @sql_recargable := IF(
  @col_recargable_exists = 0,
  'ALTER TABLE `tb_almacen` ADD COLUMN `recargable` TINYINT(1) NOT NULL DEFAULT 0 AFTER `oferta`',
  'SELECT 1'
);
PREPARE stmt_recargable FROM @sql_recargable;
EXECUTE stmt_recargable;
DEALLOCATE PREPARE stmt_recargable;
