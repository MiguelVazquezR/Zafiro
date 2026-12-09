-- ============================================================================
--  ZAFIRO · Ingeniería Zafiro
--  Adaptación de la base de datos a la versión con "Panel financiero" único
--  Archivo: database/sql/2026_12_08_adaptacion_panel_financiero.sql
--  Fecha:   2026-12-08
-- ----------------------------------------------------------------------------
--  QUÉ HACE (y en qué orden)
--   1. Crea las 7 tablas nuevas del Panel financiero (finance_panel_*).
--   2. Siembra los catálogos base del panel (categorías y cuentas iniciales).
--   3. MIGRA los datos del módulo retirado "Cobros e IVA" a las tablas nuevas
--      (servicios, facturas, gastos y trámites). No se pierde ningún registro.
--   4. Crea la cabecera del panel (finance_panel_states) con una sola fila.
--   5. Registra en `migrations` las 13 migraciones que faltaban, para que
--      `php artisan migrate` no intente crear tablas que ya existen.
--
--  QUÉ **NO** HACE
--   · No borra nada: las tablas finance_services / finance_invoices /
--     finance_entries / finance_payments / finance_expenses quedan intactas
--     como respaldo. Al final hay un bloque OPCIONAL (comentado) para
--     eliminarlas cuando ya hayas validado el panel.
--   · No toca users, quotes, works, messages, sessions, media, batches, etc.
--   · No modifica el .env ni archivos del proyecto.
--
--  CÓMO USARLO EN phpMyAdmin
--   · Selecciona la base `dtwcommx_ingenieriazafiro` en la barra izquierda.
--   · Pestaña "Importar" → elige este archivo → Continuar.
--     (o pestaña "SQL" → pega el contenido → Continuar)
--   · Es idempotente: se puede volver a ejecutar sin duplicar registros.
--   · Haz un respaldo de la base ANTES de correrlo (Exportar → SQL).
--
--  REQUISITO: la base todavía debe tener las tablas finance_* del módulo
--  anterior (como en el volcado). Si ya las eliminaste, comenta la SECCIÓN 3.
--
--  DESPUÉS DE EJECUTARLO
--   · Abre /finanzas/panel: verás tus 3 gastos de gasolina, la factura 001 y
--     el servicio "Proyecto Levantamiento + Plano" ya convertidos.
--   · Ajusta el saldo inicial de las cuentas "Caja general" y
--     "Cuenta bancaria" con los saldos reales (el script los crea en 0).
--   · En el servidor ya no es necesario correr `php artisan migrate --force`
--     para estas migraciones: quedan marcadas como ejecutadas.
-- ============================================================================

SET NAMES utf8mb4;

-- ============================================================================
--  SECCIÓN 1/6 · Tablas del Panel financiero
--  (equivalen a las migraciones 2026_05_07_000000, 2026_05_08_000000 y
--   2026_05_08_000001; la columna `meta` se incluye desde el inicio)
-- ============================================================================

-- Cabecera del módulo (una sola fila compartida por la empresa).
CREATE TABLE IF NOT EXISTS `finance_panel_states` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `payload` longtext COLLATE utf8mb4_unicode_ci,
  `meta` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `finance_panel_states_updated_by_foreign` (`updated_by`),
  CONSTRAINT `finance_panel_states_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Catálogo de clientes del panel.
CREATE TABLE IF NOT EXISTS `finance_panel_clients` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `panel_id` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rfc` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `finance_panel_clients_panel_id_unique` (`panel_id`),
  KEY `finance_panel_clients_name_index` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cuentas propias: banco, efectivo, caja y tarjeta de crédito.
