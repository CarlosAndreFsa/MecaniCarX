-- --------------------------------------------------------
-- Servidor:                     127.0.0.1
-- Versão do servidor:           8.4.3 - MySQL Community Server - GPL
-- OS do Servidor:               Win64
-- HeidiSQL Versão:              12.8.0.6908
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

-- Copiando estrutura para tabela mecanicarx.accounts_receivable
CREATE TABLE IF NOT EXISTS `accounts_receivable` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `customer_id` bigint unsigned NOT NULL,
  `service_order_id` bigint unsigned DEFAULT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `issue_date` date NOT NULL,
  `total` decimal(12,2) NOT NULL,
  `status` enum('pending','partially_paid','paid','canceled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `accounts_receivable_service_order_id_unique` (`service_order_id`),
  KEY `accounts_receivable_company_id_foreign` (`company_id`),
  KEY `accounts_receivable_customer_id_foreign` (`customer_id`),
  CONSTRAINT `accounts_receivable_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `accounts_receivable_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `accounts_receivable_service_order_id_foreign` FOREIGN KEY (`service_order_id`) REFERENCES `service_orders` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Copiando dados para a tabela mecanicarx.accounts_receivable: ~2 rows (aproximadamente)
INSERT INTO `accounts_receivable` (`id`, `company_id`, `customer_id`, `service_order_id`, `description`, `issue_date`, `total`, `status`, `notes`, `created_at`, `updated_at`) VALUES
	(1, 1, 16, NULL, 'TESTE', '2026-11-23', 380.00, 'partially_paid', 'OBS ESTE', '2026-11-24 02:12:54', '2026-11-24 02:14:18'),
	(2, 1, 9, 1, 'Ordem de Serviço OS-1795302194', '2026-11-23', 415.00, 'partially_paid', NULL, '2026-11-24 02:20:11', '2026-11-24 02:58:49');

-- Copiando estrutura para tabela mecanicarx.addresses
CREATE TABLE IF NOT EXISTS `addresses` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `addressable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `addressable_id` bigint unsigned NOT NULL,
  `street` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `complement` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `district` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `city` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `state` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `country` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `zip_code` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `addresses_addressable_type_addressable_id_index` (`addressable_type`,`addressable_id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Copiando dados para a tabela mecanicarx.addresses: ~14 rows (aproximadamente)
INSERT INTO `addresses` (`id`, `addressable_type`, `addressable_id`, `street`, `number`, `complement`, `district`, `city`, `state`, `country`, `zip_code`, `created_at`, `updated_at`) VALUES
	(1, 'App\\Models\\Customer', 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-21 19:54:07', '2026-11-21 19:54:07'),
	(2, 'App\\Models\\Customer', 3, 'Avenida Cesar Romero', '1259', NULL, 'Parque Getúlio Vargas', 'Feira de Santana', '489', NULL, '44076-654', '2026-11-21 21:44:06', '2026-11-21 21:44:06'),
	(3, 'App\\Models\\Customer', 4, 'Avenida Cesar Romero', '1259', NULL, 'Parque Getúlio Vargas', 'Feira de Santana', '489', NULL, '44076-654', '2026-11-21 21:48:45', '2026-11-21 21:48:45'),
	(4, 'App\\Models\\Customer', 5, 'Avenida Cesar Romero', '1259', NULL, 'Parque Getúlio Vargas', 'Feira de Santana', '489', NULL, '44076-654', '2026-11-21 21:49:40', '2026-11-21 21:49:40'),
	(5, 'App\\Models\\Customer', 6, 'Avenida Cesar Romero', '1259', NULL, 'Parque Getúlio Vargas', 'Feira de Santana', '489', NULL, '44076-654', '2026-11-21 22:45:37', '2026-11-21 22:45:37'),
	(6, 'App\\Models\\Customer', 7, 'Avenida Cesar Romero', '1259', NULL, 'Parque Getúlio Vargas', 'Feira de Santana', '489', NULL, '44076-654', '2026-11-21 22:51:48', '2026-11-21 22:51:48'),
	(7, 'App\\Models\\Customer', 8, 'Avenida Cesar Romero', '1259', NULL, 'Parque Getúlio Vargas', 'Feira de Santana', '489', NULL, '44076-654', '2026-11-21 22:53:49', '2026-11-21 22:53:49'),
	(8, 'App\\Models\\Customer', 9, 'Avenida Cesar Romero', '1259', NULL, 'Parque Getúlio Vargas', 'Feira de Santana', '489', NULL, '44076-654', '2026-11-21 22:58:34', '2026-11-21 22:58:34'),
	(9, 'App\\Models\\Customer', 10, 'Avenida Cesar Romero', '1259', NULL, 'Parque Getúlio Vargas', 'Feira de Santana', '489', NULL, '44076-654', '2026-11-21 23:11:52', '2026-11-21 23:11:52'),
	(10, 'App\\Models\\Customer', 11, 'Avenida Cesar Romero', '1259', NULL, 'Parque Getúlio Vargas', 'Feira de Santana', '489', NULL, '44076-654', '2026-11-21 23:17:20', '2026-11-21 23:17:20'),
	(11, 'App\\Models\\Customer', 12, 'Avenida Cesar Romero', '1259', NULL, 'Parque Getúlio Vargas', 'Feira de Santana', '489', NULL, '44076-654', '2026-11-21 23:38:29', '2026-11-21 23:38:29'),
	(12, 'App\\Models\\Customer', 13, 'Avenida Cesar Romero', '1259', NULL, 'Parque Getúlio Vargas', 'Feira de Santana', '489', NULL, '44076654', '2026-11-21 23:39:47', '2026-11-21 23:39:47'),
	(13, 'App\\Models\\Customer', 14, 'Avenida Cesar Romero', '1259', NULL, 'Parque Getúlio Vargas', 'Feira de Santana', '489', NULL, '44076654', '2026-11-21 23:40:22', '2026-11-21 23:40:22'),
	(14, 'App\\Models\\Customer', 15, 'Avenida Cesar Romero', '1259', NULL, 'Parque Getúlio Vargas', 'Feira de Santana', '489', NULL, '44076654', '2026-11-21 23:47:43', '2026-11-21 23:47:43'),
	(15, 'App\\Models\\Customer', 16, 'Avenida Cesar Romero', '1259', NULL, 'Parque Getúlio Vargas', 'Feira de Santana', '489', NULL, '44076654', '2026-11-21 23:49:45', '2026-11-21 23:49:45');

-- Copiando estrutura para tabela mecanicarx.brands
CREATE TABLE IF NOT EXISTS `brands` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `brands_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Copiando dados para a tabela mecanicarx.brands: ~29 rows (aproximadamente)
INSERT INTO `brands` (`id`, `name`, `created_at`, `updated_at`) VALUES
	(1, 'Audi', '2026-11-21 19:09:51', '2026-11-21 19:09:51'),
	(2, 'BMW', '2026-11-21 19:09:51', '2026-11-21 19:09:51'),
	(3, 'BYD', '2026-11-21 19:09:51', '2026-11-21 19:09:51'),
	(4, 'Caoa Chery', '2026-11-21 19:09:51', '2026-11-21 19:12:09'),
	(5, 'Chevrolet', '2026-11-21 19:09:51', '2026-11-21 19:09:51'),
	(6, 'Citroën', '2026-11-21 19:09:51', '2026-11-21 19:09:51'),
	(7, 'Dodge', '2026-11-21 19:09:51', '2026-11-21 19:09:51'),
	(8, 'Fiat', '2026-11-21 19:09:51', '2026-11-21 19:09:51'),
	(9, 'Ford', '2026-11-21 19:09:51', '2026-11-21 19:09:51'),
	(10, 'GWM', '2026-11-21 19:09:51', '2026-11-21 19:09:51'),
	(11, 'Honda', '2026-11-21 19:09:51', '2026-11-21 19:09:51'),
	(12, 'Hyundai', '2026-11-21 19:09:51', '2026-11-21 19:09:51'),
	(13, 'Iveco', '2026-11-21 19:09:51', '2026-11-21 19:09:51'),
	(14, 'JAC', '2026-11-21 19:09:51', '2026-11-21 19:09:51'),
	(15, 'Jeep', '2026-11-21 19:09:51', '2026-11-21 19:09:51'),
	(16, 'Kia', '2026-11-21 19:09:51', '2026-11-21 19:09:51'),
	(17, 'Land Rover', '2026-11-21 19:09:51', '2026-11-21 19:09:51'),
	(18, 'Mercedes-Benz', '2026-11-21 19:09:51', '2026-11-21 19:09:51'),
	(19, 'Mitsubishi', '2026-11-21 19:09:51', '2026-11-21 19:09:51'),
	(20, 'Nissan', '2026-11-21 19:09:51', '2026-11-21 19:09:51'),
	(21, 'Peugeot', '2026-11-21 19:09:51', '2026-11-21 19:09:51'),
	(22, 'Porsche', '2026-11-21 19:09:51', '2026-11-21 19:09:51'),
	(23, 'RAM', '2026-11-21 19:09:51', '2026-11-21 19:09:51'),
	(24, 'Renault', '2026-11-21 19:09:51', '2026-11-21 19:09:51'),
	(25, 'Subaru', '2026-11-21 19:09:51', '2026-11-21 19:09:51'),
	(26, 'Suzuki', '2026-11-21 19:09:51', '2026-11-21 19:09:51'),
	(27, 'Toyota', '2026-11-21 19:09:51', '2026-11-21 19:09:51'),
	(28, 'Volkswagen', '2026-11-21 19:09:51', '2026-11-21 19:09:51'),
	(29, 'Volvo', '2026-11-21 19:09:51', '2026-11-21 19:09:51');

-- Copiando estrutura para tabela mecanicarx.cache
CREATE TABLE IF NOT EXISTS `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Copiando dados para a tabela mecanicarx.cache: ~6 rows (aproximadamente)
INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
	('laravel-cache-programadorfsaba@gmail.com|127.0.0.1', 'i:1;', 1795277409),
	('laravel-cache-programadorfsaba@gmail.com|127.0.0.1:timer', 'i:1795277409;', 1795277409),
	('mecanicarx-cache-5c785c036466adea360111aa28563bfd556b5fba', 'i:1;', 1795305059),
	('mecanicarx-cache-5c785c036466adea360111aa28563bfd556b5fba:timer', 'i:1795305059;', 1795305059),
	('mecanicarx-cache-adm@mecanicarx.com.br|127.0.0.1', 'i:1;', 1795312105),
	('mecanicarx-cache-adm@mecanicarx.com.br|127.0.0.1:timer', 'i:1795312104;', 1795312104);

-- Copiando estrutura para tabela mecanicarx.cache_locks
CREATE TABLE IF NOT EXISTS `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Copiando dados para a tabela mecanicarx.cache_locks: ~0 rows (aproximadamente)

-- Copiando estrutura para tabela mecanicarx.companies
CREATE TABLE IF NOT EXISTS `companies` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_fantasy` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cpf_cnpj` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `website` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `companies_cpf_cnpj_unique` (`cpf_cnpj`),
  UNIQUE KEY `companies_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Copiando dados para a tabela mecanicarx.companies: ~0 rows (aproximadamente)
INSERT INTO `companies` (`id`, `name`, `name_fantasy`, `cpf_cnpj`, `email`, `phone`, `website`, `logo`, `created_at`, `updated_at`) VALUES
	(1, 'Oficina MecaniCarX', 'Customer-focused coherent toolset', '38183985141141', 'clementine51@zieme.com', '+1-484-867-0079', 'https://www.adams.net/expedita-excepturi-nisi-ipsum-possimus', NULL, '2026-11-21 16:15:28', '2026-11-21 16:15:28');

-- Copiando estrutura para tabela mecanicarx.customers
CREATE TABLE IF NOT EXISTS `customers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_fantasy` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cpf_cnpj` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `website` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `customers_cpf_cnpj_unique` (`cpf_cnpj`),
  UNIQUE KEY `customers_email_unique` (`email`),
  KEY `customers_company_id_foreign` (`company_id`),
  CONSTRAINT `customers_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Copiando dados para a tabela mecanicarx.customers: ~3 rows (aproximadamente)
INSERT INTO `customers` (`id`, `company_id`, `name`, `name_fantasy`, `cpf_cnpj`, `email`, `phone`, `website`, `active`, `created_at`, `updated_at`) VALUES
	(1, 1, 'Carlos André', 'Carlos André', NULL, 'carlosandrefsaba@gmail.com', NULL, NULL, 0, '2026-11-21 19:54:07', '2026-11-21 23:58:44'),
	(9, 1, 'Carlos André Almeida de Jesus', 'Carlos André Almeida de Jesus', NULL, 'toquedearoma03@gmail.com', '75991988768', NULL, 0, '2026-11-21 22:58:29', '2026-11-21 23:58:52'),
	(16, 1, 'programador', 'programador', NULL, 'programadorfsaba@gmail.com', '75991988768', NULL, 1, '2026-11-21 23:49:45', '2026-11-21 23:49:45');

-- Copiando estrutura para tabela mecanicarx.failed_jobs
CREATE TABLE IF NOT EXISTS `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Copiando dados para a tabela mecanicarx.failed_jobs: ~0 rows (aproximadamente)

-- Copiando estrutura para tabela mecanicarx.jobs
CREATE TABLE IF NOT EXISTS `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Copiando dados para a tabela mecanicarx.jobs: ~0 rows (aproximadamente)

-- Copiando estrutura para tabela mecanicarx.job_batches
CREATE TABLE IF NOT EXISTS `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Copiando dados para a tabela mecanicarx.job_batches: ~0 rows (aproximadamente)

-- Copiando estrutura para tabela mecanicarx.migrations
CREATE TABLE IF NOT EXISTS `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Copiando dados para a tabela mecanicarx.migrations: ~15 rows (aproximadamente)
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
	(1, '0001_01_01_000000_create_users_table', 1),
	(2, '0001_01_01_000001_create_cache_table', 1),
	(3, '0001_01_01_000002_create_jobs_table', 1),
	(4, '2026_01_02_203136_create_companies_table', 1),
	(5, '2026_01_02_212041_add_company_id_to_users_table', 1),
	(6, '2026_01_03_003955_create_addresses_table', 1),
	(7, '2026_01_03_214427_add_role_active_to_users_table', 1),
	(8, '2026_02_24_221914_create_customers_table', 1),
	(9, '2026_03_04_215641_create_service_orders_table', 1),
	(10, '2026_03_15_115111_create_brands_table', 1),
	(11, '2026_03_15_115910_create_vehicles_table', 1),
	(12, '2026_03_15_134854_add_vehicle_id_to_service_orders_table', 1),
	(13, '2026_11_21_181000_add_customer_id_to_users_table', 2),
	(14, '2026_11_21_190000_add_password_must_be_changed_to_users_table', 3),
	(15, '2026_11_23_230000_create_accounts_receivable_table', 4);

-- Copiando estrutura para tabela mecanicarx.password_reset_tokens
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Copiando dados para a tabela mecanicarx.password_reset_tokens: ~0 rows (aproximadamente)

-- Copiando estrutura para tabela mecanicarx.receivable_installments
CREATE TABLE IF NOT EXISTS `receivable_installments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `account_receivable_id` bigint unsigned NOT NULL,
  `number` int unsigned NOT NULL,
  `due_date` date NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `received_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `status` enum('pending','paid','canceled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `payment_method` enum('cash','pix','card') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `receivable_installments_account_receivable_id_number_unique` (`account_receivable_id`,`number`),
  CONSTRAINT `receivable_installments_account_receivable_id_foreign` FOREIGN KEY (`account_receivable_id`) REFERENCES `accounts_receivable` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Copiando dados para a tabela mecanicarx.receivable_installments: ~7 rows (aproximadamente)
INSERT INTO `receivable_installments` (`id`, `account_receivable_id`, `number`, `due_date`, `amount`, `received_amount`, `status`, `payment_method`, `paid_at`, `notes`, `created_at`, `updated_at`) VALUES
	(1, 1, 1, '2026-12-23', 126.67, 126.67, 'paid', 'cash', '2026-11-24 02:14:18', NULL, '2026-11-24 02:12:59', '2026-11-24 02:14:18'),
	(2, 1, 2, '2027-01-23', 126.67, 0.00, 'pending', NULL, NULL, NULL, '2026-11-24 02:12:59', '2026-11-24 02:12:59'),
	(3, 1, 3, '2027-02-23', 126.66, 0.00, 'pending', NULL, NULL, NULL, '2026-11-24 02:12:59', '2026-11-24 02:12:59'),
	(4, 2, 1, '2026-10-08', 103.75, 0.00, 'pending', NULL, NULL, NULL, '2026-11-24 02:20:11', '2026-11-24 02:20:11'),
	(5, 2, 2, '2026-11-08', 103.75, 103.75, 'paid', 'cash', '2026-11-24 02:58:49', NULL, '2026-11-24 02:20:11', '2026-11-24 02:58:49'),
	(6, 2, 3, '2026-12-08', 103.75, 0.00, 'pending', NULL, NULL, NULL, '2026-11-24 02:20:11', '2026-11-24 02:20:11'),
	(7, 2, 4, '2027-01-08', 103.75, 0.00, 'pending', NULL, NULL, NULL, '2026-11-24 02:20:11', '2026-11-24 02:20:11');

-- Copiando estrutura para tabela mecanicarx.service_orders
CREATE TABLE IF NOT EXISTS `service_orders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `customer_id` bigint unsigned NOT NULL,
  `vehicle_id` bigint unsigned DEFAULT NULL,
  `number` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `technical_description` text COLLATE utf8mb4_unicode_ci,
  `customer_description` text COLLATE utf8mb4_unicode_ci,
  `labor_cost` decimal(10,2) NOT NULL DEFAULT '0.00',
  `parts_cost` decimal(10,2) NOT NULL DEFAULT '0.00',
  `total` decimal(10,2) NOT NULL DEFAULT '0.00',
  `status` enum('open','in_progress','completed','canceled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `entry_date` date NOT NULL,
  `delivery_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `service_orders_number_unique` (`number`),
  KEY `service_orders_company_id_foreign` (`company_id`),
  KEY `service_orders_customer_id_foreign` (`customer_id`),
  KEY `service_orders_vehicle_id_foreign` (`vehicle_id`),
  CONSTRAINT `service_orders_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `service_orders_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `service_orders_vehicle_id_foreign` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Copiando dados para a tabela mecanicarx.service_orders: ~1 rows (aproximadamente)
INSERT INTO `service_orders` (`id`, `company_id`, `customer_id`, `vehicle_id`, `number`, `title`, `technical_description`, `customer_description`, `labor_cost`, `parts_cost`, `total`, `status`, `entry_date`, `delivery_date`, `created_at`, `updated_at`) VALUES
	(1, 1, 9, 4, 'OS-1795302194', 'teste', NULL, 'teste', 415.00, 149.99, 564.99, 'completed', '2026-11-21', '2026-11-23', '2026-11-21 23:03:14', '2026-11-26 01:22:30');

-- Copiando estrutura para tabela mecanicarx.sessions
CREATE TABLE IF NOT EXISTS `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Copiando dados para a tabela mecanicarx.sessions: ~2 rows (aproximadamente)
INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
	('WwRzoz5KdbtfZVmbcLWwOp6Q9xug5PZ06p3ZbNjB', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'YTo2OntzOjY6Il90b2tlbiI7czo0MDoiTmlsMDZjcE9Ea3VoTGh2ZmN6T1RxZHRNMWlUeTUydlR4T281R3l4aCI7czozOiJ1cmwiO2E6MDp7fXM6OToiX3ByZXZpb3VzIjthOjI6e3M6MzoidXJsIjtzOjQzOiJodHRwOi8vMTI3LjAuMC4xOjgwMDAvYWNjb3VudHMtcmVjZWl2YWJsZS8xIjtzOjU6InJvdXRlIjtzOjI0OiJhY2NvdW50cy1yZWNlaXZhYmxlLnNob3ciO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxO3M6MTc6InBhc3N3b3JkX2hhc2hfd2ViIjtzOjY0OiIwZGVjZmY4N2I5NjViZmZjNWE2NDBiN2NjYzRlYWJiZGI1OTQ5MjEwZTQ4ZjkwNmRiMjliODBkMTI3Yzk2MGQzIjt9', 1795654768),
	('yEZYdkWFh33DRuzH2txCulVhSNnCw1xHvgXoh1TU', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', 'YTo2OntzOjY6Il90b2tlbiI7czo0MDoiOEFWNVdnODV4UUR3QkNrV3MxRUZIME1GNjRGczZlMGhCZ1l0a0xvWiI7czozOiJ1cmwiO2E6MDp7fXM6OToiX3ByZXZpb3VzIjthOjI6e3M6MzoidXJsIjtzOjQxOiJodHRwOi8vMTI3LjAuMC4xOjgwMDAvYWNjb3VudHMtcmVjZWl2YWJsZSI7czo1OiJyb3V0ZSI7czoyNToiYWNjb3VudHMtcmVjZWl2YWJsZS5pbmRleCI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjE7czoxNzoicGFzc3dvcmRfaGFzaF93ZWIiO3M6NjQ6IjBkZWNmZjg3Yjk2NWJmZmM1YTY0MGI3Y2NjNGVhYmJkYjU5NDkyMTBlNDhmOTA2ZGIyOWI4MGQxMjdjOTYwZDMiO30=', 1795659691);

-- Copiando estrutura para tabela mecanicarx.users
CREATE TABLE IF NOT EXISTS `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'employee',
  `active` tinyint(1) NOT NULL DEFAULT '1',
  `password_must_be_changed` tinyint(1) NOT NULL DEFAULT '0',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `company_id` bigint unsigned DEFAULT NULL,
  `customer_id` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_company_id_foreign` (`company_id`),
  KEY `users_customer_id_foreign` (`customer_id`),
  CONSTRAINT `users_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `users_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Copiando dados para a tabela mecanicarx.users: ~4 rows (aproximadamente)
INSERT INTO `users` (`id`, `name`, `email`, `email_verified_at`, `password`, `role`, `active`, `password_must_be_changed`, `remember_token`, `created_at`, `updated_at`, `company_id`, `customer_id`) VALUES
	(1, 'Admin', 'admin@mecanicarx.com.br', '2026-11-21 16:15:36', '$2y$12$U7/jbgue6V3ifyNENSXX8OkgL8OOnXCyjq0OLKyXbvWBXouAkXade', 'super-admin', 1, 0, '8YhECymLiVFFPFTg7i8jtcDsFVZvU4fPdG33RKjNu8TNPuxzvozJq5gFWjIv', '2026-11-21 16:15:36', '2026-11-21 18:44:47', 1, NULL),
	(2, 'teste', 'teste@mecanicarx.com.br', NULL, '$2y$12$YsnbV88nDrmrQy60mV9.X.pEtFa4frMXz1yGLSh31WmcDhlg25mKm', 'admin', 0, 0, NULL, '2026-11-21 21:00:47', '2026-11-21 21:11:36', 1, NULL),
	(3, 'teste2', 'teste2@mecanicarx.com.br', NULL, '$2y$12$aIFhlTewkauDC9ODw/ik7eH7eyMLOAiCqYF2BWaGyB4bvqmwmKI7G', 'client', 1, 0, NULL, '2026-11-21 21:02:15', '2026-11-21 21:02:15', 1, NULL),
	(13, 'programador', 'programadorfsaba@gmail.com', NULL, '$2y$12$Y.7BQHn4nfv/T5l4xPO.7.oAYbk0AvYJT3ygreRO8n0nn/t440dt.', 'client', 1, 0, NULL, '2026-11-21 23:49:45', '2026-11-21 23:50:14', 1, 16);

-- Copiando estrutura para tabela mecanicarx.vehicles
CREATE TABLE IF NOT EXISTS `vehicles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `customer_id` bigint unsigned NOT NULL,
  `brand_id` bigint unsigned NOT NULL,
  `model` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `plate` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `year` year DEFAULT NULL,
  `color` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vin` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `vehicles_plate_unique` (`plate`),
  KEY `vehicles_company_id_foreign` (`company_id`),
  KEY `vehicles_customer_id_foreign` (`customer_id`),
  KEY `vehicles_brand_id_foreign` (`brand_id`),
  CONSTRAINT `vehicles_brand_id_foreign` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `vehicles_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `vehicles_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Copiando dados para a tabela mecanicarx.vehicles: ~1 rows (aproximadamente)
INSERT INTO `vehicles` (`id`, `company_id`, `customer_id`, `brand_id`, `model`, `plate`, `year`, `color`, `vin`, `created_at`, `updated_at`) VALUES
	(4, 1, 9, 1, 'onix 1.0 LT', 'ozn-2c77', '2014', 'prata', NULL, '2026-11-21 23:01:33', '2026-11-21 23:01:33');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
