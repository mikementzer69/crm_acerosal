-- ==============================================================================
-- SCRIPT SQL INCREMENTAL: TABLAS DE CALCULADORA / PRE-COTIZADOR DEL CRM ACEROS
-- Base de datos destino: acerosal
-- ==============================================================================

CREATE TABLE IF NOT EXISTS `crm_calculos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(30) NOT NULL,
  `id_prospecto` bigint(20) unsigned DEFAULT NULL,
  `id_cliente` int(11) DEFAULT NULL,
  `id_usuario` int(11) NOT NULL,
  `id_empresa` int(11) NOT NULL DEFAULT 1,
  `total_metros` decimal(12,4) NOT NULL DEFAULT 0.0000,
  `total_libras` decimal(12,4) NOT NULL DEFAULT 0.0000,
  `subtotal_sin_iva` decimal(12,2) NOT NULL DEFAULT 0.00,
  `iva` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_con_iva` decimal(12,2) NOT NULL DEFAULT 0.00,
  `estado` varchar(30) NOT NULL DEFAULT 'GUARDADO',
  `id_orden_despacho` int(11) DEFAULT NULL,
  `motivo_precio` varchar(50) DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `crm_calculos_codigo_unique` (`codigo`),
  KEY `crm_calculos_id_prospecto_foreign` (`id_prospecto`),
  KEY `crm_calculos_id_cliente_index` (`id_cliente`),
  KEY `crm_calculos_id_usuario_index` (`id_usuario`),
  KEY `crm_calculos_id_empresa_index` (`id_empresa`),
  KEY `crm_calculos_id_orden_despacho_index` (`id_orden_despacho`),
  CONSTRAINT `crm_calculos_id_prospecto_foreign` FOREIGN KEY (`id_prospecto`) REFERENCES `crm_prospectos` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `crm_calculos_detalle` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_calculo` bigint(20) unsigned NOT NULL,
  `id_familia` int(11) NOT NULL,
  `nombre_familia` varchar(150) NOT NULL,
  `id_producto` int(11) NOT NULL,
  `descripcion_producto` varchar(255) NOT NULL,
  `medida_solicitada` varchar(200) DEFAULT NULL,
  `cantidad_cortes` int(10) unsigned NOT NULL DEFAULT 1,
  `medida_unitaria` decimal(12,4) NOT NULL DEFAULT 0.0000,
  `unidad_entrada` varchar(10) NOT NULL DEFAULT 'mts',
  `valor_entrada` decimal(12,4) DEFAULT NULL,
  `cantidad_metros` decimal(12,4) NOT NULL DEFAULT 0.0000,
  `peso_lb_mts` decimal(12,4) NOT NULL DEFAULT 0.0000,
  `tolerancia_unitaria_mts` decimal(12,4) NOT NULL DEFAULT 0.0000,
  `merma_metros` decimal(12,4) NOT NULL DEFAULT 0.0000,
  `cantidad_libras` decimal(12,4) NOT NULL DEFAULT 0.0000,
  `merma_libras` decimal(12,4) NOT NULL DEFAULT 0.0000,
  `tipo_precio` varchar(20) NOT NULL DEFAULT 'lista',
  `precio_venta_sin_iva` decimal(12,4) NOT NULL DEFAULT 0.0000,
  `precio_unitario_corte` decimal(12,2) NOT NULL DEFAULT 0.00,
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `tenia_stock` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `crm_calculos_detalle_id_calculo_foreign` (`id_calculo`),
  KEY `crm_calculos_detalle_id_familia_index` (`id_familia`),
  KEY `crm_calculos_detalle_id_producto_index` (`id_producto`),
  CONSTRAINT `crm_calculos_detalle_id_calculo_foreign` FOREIGN KEY (`id_calculo`) REFERENCES `crm_calculos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
