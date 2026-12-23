-- ==============================================================================
-- SCRIPT SQL INCREMENTAL: TABLA DE MENSAJES DE WHATSAPP ENTRANTE (CRM ACEROS)
-- Base de datos destino: acerosal
-- ==============================================================================

CREATE TABLE IF NOT EXISTS `crm_whatsapp_mensajes` (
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
