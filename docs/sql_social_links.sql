-- ============================================================================
-- Portal Dokumentasi Lapas Perempuan Semarang
-- SQL Siap Impor phpMyAdmin (Rumahweb Shared Hosting - Opsi Tanpa SSH/Terminal)
-- Tabel: social_links + 5 Data Awal Kanal Media Sosial Resmi
-- ============================================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `social_links` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `platform` varchar(40) NOT NULL,
  `label` varchar(80) NOT NULL,
  `handle` varchar(100) DEFAULT NULL,
  `url` varchar(500) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `social_links_active_sort_index` (`is_active`,`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data awal idempoten (aman dijalankan ulang tanpa menduplikasi platform yang sama)

INSERT INTO `social_links` (`platform`, `label`, `handle`, `url`, `is_active`, `sort_order`, `created_at`, `updated_at`)
SELECT 'instagram', 'Instagram', '@lapasperempuansemarang', 'https://www.instagram.com/lapasperempuansemarang/', 1, 1, NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `social_links` WHERE `platform` = 'instagram');

INSERT INTO `social_links` (`platform`, `label`, `handle`, `url`, `is_active`, `sort_order`, `created_at`, `updated_at`)
SELECT 'tiktok', 'TikTok', '@lppsemarang', 'https://www.tiktok.com/@lppsemarang', 1, 2, NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `social_links` WHERE `platform` = 'tiktok');

-- Threads wajib nonaktif (is_active = 0, url = NULL) sampai URL resmi diverifikasi admin
INSERT INTO `social_links` (`platform`, `label`, `handle`, `url`, `is_active`, `sort_order`, `created_at`, `updated_at`)
SELECT 'threads', 'Threads', '@lapasperempuansemarang', NULL, 0, 3, NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `social_links` WHERE `platform` = 'threads');

INSERT INTO `social_links` (`platform`, `label`, `handle`, `url`, `is_active`, `sort_order`, `created_at`, `updated_at`)
SELECT 'x', 'X (Twitter)', '@LPP_Semarang', 'https://twitter.com/LPP_Semarang', 1, 4, NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `social_links` WHERE `platform` = 'x');

INSERT INTO `social_links` (`platform`, `label`, `handle`, `url`, `is_active`, `sort_order`, `created_at`, `updated_at`)
SELECT 'youtube', 'YouTube', '@lapasperempuan_semarang', 'https://www.youtube.com/channel/UCelFb0lzKkQhuFRzvQooCdA', 1, 5, NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `social_links` WHERE `platform` = 'youtube');

-- Opsional: tandai migration telah dijalankan agar `php artisan migrate` tidak mencoba membuat ulang tabel
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2027_01_01_000001_create_social_links_table', COALESCE((SELECT MAX(`batch`) FROM (SELECT `batch` FROM `migrations`) AS `m`), 0) + 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2027_01_01_000001_create_social_links_table');
