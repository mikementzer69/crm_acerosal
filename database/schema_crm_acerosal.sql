-- ==============================================================================
-- SCRIPT SQL: ESTRUCTURA Y DATOS INICIALES DEL CRM ACEROS
-- Base de datos destino: acerosal (o la base de datos de producción de tu ERP)
-- Codificación: UTF-8 (utf8mb4_unicode_ci)
-- ==============================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------------------------
-- 1. Tabla: crm_asuetos (Calendario de festivos salvadoreños para cálculo SLA)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `crm_asuetos`;
CREATE TABLE `crm_asuetos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `fecha` date NOT NULL,
  `descripcion` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `crm_asuetos_fecha_unique` (`fecha`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 2. Tabla: crm_configuracion (Parámetros operativos del CRM)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `crm_configuracion`;
CREATE TABLE `crm_configuracion` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `clave` varchar(60) NOT NULL,
  `valor` text DEFAULT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `crm_configuracion_clave_unique` (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 3. Tabla: crm_talleres_aliados (Alianzas con talleres y marketing)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `crm_talleres_aliados`;
CREATE TABLE `crm_talleres_aliados` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nombre_taller` varchar(150) NOT NULL,
  `propietario_contacto` varchar(120) NOT NULL,
  `telefono` varchar(30) NOT NULL,
  `whatsapp` varchar(30) DEFAULT NULL,
  `direccion` text DEFAULT NULL,
  `id_departamento` int(11) DEFAULT NULL,
  `id_municipio` int(11) DEFAULT NULL,
  `material_promocional_entregado` tinyint(1) NOT NULL DEFAULT 0,
  `fecha_entrega_material` date DEFAULT NULL,
  `id_usuario_gestor` int(11) DEFAULT NULL,
  `comision_o_beneficio` varchar(150) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `notas` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `crm_talleres_aliados_id_departamento_index` (`id_departamento`),
  KEY `crm_talleres_aliados_id_municipio_index` (`id_municipio`),
  KEY `crm_talleres_aliados_id_usuario_gestor_index` (`id_usuario_gestor`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 4. Tabla: crm_prospectos (Leads ligeros pre-cotización)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `crm_prospectos`;
CREATE TABLE `crm_prospectos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(150) NOT NULL,
  `empresa` varchar(150) DEFAULT NULL,
  `telefono` varchar(30) DEFAULT NULL,
  `whatsapp` varchar(30) DEFAULT NULL,
  `correo` varchar(120) DEFAULT NULL,
  `canal_adquisicion` varchar(50) NOT NULL DEFAULT 'WHATSAPP',
  `id_taller_referente` bigint(20) unsigned DEFAULT NULL,
  `acepta_boletin_tecnico` tinyint(1) NOT NULL DEFAULT 0,
  `id_usuario_asignado` int(11) DEFAULT NULL,
  `estado` varchar(30) NOT NULL DEFAULT 'NUEVO',
  `id_cliente_convertido` int(11) DEFAULT NULL,
  `notas` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `crm_prospectos_id_taller_referente_foreign` (`id_taller_referente`),
  KEY `crm_prospectos_id_usuario_asignado_index` (`id_usuario_asignado`),
  KEY `crm_prospectos_id_cliente_convertido_index` (`id_cliente_convertido`),
  CONSTRAINT `crm_prospectos_id_taller_referente_foreign` FOREIGN KEY (`id_taller_referente`) REFERENCES `crm_talleres_aliados` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 5. Tabla: crm_interacciones (Bitácora de llamadas, visitas y WhatsApp)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `crm_interacciones`;
CREATE TABLE `crm_interacciones` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tipo_entidad` varchar(20) NOT NULL,
  `id_entidad` bigint(20) unsigned NOT NULL,
  `id_usuario_cartera` int(11) NOT NULL,
  `id_usuario_registro` int(11) NOT NULL,
  `canal` varchar(30) NOT NULL,
  `asunto` varchar(150) NOT NULL,
  `detalle` text NOT NULL,
  `fecha_interaccion` datetime NOT NULL,
  `requiere_seguimiento` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `crm_interacciones_id_entidad_index` (`id_entidad`),
  KEY `crm_interacciones_id_usuario_cartera_index` (`id_usuario_cartera`),
  KEY `crm_interacciones_id_usuario_registro_index` (`id_usuario_registro`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 6. Tabla: crm_cotizacion_seguimiento (Extensión de cotizaciones OD-XXXXXX)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `crm_cotizacion_seguimiento`;
CREATE TABLE `crm_cotizacion_seguimiento` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_orden_despacho` int(11) NOT NULL,
  `estado_crm` varchar(30) NOT NULL DEFAULT 'EN_ESPERA',
  `motivo_perdida` varchar(50) DEFAULT NULL,
  `detalle_motivo_perdida` text DEFAULT NULL,
  `competidor_nombre` varchar(100) DEFAULT NULL,
  `permite_recontacto` tinyint(1) NOT NULL DEFAULT 1,
  `fecha_recontacto` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `crm_cotizacion_seguimiento_id_orden_despacho_unique` (`id_orden_despacho`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 7. Tabla: crm_demanda_insatisfecha (Ventas perdidas por falta de stock/medidas)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `crm_demanda_insatisfecha`;
CREATE TABLE `crm_demanda_insatisfecha` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_orden_despacho` int(11) DEFAULT NULL,
  `id_prospecto` bigint(20) unsigned DEFAULT NULL,
  `id_cliente` int(11) DEFAULT NULL,
  `id_usuario` int(11) NOT NULL,
  `id_producto` int(11) DEFAULT NULL,
  `descripcion_material` varchar(255) NOT NULL,
  `medida_solicitada` varchar(100) NOT NULL,
  `cantidad_solicitada` decimal(12,4) NOT NULL,
  `unidad_medida` varchar(20) NOT NULL DEFAULT 'metros',
  `motivo` varchar(50) NOT NULL DEFAULT 'SIN_EXISTENCIA',
  `estado_abastecimiento` varchar(40) NOT NULL DEFAULT 'PENDIENTE_COMPRAS',
  `fecha_registro` datetime NOT NULL,
  `notas` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `crm_demanda_insatisfecha_id_prospecto_foreign` (`id_prospecto`),
  KEY `crm_demanda_insatisfecha_id_orden_despacho_index` (`id_orden_despacho`),
  KEY `crm_demanda_insatisfecha_id_cliente_index` (`id_cliente`),
  KEY `crm_demanda_insatisfecha_id_usuario_index` (`id_usuario`),
  KEY `crm_demanda_insatisfecha_id_producto_index` (`id_producto`),
  CONSTRAINT `crm_demanda_insatisfecha_id_prospecto_foreign` FOREIGN KEY (`id_prospecto`) REFERENCES `crm_prospectos` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 8. Tabla: crm_tareas_seguimiento (Motor de tareas y control de SLA)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `crm_tareas_seguimiento`;
CREATE TABLE `crm_tareas_seguimiento` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_orden_despacho` int(11) DEFAULT NULL,
  `id_prospecto` bigint(20) unsigned DEFAULT NULL,
  `id_cliente` int(11) DEFAULT NULL,
  `id_usuario_asignado` int(11) NOT NULL,
  `id_usuario_delegado` int(11) DEFAULT NULL,
  `fecha_programada` date NOT NULL,
  `fecha_ejecutada` datetime DEFAULT NULL,
  `medio_contacto` varchar(30) NOT NULL DEFAULT 'WHATSAPP',
  `resultado` varchar(50) DEFAULT NULL,
  `atendido_a_tiempo` tinyint(1) DEFAULT NULL,
  `estado` varchar(30) NOT NULL DEFAULT 'PENDIENTE',
  `notas` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `crm_tareas_seguimiento_id_prospecto_foreign` (`id_prospecto`),
  KEY `crm_tareas_seguimiento_id_orden_despacho_index` (`id_orden_despacho`),
  KEY `crm_tareas_seguimiento_id_cliente_index` (`id_cliente`),
  KEY `crm_tareas_seguimiento_id_usuario_asignado_index` (`id_usuario_asignado`),
  KEY `crm_tareas_seguimiento_id_usuario_delegado_index` (`id_usuario_delegado`),
  CONSTRAINT `crm_tareas_seguimiento_id_prospecto_foreign` FOREIGN KEY (`id_prospecto`) REFERENCES `crm_prospectos` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 9. Tabla: crm_metas_vendedores (Metas diarias y mensuales)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `crm_metas_vendedores`;
CREATE TABLE `crm_metas_vendedores` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) NOT NULL,
  `mes` tinyint(3) unsigned NOT NULL,
  `anio` smallint(5) unsigned NOT NULL,
  `meta_contactos_diarios` int(10) unsigned NOT NULL DEFAULT 30,
  `meta_monto_cotizado` decimal(12,2) NOT NULL DEFAULT 0.00,
  `meta_monto_cerrado` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `crm_metas_vendedores_id_usuario_mes_anio_unique` (`id_usuario`,`mes`,`anio`),
  KEY `crm_metas_vendedores_id_usuario_index` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 10. Tabla: crm_calculos (Calculadora / Pre-cotizaciones del CRM)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `crm_calculos`;
CREATE TABLE `crm_calculos` (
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

-- ------------------------------------------------------------------------------
-- 11. Tabla: crm_calculos_detalle (Detalle de materiales calculados)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `crm_calculos_detalle`;
CREATE TABLE `crm_calculos_detalle` (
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

-- ------------------------------------------------------------------------------
-- 12. Tabla: crm_whatsapp_mensajes (Historial de mensajes entrantes de WhatsApp)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `crm_whatsapp_mensajes`;
CREATE TABLE `crm_whatsapp_mensajes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `wamid` varchar(150) NOT NULL,
  `telefono_origen` varchar(30) NOT NULL,
  `telefono_normalizado` varchar(20) NOT NULL,
  `nombre_perfil_wa` varchar(150) DEFAULT NULL,
  `phone_number_id` varchar(60) DEFAULT NULL,
  `tipo_entidad` varchar(20) NOT NULL DEFAULT 'DESCONOCIDO',
  `id_entidad` bigint(20) unsigned DEFAULT NULL,
  `direccion` varchar(15) NOT NULL DEFAULT 'ENTRANTE',
  `tipo_contenido` varchar(30) NOT NULL DEFAULT 'text',
  `cuerpo` text DEFAULT NULL,
  `media_id` varchar(150) DEFAULT NULL,
  `media_mime` varchar(100) DEFAULT NULL,
  `media_filename` varchar(255) DEFAULT NULL,
  `leido` tinyint(1) NOT NULL DEFAULT 0,
  `id_usuario_leido` int(11) DEFAULT NULL,
  `leido_at` datetime DEFAULT NULL,
  `fecha_mensaje` datetime NOT NULL,
  `payload_json` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `crm_whatsapp_mensajes_wamid_unique` (`wamid`),
  KEY `crm_whatsapp_mensajes_telefono_origen_index` (`telefono_origen`),
  KEY `crm_whatsapp_mensajes_telefono_normalizado_index` (`telefono_normalizado`),
  KEY `crm_whatsapp_mensajes_tipo_entidad_index` (`tipo_entidad`),
  KEY `crm_whatsapp_mensajes_id_entidad_index` (`id_entidad`),
  KEY `crm_whatsapp_mensajes_leido_index` (`leido`),
  KEY `crm_whatsapp_mensajes_fecha_mensaje_index` (`fecha_mensaje`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ==============================================================================
-- DATOS INICIALES: CONFIGURACIÓN BASE Y ASUETOS OFICIALES DE EL SALVADOR
-- ==============================================================================

-- Configuraciones operativas del motor CRM
INSERT INTO `crm_configuracion` (`clave`, `valor`, `descripcion`, `created_at`, `updated_at`) VALUES
('sla_dias_habiles_seguimiento', '3', 'Días hábiles por defecto para realizar seguimiento a una cotización en espera', NOW(), NOW()),
('monto_minimo_sla_seguimiento', '100.00', 'Monto mínimo en USD sin IVA para generar automáticamente tarea de seguimiento', NOW(), NOW()),
('hora_alerta_vendedor', '07:00', 'Hora matutina para enviar correo con cotizaciones vencidas y por atender hoy', NOW(), NOW()),
('hora_corte_gerencial', '18:00', 'Hora vespertina para corte gerencial de contactos, ventas y demanda sin stock', NOW(), NOW()),
('meta_contactos_diarios_default', '30', 'Meta diaria predeterminada de llamadas y contactos por vendedor', NOW(), NOW())
ON DUPLICATE KEY UPDATE `valor` = VALUES(`valor`), `updated_at` = NOW();

-- Asuetos oficiales de El Salvador para cálculo automático de días hábiles reales
INSERT INTO `crm_asuetos` (`fecha`, `descripcion`, `created_at`, `updated_at`) VALUES
('2026-01-01', 'Año Nuevo', NOW(), NOW()),
('2026-04-02', 'Jueves Santo', NOW(), NOW()),
('2026-04-03', 'Viernes Santo', NOW(), NOW()),
('2026-04-04', 'Sábado de Gloria', NOW(), NOW()),
('2026-05-01', 'Día Internacional del Trabajo', NOW(), NOW()),
('2026-05-10', 'Día de las Madres', NOW(), NOW()),
('2026-06-17', 'Día del Padre', NOW(), NOW()),
('2026-08-03', 'Fiestas Agostinas', NOW(), NOW()),
('2026-08-04', 'Fiestas Agostinas', NOW(), NOW()),
('2026-08-05', 'Fiestas Agostinas', NOW(), NOW()),
('2026-08-06', 'Fiesta Patronal del Divino Salvador del Mundo', NOW(), NOW()),
('2026-09-15', 'Día de la Independencia', NOW(), NOW()),
('2026-11-02', 'Día de los Fieles Difuntos', NOW(), NOW()),
('2026-12-25', 'Navidad', NOW(), NOW())
ON DUPLICATE KEY UPDATE `descripcion` = VALUES(`descripcion`), `updated_at` = NOW();