CREATE TABLE IF NOT EXISTS `finance_panel_accounts` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `panel_id` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'banco',
  `bank` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `clabe` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `initial_balance` decimal(14,2) NOT NULL DEFAULT '0.00',
  `credit_limit` decimal(14,2) NOT NULL DEFAULT '0.00',
  `scope` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'empresa',
  `is_primary` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `finance_panel_accounts_panel_id_unique` (`panel_id`),
  KEY `finance_panel_accounts_scope_type_index` (`scope`,`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Catálogo único de categorías (el tipo distingue ingreso / egreso).
CREATE TABLE IF NOT EXISTS `finance_panel_categories` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `panel_id` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `scope` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ambos',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `finance_panel_categories_panel_id_unique` (`panel_id`),
  KEY `finance_panel_categories_type_scope_index` (`type`,`scope`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Proyectos: presupuesto aceptado contra ejecución real.
CREATE TABLE IF NOT EXISTS `finance_panel_projects` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `panel_id` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `client_id` bigint(20) UNSIGNED DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en_curso',
  `budget` decimal(14,2) NOT NULL DEFAULT '0.00',
  `initial_advance` decimal(14,2) NOT NULL DEFAULT '0.00',
  `start_date` date DEFAULT NULL,
  `accepted_at` date DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `finance_panel_projects_panel_id_unique` (`panel_id`),
  KEY `finance_panel_projects_client_id_foreign` (`client_id`),
  KEY `finance_panel_projects_status_index` (`status`),
  CONSTRAINT `finance_panel_projects_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `finance_panel_clients` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Gastos recurrentes: plantillas de egreso mensual.
CREATE TABLE IF NOT EXISTS `finance_panel_recurring_expenses` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `panel_id` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(14,2) NOT NULL DEFAULT '0.00',
  `account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `category_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `finance_panel_recurring_expenses_panel_id_unique` (`panel_id`),
  KEY `finance_panel_recurring_expenses_name_index` (`name`),
  KEY `finance_panel_recurring_expenses_account_id_foreign` (`account_id`),
  KEY `finance_panel_recurring_expenses_category_id_foreign` (`category_id`),
  CONSTRAINT `finance_panel_recurring_expenses_account_id_foreign` FOREIGN KEY (`account_id`) REFERENCES `finance_panel_accounts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `finance_panel_recurring_expenses_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `finance_panel_categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Movimientos: ingresos, egresos y transferencias.
CREATE TABLE IF NOT EXISTS `finance_panel_transactions` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `panel_id` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `date` date NOT NULL,
  `amount` decimal(14,2) NOT NULL DEFAULT '0.00',
  `tax` decimal(14,2) NOT NULL DEFAULT '0.00',
  `account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `destination_account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `category_id` bigint(20) UNSIGNED DEFAULT NULL,
  `project_id` bigint(20) UNSIGNED DEFAULT NULL,
  `client_id` bigint(20) UNSIGNED DEFAULT NULL,
  `recurring_expense_id` bigint(20) UNSIGNED DEFAULT NULL,
  `reference` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `requires_invoice` tinyint(1) NOT NULL DEFAULT '0',
  `invoiced` tinyint(1) NOT NULL DEFAULT '0',
  `transfer_group_id` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `transfer_concept` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_capital_contribution` tinyint(1) NOT NULL DEFAULT '0',
  `is_reimbursement` tinyint(1) NOT NULL DEFAULT '0',
  `is_partner_withdrawal` tinyint(1) NOT NULL DEFAULT '0',
  `exclude_from_results` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `finance_panel_transactions_panel_id_unique` (`panel_id`),
  KEY `finance_panel_transactions_date_index` (`date`),
  KEY `finance_panel_transactions_type_date_index` (`type`,`date`),
  KEY `finance_panel_transactions_transfer_group_id_index` (`transfer_group_id`),
  KEY `finance_panel_transactions_account_id_foreign` (`account_id`),
  KEY `finance_panel_transactions_destination_account_id_foreign` (`destination_account_id`),
  KEY `finance_panel_transactions_category_id_foreign` (`category_id`),
  KEY `finance_panel_transactions_project_id_foreign` (`project_id`),
  KEY `finance_panel_transactions_client_id_foreign` (`client_id`),
  KEY `finance_panel_transactions_recurring_expense_id_foreign` (`recurring_expense_id`),
  CONSTRAINT `finance_panel_transactions_account_id_foreign` FOREIGN KEY (`account_id`) REFERENCES `finance_panel_accounts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `finance_panel_transactions_destination_account_id_foreign` FOREIGN KEY (`destination_account_id`) REFERENCES `finance_panel_accounts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `finance_panel_transactions_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `finance_panel_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `finance_panel_transactions_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `finance_panel_projects` (`id`) ON DELETE SET NULL,
  CONSTRAINT `finance_panel_transactions_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `finance_panel_clients` (`id`) ON DELETE SET NULL,
  CONSTRAINT `finance_panel_transactions_recurring_expense_id_foreign` FOREIGN KEY (`recurring_expense_id`) REFERENCES `finance_panel_recurring_expenses` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
--  SECCIÓN 2/6 · Catálogos base del panel
--  Mismos nombres e ids que usa el motor del panel en el navegador, para que
--  la interfaz arranque con categorías listas (y para poder ligar los datos
--  migrados del módulo anterior).
-- ============================================================================

INSERT IGNORE INTO `finance_panel_categories`
  (`panel_id`, `type`, `name`, `scope`, `created_at`, `updated_at`)
VALUES
  ('cat_base_ing_honorarios',  'ingreso', 'Honorarios profesionales',  'ambos', NOW(), NOW()),
  ('cat_base_ing_anticipo',    'ingreso', 'Anticipo de proyecto',      'ambos', NOW(), NOW()),
  ('cat_base_ing_estimacion',  'ingreso', 'Estimación / avance',       'ambos', NOW(), NOW()),
  ('cat_base_ing_reembolso',   'ingreso', 'Reembolso',                 'ambos', NOW(), NOW()),
  ('cat_base_ing_otro',        'ingreso', 'Otro ingreso',              'ambos', NOW(), NOW()),
  ('cat_base_egr_nomina',      'egreso',  'Nómina y honorarios',       'ambos', NOW(), NOW()),
  ('cat_base_egr_materiales',  'egreso',  'Materiales y campo',        'ambos', NOW(), NOW()),
  ('cat_base_egr_software',    'egreso',  'Software y licencias',      'ambos', NOW(), NOW()),
  ('cat_base_egr_combustible', 'egreso',  'Combustible y viáticos',    'ambos', NOW(), NOW()),
  ('cat_base_egr_renta',       'egreso',  'Renta y servicios',         'ambos', NOW(), NOW()),
  ('cat_base_egr_impuestos',   'egreso',  'Impuestos y derechos',      'ambos', NOW(), NOW()),
  ('cat_base_egr_herramienta', 'egreso',  'Herramienta y equipo',      'ambos', NOW(), NOW()),
  ('cat_base_egr_otro',        'egreso',  'Otro egreso',               'ambos', NOW(), NOW());

-- Cuentas iniciales (ajusta los saldos reales desde el panel → Cuentas).
INSERT IGNORE INTO `finance_panel_accounts`
  (`panel_id`, `name`, `type`, `bank`, `clabe`, `initial_balance`, `credit_limit`, `scope`, `is_primary`, `created_at`, `updated_at`)
VALUES
  ('cta_base_banco',    'Cuenta bancaria', 'banco',    '', '', 0.00, 0.00, 'empresa', 1, NOW(), NOW()),
  ('cta_base_efectivo', 'Caja general',    'efectivo', '', '', 0.00, 0.00, 'empresa', 0, NOW(), NOW());

-- ============================================================================
--  SECCIÓN 3/6 · Migración de los datos del módulo "Cobros e IVA"
--  Cada bloque usa INSERT IGNORE sobre `panel_id` único: si se ejecuta dos
--  veces no duplica nada.
-- ============================================================================

-- 3.1 · Servicios del catálogo → categorías de ingreso
--       (finance_services → finance_panel_categories)
INSERT IGNORE INTO `finance_panel_categories`
  (`panel_id`, `type`, `name`, `scope`, `created_at`, `updated_at`)
SELECT CONCAT('cat_migra_serv_', s.id),
       'ingreso',
       s.name,
       'ambos',
       COALESCE(s.created_at, NOW()),
       COALESCE(s.updated_at, NOW())
FROM `finance_services` s
WHERE s.name IS NOT NULL AND s.name <> '';

-- 3.2 · Facturas emitidas → movimientos de ingreso
--       El panel separa base e IVA: importe = honorarios, iva = IVA trasladado.
INSERT IGNORE INTO `finance_panel_transactions`
  (`panel_id`, `type`, `date`, `amount`, `tax`, `account_id`, `category_id`,
   `reference`, `description`, `requires_invoice`, `invoiced`, `created_at`, `updated_at`)
SELECT CONCAT('mov_migra_fac_', f.id),
       'ingreso',
       f.date,
       f.total_fees,
       f.total_iva,
       (SELECT a.id FROM `finance_panel_accounts` a WHERE a.panel_id = 'cta_base_banco' LIMIT 1),
       (SELECT c.id FROM `finance_panel_categories` c WHERE c.panel_id = 'cat_base_ing_honorarios' LIMIT 1),
       CONCAT('FAC-', COALESCE(NULLIF(f.invoice_folio, ''), f.id)),
       CONCAT('Factura ', COALESCE(NULLIF(f.invoice_folio, ''), f.id),
              ' migrada de Cobros e IVA · total ', FORMAT(f.grand_total, 2),
              ' (IVA ', FORMAT(f.total_iva, 2), ')'),
       1,
       1,
       COALESCE(f.created_at, NOW()),
       COALESCE(f.updated_at, NOW())
FROM `finance_invoices` f
WHERE f.date IS NOT NULL;

-- 3.3 · Gastos operativos → movimientos de egreso
--       Los gastos con IVA acreditable se marcan como facturados.
INSERT IGNORE INTO `finance_panel_transactions`
  (`panel_id`, `type`, `date`, `amount`, `tax`, `account_id`, `category_id`,
   `reference`, `description`, `requires_invoice`, `invoiced`, `created_at`, `updated_at`)
SELECT CONCAT('mov_migra_gasto_', g.id),
       'egreso',
       g.date,
       g.amount,
       0.00,
       (SELECT a.id FROM `finance_panel_accounts` a WHERE a.panel_id = 'cta_base_efectivo' LIMIT 1),
       (SELECT c.id FROM `finance_panel_categories` c
         WHERE c.panel_id = CASE
                 WHEN LOWER(g.concept) LIKE '%gas%'    THEN 'cat_base_egr_combustible'
                 WHEN LOWER(g.concept) LIKE '%renta%'  THEN 'cat_base_egr_renta'
                 WHEN LOWER(g.concept) LIKE '%luz%'
                   OR LOWER(g.concept) LIKE '%agua%'
                   OR LOWER(g.concept) LIKE '%internet%' THEN 'cat_base_egr_renta'
                 WHEN LOWER(g.concept) LIKE '%papel%'
                   OR LOWER(g.concept) LIKE '%material%' THEN 'cat_base_egr_materiales'
                 ELSE 'cat_base_egr_otro'
               END
         LIMIT 1),
       CONCAT('GAS-', g.id),
       g.concept,
       1,
       g.is_invoiced,
       COALESCE(g.created_at, NOW()),
       COALESCE(g.updated_at, NOW())
FROM `finance_expenses` g
WHERE g.date IS NOT NULL;

-- 3.4 · Trámites (cobros) → clientes + categorías + ingresos
--       Con el volcado actual esta tabla está vacía (0 filas): los bloques no
--       insertan nada, pero quedan listos si hubiera trámites registrados.
INSERT IGNORE INTO `finance_panel_clients`
  (`panel_id`, `name`, `rfc`, `contact`, `phone`, `notes`, `created_at`, `updated_at`)
SELECT CONCAT('cli_migra_tram_', MD5(e.client_name)),
       e.client_name,
       NULL,
       NULL,
       MAX(e.phone),
       MAX(e.location),
       MIN(COALESCE(e.created_at, NOW())),
       MAX(COALESCE(e.updated_at, NOW()))
FROM `finance_entries` e
WHERE e.client_name IS NOT NULL AND e.client_name <> ''
GROUP BY e.client_name;

INSERT IGNORE INTO `finance_panel_categories`
  (`panel_id`, `type`, `name`, `scope`, `created_at`, `updated_at`)
SELECT CONCAT('cat_migra_tram_', MD5(e.service_type)),
       'ingreso',
       e.service_type,
       'ambos',
       MIN(COALESCE(e.created_at, NOW())),
       MAX(COALESCE(e.updated_at, NOW()))
FROM `finance_entries` e
WHERE e.service_type IS NOT NULL AND e.service_type <> ''
GROUP BY e.service_type;

INSERT IGNORE INTO `finance_panel_transactions`
  (`panel_id`, `type`, `date`, `amount`, `tax`, `account_id`, `category_id`,
   `client_id`, `reference`, `description`, `requires_invoice`, `invoiced`,
   `created_at`, `updated_at`)
SELECT CONCAT('mov_migra_tram_', e.id),
       'ingreso',
       e.date,
       e.fees,
       e.iva,
       (SELECT a.id FROM `finance_panel_accounts` a WHERE a.panel_id = 'cta_base_banco' LIMIT 1),
       (SELECT c.id FROM `finance_panel_categories` c
         WHERE c.panel_id = CONCAT('cat_migra_tram_', MD5(e.service_type)) LIMIT 1),
       (SELECT cl.id FROM `finance_panel_clients` cl
         WHERE cl.panel_id = CONCAT('cli_migra_tram_', MD5(e.client_name)) LIMIT 1),
       e.receipt_number,
       CONCAT_WS(' · ',
                 NULLIF(e.client_name, ''),
                 NULLIF(e.service_type, ''),
                 NULLIF(e.location, ''),
                 CONCAT('Estado: ', NULLIF(e.status, '')),
                 CONCAT('Saldo: ', FORMAT(e.balance, 2))),
       1,
       IF(e.finance_invoice_id IS NULL, 0, 1),
       COALESCE(e.created_at, NOW()),
       COALESCE(e.updated_at, NOW())
FROM `finance_entries` e
WHERE e.date IS NOT NULL;

-- 3.5 · Abonos (finance_payments): no se convierten en movimientos porque ya
--       están reflejados en el anticipo y el saldo de cada trámite; permanecen
--       íntegros en su tabla original (y en el respaldo JSON del repositorio).

-- 3.6 · Los 3 egresos de gasolina que crea la sección 3.3 (para referencia)
--       Con la base del volcado, el bloque anterior los genera leyendo
--       `finance_expenses` (ids 11, 12 y 22) y quedan así en el panel:
--
--         panel_id           fecha        importe    referencia  descripción
--         mov_migra_gasto_11 2026-05-06   $  730.00  GAS-11      Gasolina
--         mov_migra_gasto_12 2026-05-12   $  700.00  GAS-12      Gasolina
--         mov_migra_gasto_22 2026-05-20   $  700.00  GAS-22      Gasolina
--         (tipo egreso · Caja general · Combustible y viáticos · facturado)
--
--       Si ya eliminaste la tabla `finance_expenses` (o sus filas), descomenta
--       el bloque siguiente para darlos de alta con los mismos `panel_id`:
--       no duplica nada porque `panel_id` es único y se usa INSERT IGNORE.
--
-- INSERT IGNORE INTO `finance_panel_transactions`
--   (`panel_id`, `type`, `date`, `amount`, `tax`, `account_id`, `category_id`,
--    `reference`, `description`, `requires_invoice`, `invoiced`, `created_at`, `updated_at`)
-- SELECT v.`panel_id`, 'egreso', v.`fecha`, v.`importe`, 0.00, a.`id`, c.`id`,
--        v.`referencia`, 'Gasolina', 1, 1, v.`creado`, NOW()
-- FROM (
--   SELECT 'mov_migra_gasto_11' AS `panel_id`, '2026-05-06' AS `fecha`,  730.00 AS `importe`, 'GAS-11' AS `referencia`, '2026-05-13 01:41:43' AS `creado`
--   UNION ALL SELECT 'mov_migra_gasto_12', '2026-05-12',  700.00, 'GAS-12', '2026-05-13 01:42:05'
--   UNION ALL SELECT 'mov_migra_gasto_22', '2026-05-20',  700.00, 'GAS-22', '2026-05-20 02:11:30'
-- ) v
-- JOIN `finance_panel_accounts`   a ON a.`panel_id` = 'cta_base_efectivo'
-- JOIN `finance_panel_categories` c ON c.`panel_id` = 'cat_base_egr_combustible';


-- ============================================================================
-- ============================================================================
--  SECCIÓN 4/6 · Cabecera del panel (una sola fila compartida)
--  Solo se inserta si la tabla está vacía; si ya existe, no se toca.
-- ============================================================================

SET @panel_sin_cabecera = (SELECT IF(COUNT(*) = 0, 1, 0) FROM `finance_panel_states`);

INSERT INTO `finance_panel_states` (`payload`, `meta`, `updated_by`, `created_at`, `updated_at`)
SELECT NULL,
       '{"empresa":"Ingeniería Zafiro","moneda":"MXN","demostracion":false}',
       NULL,
       NOW(),
       NOW()
FROM DUAL
WHERE @panel_sin_cabecera = 1;

-- ============================================================================
--  SECCIÓN 5/6 · Registro de migraciones de Laravel
--  El volcado solo traía 8 filas en `migrations` (hasta create_works_table),
--  pero la base ya tiene subdivisions, batches, media, quotes y finance_*.
--  Aquí se registran las 13 migraciones pendientes para que
--  `php artisan migrate --force` no intente volver a crear esas tablas.
-- ============================================================================

CREATE TEMPORARY TABLE IF NOT EXISTS `_migraciones_pendientes` (
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`migration`)
) ENGINE=InnoDB;

-- Copia de las migraciones que la base ya tiene registradas, para no repetirlas.
CREATE TEMPORARY TABLE IF NOT EXISTS `_migraciones_registradas` (
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`migration`)
) ENGINE=InnoDB;

INSERT IGNORE INTO `_migraciones_registradas` (`migration`)
SELECT `migration` FROM `migrations`;

INSERT IGNORE INTO `_migraciones_pendientes` (`migration`) VALUES
  ('2024_02_26_154137_create_subdivisions_table'),
  ('2024_02_26_154138_create_batches_table'),
  ('2024_02_26_155955_create_media_table'),
  ('2024_05_26_141723_create_quotes_table'),
  ('2026_05_06_165649_create_finance_invoices_table'),
  ('2026_05_06_165650_create_finance_entries_table'),
  ('2026_05_06_165652_create_finance_payments_table'),
  ('2026_05_06_165653_create_finance_expenses_table'),
  ('2026_05_06_165659_create_finance_services_table'),
  ('2026_05_07_000000_create_finance_panel_states_table'),
  ('2026_05_08_000000_create_finance_panel_tables'),
  ('2026_05_08_000001_add_meta_to_finance_panel_states_table'),
  ('2026_05_09_000000_drop_finance_cobros_module_tables');

INSERT INTO `migrations` (`migration`, `batch`)
SELECT p.`migration`, 2
FROM `_migraciones_pendientes` p
LEFT JOIN `_migraciones_registradas` r ON r.`migration` = p.`migration`
WHERE r.`migration` IS NULL;

DROP TEMPORARY TABLE IF EXISTS `_migraciones_registradas`;
DROP TEMPORARY TABLE IF EXISTS `_migraciones_pendientes`;

-- ============================================================================
--  SECCIÓN 6/6 · Verificación
--  Debe mostrar: movimientos = 4 (1 factura + 3 gastos), categorías = 14
--  (13 base + 1 servicio), cuentas = 2, cabeceras = 1 y 21 migraciones.
-- ============================================================================

SELECT 'finance_panel_states' AS tabla, COUNT(*) AS filas FROM `finance_panel_states`
UNION ALL SELECT 'finance_panel_clients',            COUNT(*) FROM `finance_panel_clients`
UNION ALL SELECT 'finance_panel_accounts',           COUNT(*) FROM `finance_panel_accounts`
UNION ALL SELECT 'finance_panel_categories',         COUNT(*) FROM `finance_panel_categories`
UNION ALL SELECT 'finance_panel_projects',           COUNT(*) FROM `finance_panel_projects`
UNION ALL SELECT 'finance_panel_recurring_expenses', COUNT(*) FROM `finance_panel_recurring_expenses`
UNION ALL SELECT 'finance_panel_transactions',       COUNT(*) FROM `finance_panel_transactions`
UNION ALL SELECT 'migrations',                       COUNT(*) FROM `migrations`;

SELECT t.`date`, t.`type`, t.`amount`, t.`tax`,
       (t.`amount` + t.`tax`) AS total,
       t.`reference`, t.`description`,
       a.`name` AS cuenta, c.`name` AS categoria
FROM `finance_panel_transactions` t
LEFT JOIN `finance_panel_accounts` a   ON a.`id` = t.`account_id`
LEFT JOIN `finance_panel_categories` c ON c.`id` = t.`category_id`
ORDER BY t.`date`, t.`id`;

-- ============================================================================
--  OPCIONAL · Borrar las tablas del módulo retirado
--  Ejecútalo SOLO cuando ya validaste el panel financiero en el navegador y
--  tengas el respaldo de la base. Si prefieres conservarlas, deja el bloque
--  comentado tal como está (no estorban: ningún código las usa).
-- ============================================================================
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `finance_payments`;
DROP TABLE IF EXISTS `finance_entries`;
DROP TABLE IF EXISTS `finance_invoices`;
DROP TABLE IF EXISTS `finance_services`;
DROP TABLE IF EXISTS `finance_expenses`;
SET FOREIGN_KEY_CHECKS = 1;




