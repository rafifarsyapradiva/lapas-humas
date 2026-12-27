-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: lapas_humas
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `albums`
--

DROP TABLE IF EXISTS `albums`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `albums` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `category_id` bigint(20) unsigned NOT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(191) NOT NULL,
  `event_date` date NOT NULL,
  `description` text DEFAULT NULL,
  `photographer` varchar(150) DEFAULT NULL,
  `cover_photo_path` varchar(255) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `is_cleared_for_public` tinyint(1) NOT NULL DEFAULT 0,
  `views_count` bigint(20) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `albums_slug_unique` (`slug`),
  KEY `albums_status_event_date_index` (`status`,`event_date`),
  KEY `albums_category_id_status_index` (`category_id`,`status`),
  KEY `albums_public_ordered_idx` (`status`,`is_cleared_for_public`,`event_date`),
  KEY `albums_public_category_idx` (`category_id`,`status`,`is_cleared_for_public`),
  KEY `albums_event_date_id_index` (`event_date`,`id`),
  KEY `albums_views_count_index` (`views_count`),
  KEY `albums_public_cat_date_idx` (`category_id`,`status`,`is_cleared_for_public`,`event_date`),
  KEY `albums_public_views_idx` (`status`,`is_cleared_for_public`,`views_count`,`event_date`),
  KEY `albums_updated_at_idx` (`updated_at`),
  CONSTRAINT `albums_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `albums`
--

LOCK TABLES `albums` WRITE;
/*!40000 ALTER TABLE `albums` DISABLE KEYS */;
INSERT INTO `albums` VALUES (16,22,'Upacara Bela Negara','upacara-bela-negara','2026-12-22',NULL,'Fadhil','albums/16/thumb/4d58f8a4-98d5-4253-b199-8b42bf483974.webp','published',1,1,'2026-12-27 04:09:39','2026-12-27 06:00:22'),(17,6,'Remisi Natal','remisi-natal','2026-12-27',NULL,'Fadhil','albums/17/thumb/90ed9b71-27da-455e-9d31-cfbc6b3e20dd.webp','published',1,1,'2026-12-27 06:25:55','2026-12-27 06:46:51');
/*!40000 ALTER TABLE `albums` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(191) NOT NULL,
  `description` text DEFAULT NULL,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `categories_slug_unique` (`slug`),
  KEY `categories_sort_order_index` (`sort_order`),
  KEY `categories_sort_order_name_idx` (`sort_order`,`name`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (6,'Kerohanian','kerohanian','Dokumentasi kegiatan pembinaan keagamaan, ibadah, pengajian, dan kerohanian Warga Binaan Pemasyarakatan maupun pegawai.',1,'2026-12-19 02:24:54','2026-12-19 02:24:54'),(7,'Kegiatan Kerja','kegiatan-kerja','Dokumentasi pelatihan kemandirian, bimbingan kerja, produksi karya, dan keterampilan Warga Binaan Pemasyarakatan.',2,'2026-12-19 02:24:54','2026-12-19 02:24:54'),(8,'Kesehatan','kesehatan','Dokumentasi layanan kesehatan, pemeriksaan medis, donor darah, dan penyuluhan hidup sehat di lingkungan lapas.',3,'2026-12-19 02:24:54','2026-12-19 02:24:54'),(9,'Pelantikan','pelantikan','Dokumentasi upacara pelantikan, serah terima jabatan, pengambilan sumpah, dan kegiatan kepegawaian resmi.',4,'2026-12-19 02:24:54','2026-12-19 02:24:54'),(21,'Reels','reels',NULL,5,'2026-12-27 05:47:56','2026-12-27 05:47:56'),(22,'Upacara','upacara',NULL,6,'2026-12-27 05:58:38','2026-12-27 05:58:38');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `instagram_highlights`
--

DROP TABLE IF EXISTS `instagram_highlights`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `instagram_highlights` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `post_url` varchar(500) NOT NULL,
  `post_type` varchar(20) NOT NULL DEFAULT 'post',
  `caption` text DEFAULT NULL,
  `thumbnail_path` varchar(255) NOT NULL,
  `posted_at` date DEFAULT NULL,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `is_cleared_for_public` tinyint(1) NOT NULL DEFAULT 0,
  `clicks_count` bigint(20) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `instagram_highlights_status_sort_order_index` (`status`,`sort_order`),
  KEY `ig_public_ordered_idx` (`status`,`is_cleared_for_public`,`sort_order`),
  KEY `ig_sort_order_posted_at_index` (`sort_order`,`posted_at`),
  KEY `ig_public_post_type_sort_idx` (`status`,`is_cleared_for_public`,`post_type`,`sort_order`),
  KEY `ig_public_clicks_idx` (`status`,`is_cleared_for_public`,`clicks_count`),
  KEY `ig_updated_at_idx` (`updated_at`)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `instagram_highlights`
--

LOCK TABLES `instagram_highlights` WRITE;
/*!40000 ALTER TABLE `instagram_highlights` DISABLE KEYS */;
INSERT INTO `instagram_highlights` VALUES (1,'https://www.instagram.com/p/DhCvm71GFEm/?dmpr=MzRlODBiNWFlZA==&avpt=MzRlODBiNWFlZA==','carousel','Dengan bimbingan pengajar dari Kementerian Agama Kota Semarang, warga binaan Lapas Perempuan Kelas IIA Semarang mengikuti kegiatan pembinaan mengaji sebagai upaya meningkatkan keimanan, memperbaiki bacaan Al-Qur’an, serta memperdalam nilai-nilai keagamaan. Melalui kegiatan ini, diharapkan tumbuh semangat untuk terus belajar, memperbaiki diri, dan menjadikan nilai-nilai Al-Qur’an sebagai bekal menjalani kehidupan yang lebih baik. Karena setiap orang berhak mendapatkan kesem','instagram/76e04b20-30ca-4563-b681-5aef689d0c6c.webp','2026-12-17',1,'published',1,35,'2026-12-17 02:57:05','2026-12-27 02:25:07'),(2,'https://www.instagram.com/p/DhAK-U0mPd1/?knvt=MzRlODBiNWFlZA==&avpt=MzRlODBiNWFlZA==','carousel','Melalui kegiatan ibadah gereja, warga binaan Lapas Perempuan Kelas IIA Semarang mendapatkan kesempatan untuk memperkuat iman, menenangkan hati, serta melakukan refleksi diri. Dengan penuh khidmat, kegiatan ini menjadi bagian dari pemenuhan hak beribadah sekaligus pembinaan kerohanian guna menumbuhkan harapan dan semangat untuk menjadi pribadi yang lebih baik. Lapas Perempuan Semarang terus berkomitmen menghadirkan pembinaan yang humanis dan berkelanjutan, sehingga setiap warga binaan memiliki bekal spiritual, moral, dan mental untuk kembali ke masyarakat. #pemasyarakatan #pembinaankerohanian #lppsemarang #ibadahgereja','instagram/9f61f1c0-3b98-4661-8ac5-340d434b8a9f.webp','2026-12-16',2,'published',1,51,'2026-12-17 02:57:05','2026-12-27 02:26:10'),(3,'https://www.instagram.com/p/Dg9gVIVmC6S/?fqnt=MzRlODBiNWFlZA==&avpt=MzRlODBiNWFlZA==','post','Menyambut Natal, warga binaan Lapas Perempuan Kelas IIA Semarang berkreasi melalui kegiatan pembinaan kemandirian bidang bakery. Beragam kue kering seperti nastar, kastengel, sagu keju, kue kacang, hingga cookies chocochip dibuat dengan penuh semangat dan ketelitian. Tak sekadar menghasilkan camilan lezat, kegiatan ini menjadi wadah untuk mengasah keterampilan, kreativitas, sekaligus menumbuhkan jiwa kewirausahaan warga binaan. Aneka kue kering hasil karya warga binaan ini juga terbuka untuk pemesanan masyarakat umum. Yuk, jadikan sebagai sajian atau bingkisan Natal untuk orang-orang tersayang sekaligus dukung karya dan proses pembinaan warga binaan. Yuk order di @sekarmaheswari_lppsemarang 🤩 @ditjenpas @kemenimipas #lppsemarang #ditjenpas #lapas #natal #kuekering','instagram/6ac5e6a5-dc88-4f03-a3e8-5a683611c41d.webp','2026-10-25',3,'published',1,29,'2026-12-17 02:57:06','2026-12-27 02:06:45'),(4,'https://www.instagram.com/p/Dg68o0iGBJf/?bqrl=MzRlODBiNWFlZA==&avpt=MzRlODBiNWFlZA==','carousel','Lukisan karya Wilaiwan Boonyiam, warga binaan asal Thailand di Lapas Perempuan Kelas IIA Semarang, ini merekam perjalanan batin serta tekad kuatnya untuk bangkit dari keterpurukan menuju lembaran hidup yang baru. Melalui visualisasi siluet perempuan yang memutuskan rantai di tengah gelap lalu melangkah menyusuri jalan setapak berbunga menuju rumah hangat di kejauhan, karya ini menggambarkan upaya melepaskan belenggu penyesalan masa lalu sekaligus doa mendalam untuk dapat kembali ke kampung halamannya di Thailand dan berkumpul bersama keluarga. Di balik dinginnya tembok lapas, Wilaiwan mengolah rasa pilu dan kerinduannya menjadi energi positif dengan tekun mengikuti berbagai pelatihan kemandirian mulai dari menjahit, membatik, salon, hingga bakery sebagai bekal nyata untuk kembali ke masyarakat, sembari membawa pesan menyentuh bahwa masa lalu bukanlah akhir dari segalanya, melainkan titik balik bagi setiap manusia untuk terus bertumbuh, berkarya, dan menata masa depan yang lebih berarti. #pemasyarakatan #lppsemarang #karyawargabinaan #lombamelukis','instagram/de8a66e2-1c2b-4cac-8f3f-561376370291.webp','2026-12-14',4,'published',1,18,'2026-12-17 02:57:06','2026-12-27 02:26:03'),(5,'https://www.instagram.com/p/Dg1mYcuGETj/?fqnt=MzRlODBiNWFlZA==&avpt=MzRlODBiNWFlZA==','carousel','Acara boleh formal, tapi suasana di balik layarnya tetap penuh canda dan tawa 👀 Inilah beberapa momen keluarga besar Lapas Perempuan Semarang di balik kegiatan Serah Terima Jabatan dan Pisah Sambut. Beda tugas, beda kesibukan, tapi tetap satu cerita: kebersamaan yang selalu punya tempat tersendiri. #lppsemarang #ditjenpas #pemasyarakatan #lapas','instagram/1c1b898a-0c25-49b2-ac4c-1e80b3dd034b.webp','2026-12-11',5,'published',1,42,'2026-12-17 02:57:06','2026-12-27 03:06:03'),(6,'https://www.instagram.com/p/DgzfIpKGDHZ/?knvt=MzRlODBiNWFlZA==&avpt=MzRlODBiNWFlZA==','carousel','SEMARANG – Lapas Perempuan Kelas IIA Semarang menggelar Serah Terima Jabatan dan Pisah Sambut Kepala Lapas dari Pelaksana Tugas (Plt.) Kalapas, Susilowati, kepada Kalapas yang baru, Dewi Andriani, Jumat (11/12). Kegiatan berlangsung khidmat dan dihadiri Kepala Kantor Wilayah Direktorat Jenderal Pemasyarakatan Jawa Tengah, Dodot Adikoeswanto, beserta jajaran dan tamu undangan. Dalam kesempatan tersebut, Susilowati menyampaikan terima kasih atas dukungan dan kebersamaan seluruh jajaran selama menjalankan amanah sebagai Plt. Kalapas. Sementara itu, Dewi Andriani menyatakan komitmennya untuk melanjutkan capaian positif serta memperkuat integritas, soliditas, dan kualitas pelayanan maupun pembinaan bagi warga binaan. Pergantian kepemimpinan ini menjadi momentum untuk memperkuat sinergi dan semangat baru seluruh jajaran dalam mewujudkan Lapas Perempuan Semarang yang semakin baik, profesional, dan berintegritas. @ditjenpas @kemenimipas #lppsemarang #ditjenpas #pemasyarakatan #lapas #kemenimipas','instagram/4e720500-9bd2-4be0-96c2-5908ac17d0d1.webp','2026-12-11',6,'published',1,63,'2026-12-17 02:57:06','2026-12-27 03:08:22'),(10,'https://www.instagram.com/p/DgzVpZyRGqg/','post','Ada pertemuan, ada kebersamaan, dan ada kenangan yang akan selalu menjadi bagian dari perjalanan kita.\r\n\r\nTerima kasih Ibu Susilowati atas dedikasi, pengabdian, dan kebersamaan yang telah diberikan untuk Lapas Perempuan Kelas IIA Semarang. Setiap kontribusi dan kebaikan yang ditorehkan akan selalu menjadi bagian dari cerita berharga keluarga besar kami.\r\n\r\nSelamat melanjutkan perjalanan pengabdian di satuan kerja asal, Ibu Susilowati. Semoga selalu diberikan kelancaran, semangat, dan kesuksesan dalam setiap amanah yang dijalankan. Sukses selalu Ibu 🫡\r\n\r\n#lppsemarang\r\n#ditjenpas\r\n#pemasyarakatan\r\n#lapas\r\n#kemenimipas','instagram/153a55f1-c534-4928-8225-545f8573396a.webp','2026-12-11',8,'published',1,24,'2026-12-19 05:15:51','2026-12-27 02:26:38'),(11,'https://www.instagram.com/p/Dgyaec8E7Tq/?img_index=1','carousel','Semarang, INFO_PAS – Lapas Perempuan Kelas IIA Semarang resmi memiliki pimpinan baru. Dewi Andriani dilantik sebagai Kepala Lapas Perempuan Kelas IIA Semarang oleh Kepala Kantor Wilayah Ditjenpas Jawa Tengah, Dodot Adikoeswanto, dalam pelantikan pejabat manajerial dan nonmanajerial di lingkungan Kanwil Ditjenpas Jawa Tengah, kemarin Kamis (10/12)\r\n\r\nDalam amanah barunya, ia menyatakan siap melanjutkan program-program positif, memperkuat sinergi, serta meningkatkan kualitas pelayanan dan pembinaan bagi warga binaan.\r\n\r\nDengan kepemimpinan baru, Lapas Perempuan Semarang diharapkan terus berkembang dan memberikan kontribusi positif bagi masyarakat.\r\n\r\n#lppsemarang #ditjenpas #pemasyarakatan #kemenimipas','instagram/2bd883a0-b35b-4927-8dbf-f0c2764a2cea.webp','2026-12-11',9,'published',1,27,'2026-12-19 05:15:51','2026-12-27 02:17:43'),(12,'https://www.instagram.com/p/DgwteRIx0_w/','post','From Kupang to Semarang 🔥\r\n\r\nKeluarga Besar Lapas Perempuan Semarang mengucapkan selamat kepada Ibu Dewi Andriani, S.H., M.H. atas pelantikannya sebagai Kepala Lapas Perempuan Kelas IIA Semarang.\r\n\r\nSetelah sebelumnya mengabdi di @lapas_perempuan_kupang , kini melanjutkan perjalanan baru di Lapas Perempuan Semarang.\r\n\r\nSelamat datang dan selamat bertugas, Ibu Dewi! Semoga amanah ini membawa semangat baru, langkah-langkah baik, dan semakin banyak prestasi untuk Lapas Perempuan Semarang\r\n\r\n#lppsemarang\r\n#ditjenpas\r\n#pemasyarakatan\r\n#semarang\r\n#lapas','instagram/e56142e2-8104-43d4-a8a0-4f714fa7c136.webp','2026-12-10',10,'published',1,30,'2026-12-19 05:15:51','2026-12-27 02:23:15'),(13,'https://www.instagram.com/p/DEMO_SIM_11/','post','Selamat dan Sukses! @ika.ayu30\r\n\r\nKeluarga Besar Lapas Perempuan Kelas IIA Semarang mengucapkan selamat kepada Ika Ayu Vitria, S.Tr.Pas, yang sebelumnya merupakan pegawai Lapas Perempuan Semarang dan kini telah berhasil menyelesaikan pendidikan Sarjana Terapan di Politeknik Imigrasi dan Pemasyarakatan Tahun 2026, Angkatan LVII.\r\n\r\nSebuah pencapaian yang membanggakan. Semoga ilmu yang diperoleh menjadi bekal untuk terus mengabdi dan memberikan kontribusi terbaik bagi bangsa dan negara.\r\n\r\n#lppsemarang\r\n#ditjenpas\r\n#pemasyarakatan\r\n#poltekimipas','instagram/437b2203-6454-48ff-9ed0-7685436e41d6.webp','2026-12-10',11,'published',1,33,'2026-12-19 05:15:51','2026-12-27 02:29:00'),(14,'https://www.instagram.com/p/DgtvkO6oBZY/?img_index=1','carousel','Memperkuat keamanan dan menjaga lingkungan lapas tetap kondusif!\r\n\r\nLapas Perempuan Semarang bersama Kanwil Ditjenpas Jawa Tengah, BNNP Jawa Tengah, Polsek Semarang Tengah, dan Koramil 02 Semarang Tengah menggelar penggeledahan kamar hunian serta tes urine bagi warga binaan.\r\n\r\nHasilnya, tidak ditemukan narkotika maupun barang terlarang, dan warga binaan yang mengikuti tes urine dinyatakan negatif narkoba. Kegiatan ini menjadi wujud sinergi dan komitmen bersama dalam mewujudkan lingkungan pemasyarakatan yang aman, tertib, dan zero halinar.\r\n\r\nBersama bersinergi, terus jaga keamanan dan ketertiban!\r\n\r\n#lppsemarang\r\n#ditjenpas\r\n#lapas\r\n#antinarkoba\r\n#lapas','instagram/427549e2-6934-4b49-81ad-ab5feec61a60.webp','2026-12-09',12,'published',1,36,'2026-12-19 05:15:51','2026-12-27 02:30:59'),(15,'https://www.instagram.com/p/DgrKcyGIJzt/?img_index=1','post','Menuju Puncak Kesuksesan 👋🏻\r\n\r\nSebanyak 10.629 formasi CPNS Kemenimipas 2026 telah dibuka untuk berbagai jenjang pendidikan, mulai dari SLTA/Sederajat, D-III, D-IV, S-1 hingga S-2.\r\n\r\n🗓️ Periode Pendaftaran:\r\n27 November – 21 Desember 2026\r\n\r\nJangan sampai kelewatan!\r\nberikut kanal resmi yang dapat diakses:\r\n\r\n1. Portal informasi dan pengumuman lengkap:\r\nseleksicasn.kemenimipas.go.id\r\n2. Email layanan informasi:\r\nseleksicasn@kemenimipas.go.id\r\n3. Media sosial resmi:\r\nInstagram @casn_kemenimipas\r\n4. Portal pendaftaran online:\r\nsscasn.bkn.go.id\r\n\r\nYuk, manfaatkan kesempatan ini dan jadilah bagian dari keluarga besar Kementerian Imigrasi dan Pemasyarakatan!\r\n\r\n@ditjenpas @kemenimipas @casn_kemenimipas\r\n\r\n#lppsemarang\r\n#ditjenpas\r\n#kemenimipas\r\n#cpns2026\r\n#cpns','instagram/4ce30282-bff6-4f1d-912f-097b352d70b8.webp','2026-12-08',13,'published',1,39,'2026-12-19 05:15:51','2026-12-27 02:33:09'),(16,'https://www.instagram.com/p/DghWVBBGDO7/?img_index=1','carousel','Enam mahasiswa Program Studi Pendidikan Profesi Dietisien Poltekkes Kemenkes Semarang hadir di Lapas Perempuan Kelas IIA Semarang untuk melaksanakan Praktik Kerja Profesi (PKP) pada 30 November–7 Desember 2026. Kegiatan ini menjadi kesempatan bagi mahasiswa untuk mengenal lebih dekat lingkungan pemasyarakatan, khususnya dalam hal pemenuhan kebutuhan gizi dan penyelenggaraan makanan bagi Warga Binaan Pemasyarakatan.\r\n\r\nMelalui kegiatan ini, LPP Semarang turut mendukung proses pembelajaran sekaligus membuka ruang kolaborasi dengan dunia pendidikan. Harapannya, pengalaman praktik ini dapat menambah wawasan mahasiswa sekaligus memperkuat perhatian terhadap pentingnya pemenuhan gizi sebagai bagian dari pelayanan dan pembinaan Warga Binaan. Karena pembinaan yang baik juga dimulai dari pemenuhan kebutuhan dasar yang berkualitas!\r\n\r\n#pemasyarakatan\r\n#lppsemarang\r\n#poltekkessemarang\r\n#praktikkerja','instagram/c5e765b7-ab20-4de2-849b-9f93c9fda840.webp','2026-12-04',14,'published',1,42,'2026-12-19 05:15:51','2026-12-27 02:35:24'),(17,'https://www.instagram.com/p/DgesVreS8sr/','post','Hasil Survei IPK IKM LPP Semarang Bulan November Sangat Baik\r\n\r\nHai Sobat Pemasyarakatan!\r\n\r\nIni lah Hasil Survei Persepsi Kualitas Pelayanan (SPKP)/Survei Kepuasan Masyarakat (SKM) dan Survei Presepsi Anti Korupsi (SPAK) Tahun 2026 periode bulan November Lapas Perempuan Semarang.\r\n\r\nKami berharap dapat terus meningkatkan pelayanan dan kinerja yang prima, sehingga tercipta optimalisasi dalam mempertahankan Wilayah Bebas dari Korupsi (WBK) dan Wilayah Birokrasi Bersih dan Melayani (WBBM)\r\n\r\n#Ippsemarang\r\n#ditjenpas\r\n#pemasyarakatan\r\n#setahunberdampak','instagram/c3a4386a-0454-4851-9e65-4926c24815e7.webp','2026-12-03',15,'published',1,45,'2026-12-19 05:15:51','2026-12-27 02:43:21'),(18,'https://www.instagram.com/p/DgZ6jhZIL06/?img_index=1','carousel','Lembaga Pemasyarakatan Perempuan Kelas IIA Semarang berkolaborasi dengan Balai Besar Pelatihan Vokasi dan Produktivitas (BBPVP) Semarang menyelenggarakan pelatihan pembuatan Espresso dan Latte Art bagi warga binaan selama lima hari. Dibuka langsung oleh Plt. Kepala Lapas Perempuan Kelas IIA Semarang, kegiatan ini menjadi ruang belajar praktis bagi warga binaan untuk mengasah keterampilan meracik beragam minuman kopi sekaligus melatih kreativitas dan ketelitian dalam menuangkan seni di atas cangkir.\r\n\r\nSinergi ini merupakan wujud nyata komitmen LPP Semarang dalam menghadirkan pembinaan kemandirian yang produktif dan berkelanjutan. Harapannya, bekal kompetensi barista ini mampu menumbuhkan rasa percaya diri serta membuka peluang usaha mandiri sebagai kesiapan finansial dan sosial saat warga binaan kembali ke tengah masyarakat.\r\n\r\n@ditjenpas @kemenimipas\r\n#pemasyarakatan\r\n#lppsemarang\r\n#pelatihanbarista\r\n#bbpvpsemarang','instagram/55b456c8-6b07-46b2-b703-f37e5adde459.webp','2026-12-01',16,'published',1,0,'2026-12-27 02:39:45','2026-12-27 02:42:44'),(19,'https://www.instagram.com/p/DhVGKXsGLEj/?img_index=1','carousel','Makna Christmas dari Lapas 🎄\r\n\r\nNatal bukan sekadar tentang perayaan, tetapi juga tentang kasih, harapan, dan kedamaian yang bisa dirasakan oleh siapa saja, termasuk warga binaan di Lapas Perempuan Semarang\r\n\r\n@ditjenpas @kemenimipas\r\n\r\n#lppsemarang\r\n#ditjenpas\r\n#kemenimipas\r\n#natal2026\r\n#marrychristmas','instagram/8ff5bf0b-be94-45cd-a3d7-8af9054ba120.webp','2026-12-25',1,'published',1,2,'2026-12-27 02:42:33','2026-12-27 02:42:33'),(20,'https://www.instagram.com/p/DhRrwM1mMOB/?img_index=1','carousel','Dalam rangka menyambut Hari Raya Natal, Lapas Perempuan Kelas IIA Semarang menyampaikan informasi jadwal serta persyaratan layanan kunjungan bagi keluarga warga binaan.\r\n\r\nKunjungan Natal dilaksanakan selama 2 hari, yaitu Jumat, 25 Desember dan Sabtu, 26 Desember 2026.\r\n\r\nYuk, perhatikan jadwal dan persyaratan kunjungan agar momen kebersamaan berjalan aman, tertib, dan lancar.\r\n\r\n#lppsemarang\r\n#ditjenpas\r\n#pemasyarakatan\r\n#natal','instagram/8d3438de-ea30-4fe8-8b6c-aa665bbbfd5d.webp','2026-12-24',17,'published',1,0,'2026-12-27 02:47:24','2026-12-27 02:47:36'),(21,'https://www.instagram.com/p/DhXMld9GLlc/?img_index=1','carousel','Dalam rangka menyambut Natal 2026 dan Tahun Baru 2027, Lapas Perempuan Kelas IIA Semarang melaksanakan Apel Kesiapan Natal dan Tahun Baru sebagai bentuk komitmen dalam menjaga keamanan dan ketertiban lingkungan lapas. Pada kesempatan yang sama, Lapas Perempuan Semarang juga melaksanakan penyerahan Remisi Khusus Natal 2026 kepada warga binaan beragama Nasrani yang telah memenuhi persyaratan. Kalapas Dewi Andriani menegaskan pentingnya kesiapsiagaan, integritas, dan tanggung jawab seluruh petugas, sekaligus berharap pemberian remisi dapat menjadi motivasi bagi warga binaan untuk terus memperbaiki diri dan menatap masa depan yang lebih baik. Melalui kedua kegiatan ini, Lapas Perempuan Semarang berkomitmen mewujudkan suasana Natal dan Tahun Baru yang aman, kondusif, serta penuh harapan.\r\n\r\n#pemasyarakatan\r\n#lppsemarang\r\n#apelnataltahunbaru','instagram/5a48af10-b6c6-4d30-9701-705f07a00232.webp','2026-12-25',18,'published',1,0,'2026-12-27 02:52:40','2026-12-27 02:52:40'),(22,'https://www.instagram.com/p/DhXMCqymNoG/?img_index=1','carousel','Lapas Perempuan Kelas IIA Semarang melaksanakan penyerahan Remisi Khusus Natal kepada warga binaan beragama Nasrani pada Jumat (25/12). Penyerahan remisi dipimpin langsung oleh Kalapas, Dewi Andriani, didampingi Kasi Binadik, Tetty Ernawati, sebagai bentuk pemenuhan hak bagi warga binaan yang telah memenuhi persyaratan. Mengusung tema “Terang Itu Bercahaya di Dalam Kegelapan”, momentum Natal ini diharapkan menjadi sumber harapan dan motivasi bagi warga binaan untuk terus memperbaiki diri, berperilaku baik, serta mengikuti program pembinaan dengan sungguh-sungguh demi menyongsong masa depan yang lebih baik.\r\n\r\n#pemasyarakatan\r\n#lppsemarang\r\n#remisiwargabinaan\r\n#natal2026','instagram/fccfa473-2069-4fba-a13c-34ed4c3f375e.webp','2026-12-25',19,'published',1,0,'2026-12-27 02:56:07','2026-12-27 02:56:07'),(23,'https://www.instagram.com/p/DhU4Es4GKZB/?img_index=1','carousel','Kepala Lapas Perempuan Semarang, Dewi Andriani, memberikan pengarahan terkait penguatan layanan kunjungan Hari Raya Natal yang akan dilaksanakan pada 25–26 Desember 2026. Dalam arahannya, Kalapas menekankan pentingnya kesiapan petugas, kedisiplinan, integritas, serta profesionalisme seluruh pegawai dalam memastikan pelayanan berjalan aman, tertib, dan lancar. Selain itu, peserta magang Kementerian Ketenagakerjaan (Kemnaker) juga diberikan arahan untuk turut bertugas pada tanggal tersebut guna membantu kelancaran layanan kunjungan. Melalui sinergi dan kerja sama seluruh jajaran, diharapkan pelayanan Natal di Lapas Perempuan Semarang dapat berlangsung dengan optimal, ramah, dan humanis.\r\n\r\n#pemasyarakatan\r\n#lppsemarang\r\n#layanannatal\r\n#lapas','instagram/7f941d3e-f099-44e0-a71d-8684c4c71cf2.webp','2026-12-24',20,'published',1,0,'2026-12-27 02:58:19','2026-12-27 02:58:19'),(24,'https://www.instagram.com/p/DhSaABBx094/','post','Dalam rangka Cuti Bersama, layanan kunjungan di Lapas Perempuan Kelas IIA Semarang diliburkan sementara pada Kamis, 24 Desember 2026.\r\n\r\nKami mengucapkan terima kasih atas perhatian dan pengertian seluruh keluarga warga binaan.\r\n\r\n#lppsemarang\r\n#ditjenpas\r\n#pemasyarakatan\r\n#lapas\r\n#cutibersama','instagram/fc557b77-d029-4721-b6dc-d2a4385c4147.webp','2026-12-23',21,'published',1,0,'2026-12-27 03:00:24','2026-12-27 03:00:24'),(25,'https://www.instagram.com/p/DhMhNVxmNsC/?img_index=1','carousel','Menumbuhkan semangat nasionalisme dan cinta tanah air, Lapas Perempuan Kelas IIA Semarang menggelar Upacara Peringatan Hari Bela Negara (HBN) ke-78 Tahun 2026 bertema “Bela Negara untuk Indonesia Kuat”, Senin (21/12). Dipimpin Ka KPLP Ratih Sulistyorini dan diikuti seluruh pegawai serta warga binaan, momentum ini meneguhkan komitmen untuk mewujudkan bela negara lewat disiplin, integritas, dan kontribusi nyata sesuai peran masing-masing.\r\n\r\n#pemasyarakatan\r\n#lppsemarang\r\n#belanegara\r\n#haribelanegara78','instagram/74b9fef6-639d-4955-a914-1acb18a9ee53.webp','2026-12-22',22,'published',1,0,'2026-12-27 03:02:32','2026-12-27 03:02:32');
/*!40000 ALTER TABLE `instagram_highlights` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_batches`
--

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_12_17_000001_create_categories_table',1),(5,'2026_12_17_000002_create_albums_table',1),(6,'2026_12_17_000003_create_photos_table',1),(7,'2026_12_17_000004_create_instagram_highlights_table',1),(8,'2026_12_17_000005_create_videos_table',1),(9,'2026_12_17_000006_create_site_settings_table',1),(10,'2026_12_19_000001_add_video_path_to_videos_table',2),(13,'2026_12_21_000002_add_public_performance_indexes',3),(14,'2026_12_21_000001_add_admin_performance_indexes',4),(15,'2026_12_24_000001_add_composite_query_performance_indexes',5),(16,'2026_12_27_000001_revise_videos_table_and_sync_categories',6);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `photos`
--

DROP TABLE IF EXISTS `photos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `photos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `album_id` bigint(20) unsigned NOT NULL,
  `thumb_path` varchar(255) NOT NULL,
  `large_path` varchar(255) NOT NULL,
  `caption` varchar(255) DEFAULT NULL,
  `alt_text` varchar(255) DEFAULT NULL,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `photos_album_id_sort_order_index` (`album_id`,`sort_order`),
  CONSTRAINT `photos_album_id_foreign` FOREIGN KEY (`album_id`) REFERENCES `albums` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=272 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `photos`
--

LOCK TABLES `photos` WRITE;
/*!40000 ALTER TABLE `photos` DISABLE KEYS */;
INSERT INTO `photos` VALUES (72,16,'albums/16/thumb/4d58f8a4-98d5-4253-b199-8b42bf483974.webp','albums/16/large/4d58f8a4-98d5-4253-b199-8b42bf483974.webp',NULL,NULL,1,'2026-12-27 06:00:21','2026-12-27 06:00:21'),(73,16,'albums/16/thumb/77bc46c0-7cc6-4988-8ed6-68887b2df831.webp','albums/16/large/77bc46c0-7cc6-4988-8ed6-68887b2df831.webp',NULL,NULL,2,'2026-12-27 06:03:04','2026-12-27 06:03:04'),(74,16,'albums/16/thumb/0166dc68-283c-4adc-8db2-82dac2000c7f.webp','albums/16/large/0166dc68-283c-4adc-8db2-82dac2000c7f.webp',NULL,NULL,3,'2026-12-27 06:03:14','2026-12-27 06:03:14'),(75,16,'albums/16/thumb/b55b2a1d-c90e-4c3d-a42a-9aae1bc5a6a9.webp','albums/16/large/b55b2a1d-c90e-4c3d-a42a-9aae1bc5a6a9.webp',NULL,NULL,4,'2026-12-27 06:03:21','2026-12-27 06:03:21'),(76,16,'albums/16/thumb/6f14ceea-f91b-426a-a125-3450f2b8908d.webp','albums/16/large/6f14ceea-f91b-426a-a125-3450f2b8908d.webp',NULL,NULL,5,'2026-12-27 06:03:28','2026-12-27 06:03:28'),(77,16,'albums/16/thumb/1062613b-6e94-4064-8bd5-a763eb75217f.webp','albums/16/large/1062613b-6e94-4064-8bd5-a763eb75217f.webp',NULL,NULL,6,'2026-12-27 06:03:34','2026-12-27 06:03:34'),(78,16,'albums/16/thumb/4208e317-219c-4fb5-9f68-61a270ce531b.webp','albums/16/large/4208e317-219c-4fb5-9f68-61a270ce531b.webp',NULL,NULL,7,'2026-12-27 06:03:42','2026-12-27 06:03:42'),(79,16,'albums/16/thumb/07b1bf16-650e-451b-83b7-1c7b8e0502ba.webp','albums/16/large/07b1bf16-650e-451b-83b7-1c7b8e0502ba.webp',NULL,NULL,8,'2026-12-27 06:03:49','2026-12-27 06:03:49'),(80,16,'albums/16/thumb/bd4e9e82-43f9-4e36-952f-76e1fc680c68.webp','albums/16/large/bd4e9e82-43f9-4e36-952f-76e1fc680c68.webp',NULL,NULL,9,'2026-12-27 06:03:54','2026-12-27 06:03:54'),(81,16,'albums/16/thumb/75750265-9f67-4950-8b65-fdda884c6096.webp','albums/16/large/75750265-9f67-4950-8b65-fdda884c6096.webp',NULL,NULL,10,'2026-12-27 06:03:59','2026-12-27 06:03:59'),(82,16,'albums/16/thumb/b8f04149-b9a6-4d2d-8124-9438addca501.webp','albums/16/large/b8f04149-b9a6-4d2d-8124-9438addca501.webp',NULL,NULL,11,'2026-12-27 06:04:04','2026-12-27 06:04:04'),(83,16,'albums/16/thumb/2753e193-3d18-4695-9038-8b8f7193ac0a.webp','albums/16/large/2753e193-3d18-4695-9038-8b8f7193ac0a.webp',NULL,NULL,12,'2026-12-27 06:04:10','2026-12-27 06:04:10'),(84,16,'albums/16/thumb/c1af608f-b08e-47d8-99ba-3cfa6283d2e2.webp','albums/16/large/c1af608f-b08e-47d8-99ba-3cfa6283d2e2.webp',NULL,NULL,13,'2026-12-27 06:04:17','2026-12-27 06:04:17'),(85,16,'albums/16/thumb/0e336cc9-ac56-409f-af10-0f248d212efa.webp','albums/16/large/0e336cc9-ac56-409f-af10-0f248d212efa.webp',NULL,NULL,14,'2026-12-27 06:04:27','2026-12-27 06:04:27'),(86,16,'albums/16/thumb/ba966649-ed41-467a-8d29-3347c020abfa.webp','albums/16/large/ba966649-ed41-467a-8d29-3347c020abfa.webp',NULL,NULL,15,'2026-12-27 06:04:34','2026-12-27 06:04:34'),(87,16,'albums/16/thumb/4f4dac08-23f9-40c6-8971-c5789fe9b815.webp','albums/16/large/4f4dac08-23f9-40c6-8971-c5789fe9b815.webp',NULL,NULL,16,'2026-12-27 06:04:39','2026-12-27 06:04:39'),(88,16,'albums/16/thumb/374cd321-5e7b-4cb4-b845-98ebef0f3773.webp','albums/16/large/374cd321-5e7b-4cb4-b845-98ebef0f3773.webp',NULL,NULL,17,'2026-12-27 06:04:53','2026-12-27 06:04:53'),(89,16,'albums/16/thumb/7b5701bb-427c-40f8-b3d6-ef5754a95fb7.webp','albums/16/large/7b5701bb-427c-40f8-b3d6-ef5754a95fb7.webp',NULL,NULL,18,'2026-12-27 06:05:01','2026-12-27 06:05:01'),(90,16,'albums/16/thumb/37a29a57-8ef9-491d-bf1b-4f4a9739f001.webp','albums/16/large/37a29a57-8ef9-491d-bf1b-4f4a9739f001.webp',NULL,NULL,19,'2026-12-27 06:05:13','2026-12-27 06:05:13'),(91,16,'albums/16/thumb/6dca49e1-063a-40b3-a9e0-9409d800c708.webp','albums/16/large/6dca49e1-063a-40b3-a9e0-9409d800c708.webp',NULL,NULL,20,'2026-12-27 06:05:18','2026-12-27 06:05:18'),(92,16,'albums/16/thumb/08232f39-498d-4dfb-bc17-d83ed3d21a34.webp','albums/16/large/08232f39-498d-4dfb-bc17-d83ed3d21a34.webp',NULL,NULL,21,'2026-12-27 06:05:25','2026-12-27 06:05:25'),(93,16,'albums/16/thumb/f18c9e51-1294-4356-8788-aecfe3f19f3b.webp','albums/16/large/f18c9e51-1294-4356-8788-aecfe3f19f3b.webp',NULL,NULL,22,'2026-12-27 06:05:32','2026-12-27 06:05:32'),(94,16,'albums/16/thumb/5c8d7c3e-8414-421b-b0fd-8fcb44aeb8fd.webp','albums/16/large/5c8d7c3e-8414-421b-b0fd-8fcb44aeb8fd.webp',NULL,NULL,23,'2026-12-27 06:05:39','2026-12-27 06:05:39'),(95,16,'albums/16/thumb/78850ab7-d8e2-4bb9-8f99-c016a905cb2e.webp','albums/16/large/78850ab7-d8e2-4bb9-8f99-c016a905cb2e.webp',NULL,NULL,24,'2026-12-27 06:05:46','2026-12-27 06:05:46'),(96,16,'albums/16/thumb/e96ba38b-faf3-496d-85c5-32790cfb895c.webp','albums/16/large/e96ba38b-faf3-496d-85c5-32790cfb895c.webp',NULL,NULL,25,'2026-12-27 06:05:55','2026-12-27 06:05:55'),(97,16,'albums/16/thumb/c948ad70-44fa-4bae-97ae-7a7a18952644.webp','albums/16/large/c948ad70-44fa-4bae-97ae-7a7a18952644.webp',NULL,NULL,26,'2026-12-27 06:06:02','2026-12-27 06:06:02'),(98,16,'albums/16/thumb/10ae8df8-960a-4568-9b76-e7aeaacd8843.webp','albums/16/large/10ae8df8-960a-4568-9b76-e7aeaacd8843.webp',NULL,NULL,27,'2026-12-27 06:06:12','2026-12-27 06:06:12'),(99,16,'albums/16/thumb/797d6205-0f6f-4c15-99d0-7f1af6bc68f5.webp','albums/16/large/797d6205-0f6f-4c15-99d0-7f1af6bc68f5.webp',NULL,NULL,28,'2026-12-27 06:06:18','2026-12-27 06:06:18'),(100,16,'albums/16/thumb/54791128-7184-47fa-af67-7987fe11d2b0.webp','albums/16/large/54791128-7184-47fa-af67-7987fe11d2b0.webp',NULL,NULL,29,'2026-12-27 06:06:24','2026-12-27 06:06:24'),(101,16,'albums/16/thumb/5b97dac9-2323-4e93-be84-77353b6651b0.webp','albums/16/large/5b97dac9-2323-4e93-be84-77353b6651b0.webp',NULL,NULL,30,'2026-12-27 06:06:29','2026-12-27 06:06:29'),(102,16,'albums/16/thumb/06ac4235-c28c-4683-8cc5-a11133da1ca3.webp','albums/16/large/06ac4235-c28c-4683-8cc5-a11133da1ca3.webp',NULL,NULL,31,'2026-12-27 06:06:38','2026-12-27 06:06:38'),(103,16,'albums/16/thumb/870730b9-dd4f-45bd-96fc-00b9a3603a2d.webp','albums/16/large/870730b9-dd4f-45bd-96fc-00b9a3603a2d.webp',NULL,NULL,32,'2026-12-27 06:06:47','2026-12-27 06:06:47'),(104,16,'albums/16/thumb/762b5060-5b3c-447a-960d-b9c228b956a2.webp','albums/16/large/762b5060-5b3c-447a-960d-b9c228b956a2.webp',NULL,NULL,33,'2026-12-27 06:06:56','2026-12-27 06:06:56'),(105,16,'albums/16/thumb/15a1b9ca-9851-4063-b473-58f75e697f35.webp','albums/16/large/15a1b9ca-9851-4063-b473-58f75e697f35.webp',NULL,NULL,34,'2026-12-27 06:07:03','2026-12-27 06:07:03'),(106,16,'albums/16/thumb/b1492b36-28a0-48c4-bb4e-8cf2d98a1ed3.webp','albums/16/large/b1492b36-28a0-48c4-bb4e-8cf2d98a1ed3.webp',NULL,NULL,35,'2026-12-27 06:07:12','2026-12-27 06:07:12'),(107,16,'albums/16/thumb/46f67e42-1828-49f1-9088-39e20b916f66.webp','albums/16/large/46f67e42-1828-49f1-9088-39e20b916f66.webp',NULL,NULL,36,'2026-12-27 06:07:19','2026-12-27 06:07:19'),(108,16,'albums/16/thumb/beb333a6-eeb2-4386-909c-ffd1c9319d75.webp','albums/16/large/beb333a6-eeb2-4386-909c-ffd1c9319d75.webp',NULL,NULL,37,'2026-12-27 06:07:25','2026-12-27 06:07:25'),(109,16,'albums/16/thumb/d170c539-e0ba-4d43-bf8d-9a6d183370f2.webp','albums/16/large/d170c539-e0ba-4d43-bf8d-9a6d183370f2.webp',NULL,NULL,38,'2026-12-27 06:07:30','2026-12-27 06:07:30'),(110,16,'albums/16/thumb/cffa6ce6-1e76-411f-83db-56973c530c22.webp','albums/16/large/cffa6ce6-1e76-411f-83db-56973c530c22.webp',NULL,NULL,39,'2026-12-27 06:07:36','2026-12-27 06:07:36'),(111,16,'albums/16/thumb/a13851b6-f6f8-4579-b9ea-a73bf6ce7a6e.webp','albums/16/large/a13851b6-f6f8-4579-b9ea-a73bf6ce7a6e.webp',NULL,NULL,40,'2026-12-27 06:07:41','2026-12-27 06:07:41'),(112,16,'albums/16/thumb/3952b4d5-bf37-44bf-9803-c7120a9cbd2e.webp','albums/16/large/3952b4d5-bf37-44bf-9803-c7120a9cbd2e.webp',NULL,NULL,41,'2026-12-27 06:07:50','2026-12-27 06:07:50'),(113,16,'albums/16/thumb/bd04d31e-bd18-46bf-b4c1-38acdf180d94.webp','albums/16/large/bd04d31e-bd18-46bf-b4c1-38acdf180d94.webp',NULL,NULL,42,'2026-12-27 06:07:59','2026-12-27 06:07:59'),(114,16,'albums/16/thumb/5c3fd390-b293-449d-a758-8c8d17500768.webp','albums/16/large/5c3fd390-b293-449d-a758-8c8d17500768.webp',NULL,NULL,43,'2026-12-27 06:08:05','2026-12-27 06:08:05'),(115,16,'albums/16/thumb/1eb8d7ad-bf2f-48b0-ac06-5b620dd29ab1.webp','albums/16/large/1eb8d7ad-bf2f-48b0-ac06-5b620dd29ab1.webp',NULL,NULL,44,'2026-12-27 06:08:15','2026-12-27 06:08:15'),(116,16,'albums/16/thumb/2b25dc55-9da3-41f8-b874-cea28316ca6f.webp','albums/16/large/2b25dc55-9da3-41f8-b874-cea28316ca6f.webp',NULL,NULL,45,'2026-12-27 06:08:20','2026-12-27 06:08:20'),(117,16,'albums/16/thumb/bd7033a2-30f2-43fa-a36e-08eb4f2a7899.webp','albums/16/large/bd7033a2-30f2-43fa-a36e-08eb4f2a7899.webp',NULL,NULL,46,'2026-12-27 06:08:25','2026-12-27 06:08:25'),(118,16,'albums/16/thumb/bdea05a5-c364-40d3-b174-a7d7e71d88b3.webp','albums/16/large/bdea05a5-c364-40d3-b174-a7d7e71d88b3.webp',NULL,NULL,47,'2026-12-27 06:08:31','2026-12-27 06:08:31'),(119,16,'albums/16/thumb/aeaa7479-b875-45cb-aabe-32cd418ed0f7.webp','albums/16/large/aeaa7479-b875-45cb-aabe-32cd418ed0f7.webp',NULL,NULL,48,'2026-12-27 06:08:37','2026-12-27 06:08:37'),(120,16,'albums/16/thumb/3645de9e-8ea5-4678-8c5b-7ebdf9491cf2.webp','albums/16/large/3645de9e-8ea5-4678-8c5b-7ebdf9491cf2.webp',NULL,NULL,49,'2026-12-27 06:08:43','2026-12-27 06:08:43'),(121,16,'albums/16/thumb/d19045af-8892-438e-8e49-19ff98d00a82.webp','albums/16/large/d19045af-8892-438e-8e49-19ff98d00a82.webp',NULL,NULL,50,'2026-12-27 06:08:48','2026-12-27 06:08:48'),(122,16,'albums/16/thumb/317d8a90-4594-43ca-bffd-2e45ae61fd7a.webp','albums/16/large/317d8a90-4594-43ca-bffd-2e45ae61fd7a.webp',NULL,NULL,51,'2026-12-27 06:08:54','2026-12-27 06:08:54'),(123,16,'albums/16/thumb/c6564fbf-b97a-4ff1-8b1b-17a29fd51b58.webp','albums/16/large/c6564fbf-b97a-4ff1-8b1b-17a29fd51b58.webp',NULL,NULL,52,'2026-12-27 06:09:01','2026-12-27 06:09:01'),(124,16,'albums/16/thumb/5bdca055-a31d-41bd-b28a-fbfcec720ce7.webp','albums/16/large/5bdca055-a31d-41bd-b28a-fbfcec720ce7.webp',NULL,NULL,53,'2026-12-27 06:09:07','2026-12-27 06:09:07'),(125,16,'albums/16/thumb/ef6c07bf-61ea-4591-b48a-83c8c2b3a093.webp','albums/16/large/ef6c07bf-61ea-4591-b48a-83c8c2b3a093.webp',NULL,NULL,54,'2026-12-27 06:09:13','2026-12-27 06:09:13'),(126,16,'albums/16/thumb/bbaec26e-ab92-4055-981d-cea31adfcf9d.webp','albums/16/large/bbaec26e-ab92-4055-981d-cea31adfcf9d.webp',NULL,NULL,55,'2026-12-27 06:09:19','2026-12-27 06:09:19'),(127,16,'albums/16/thumb/475ca214-a687-4aea-9de0-607c6dcee828.webp','albums/16/large/475ca214-a687-4aea-9de0-607c6dcee828.webp',NULL,NULL,56,'2026-12-27 06:09:26','2026-12-27 06:09:26'),(128,16,'albums/16/thumb/e52597ab-b6c5-401d-ba48-eca8dccd1681.webp','albums/16/large/e52597ab-b6c5-401d-ba48-eca8dccd1681.webp',NULL,NULL,57,'2026-12-27 06:09:30','2026-12-27 06:09:30'),(129,16,'albums/16/thumb/546783ce-7e8a-4cf5-9931-09b6b62ce7f3.webp','albums/16/large/546783ce-7e8a-4cf5-9931-09b6b62ce7f3.webp',NULL,NULL,58,'2026-12-27 06:09:36','2026-12-27 06:09:36'),(130,16,'albums/16/thumb/6f448993-53db-4922-a77f-b27bf5343915.webp','albums/16/large/6f448993-53db-4922-a77f-b27bf5343915.webp',NULL,NULL,59,'2026-12-27 06:09:42','2026-12-27 06:09:42'),(131,16,'albums/16/thumb/8c6252cc-d769-48b9-80b8-a4a6577eeeab.webp','albums/16/large/8c6252cc-d769-48b9-80b8-a4a6577eeeab.webp',NULL,NULL,60,'2026-12-27 06:09:47','2026-12-27 06:09:47'),(132,16,'albums/16/thumb/64b19e24-11e0-4241-8da1-15884bb44e5b.webp','albums/16/large/64b19e24-11e0-4241-8da1-15884bb44e5b.webp',NULL,NULL,61,'2026-12-27 06:09:52','2026-12-27 06:09:52'),(133,16,'albums/16/thumb/8859bc70-cfbc-4aa9-bcd1-8dd332424b64.webp','albums/16/large/8859bc70-cfbc-4aa9-bcd1-8dd332424b64.webp',NULL,NULL,62,'2026-12-27 06:09:59','2026-12-27 06:09:59'),(134,16,'albums/16/thumb/1fd52ac4-729a-4031-ab2c-e1dfc4234476.webp','albums/16/large/1fd52ac4-729a-4031-ab2c-e1dfc4234476.webp',NULL,NULL,63,'2026-12-27 06:10:05','2026-12-27 06:10:05'),(135,16,'albums/16/thumb/ee600739-61a3-48cc-af6c-932ddc5d7260.webp','albums/16/large/ee600739-61a3-48cc-af6c-932ddc5d7260.webp',NULL,NULL,64,'2026-12-27 06:10:10','2026-12-27 06:10:10'),(136,16,'albums/16/thumb/69730217-abc2-438e-8af3-cb86b1e7a4ed.webp','albums/16/large/69730217-abc2-438e-8af3-cb86b1e7a4ed.webp',NULL,NULL,65,'2026-12-27 06:10:16','2026-12-27 06:10:16'),(137,16,'albums/16/thumb/c143e5d6-ada6-4465-829b-8a00eef7e30e.webp','albums/16/large/c143e5d6-ada6-4465-829b-8a00eef7e30e.webp',NULL,NULL,66,'2026-12-27 06:10:24','2026-12-27 06:10:24'),(138,16,'albums/16/thumb/9f9c3162-1262-487f-86d0-44495dfc2081.webp','albums/16/large/9f9c3162-1262-487f-86d0-44495dfc2081.webp',NULL,NULL,67,'2026-12-27 06:10:33','2026-12-27 06:10:33'),(139,16,'albums/16/thumb/1d4ef318-072a-4c62-8e44-3c8a734493c0.webp','albums/16/large/1d4ef318-072a-4c62-8e44-3c8a734493c0.webp',NULL,NULL,68,'2026-12-27 06:10:40','2026-12-27 06:10:40'),(140,16,'albums/16/thumb/b21e14e1-c4da-4607-9001-a6ca750d30ef.webp','albums/16/large/b21e14e1-c4da-4607-9001-a6ca750d30ef.webp',NULL,NULL,69,'2026-12-27 06:10:45','2026-12-27 06:10:45'),(141,16,'albums/16/thumb/e0541ebf-5b9e-4600-81cd-08d15346102a.webp','albums/16/large/e0541ebf-5b9e-4600-81cd-08d15346102a.webp',NULL,NULL,70,'2026-12-27 06:10:49','2026-12-27 06:10:49'),(142,16,'albums/16/thumb/b1a58097-353f-46d7-8555-c953fd1d2955.webp','albums/16/large/b1a58097-353f-46d7-8555-c953fd1d2955.webp',NULL,NULL,71,'2026-12-27 06:10:55','2026-12-27 06:10:55'),(143,16,'albums/16/thumb/8fa5d040-923d-465f-8553-2c6e5a8cbfaf.webp','albums/16/large/8fa5d040-923d-465f-8553-2c6e5a8cbfaf.webp',NULL,NULL,72,'2026-12-27 06:11:03','2026-12-27 06:11:03'),(144,16,'albums/16/thumb/04a7d76a-d0cc-4d31-8dc4-f87e02575f59.webp','albums/16/large/04a7d76a-d0cc-4d31-8dc4-f87e02575f59.webp',NULL,NULL,73,'2026-12-27 06:11:08','2026-12-27 06:11:08'),(145,16,'albums/16/thumb/4863f7f8-265e-425d-b0f1-f675bb28986b.webp','albums/16/large/4863f7f8-265e-425d-b0f1-f675bb28986b.webp',NULL,NULL,74,'2026-12-27 06:11:17','2026-12-27 06:11:17'),(146,16,'albums/16/thumb/cc7d561d-91a7-4fc6-8113-47af723d4da2.webp','albums/16/large/cc7d561d-91a7-4fc6-8113-47af723d4da2.webp',NULL,NULL,75,'2026-12-27 06:11:23','2026-12-27 06:11:23'),(147,16,'albums/16/thumb/9f8a979a-219f-4402-9037-76b6fe22adc5.webp','albums/16/large/9f8a979a-219f-4402-9037-76b6fe22adc5.webp',NULL,NULL,76,'2026-12-27 06:11:27','2026-12-27 06:11:27'),(148,16,'albums/16/thumb/82177c10-df76-46a8-97ad-e94bdd225b71.webp','albums/16/large/82177c10-df76-46a8-97ad-e94bdd225b71.webp',NULL,NULL,77,'2026-12-27 06:11:33','2026-12-27 06:11:33'),(149,16,'albums/16/thumb/defd2005-ba63-46aa-b7fe-22f7efee41d4.webp','albums/16/large/defd2005-ba63-46aa-b7fe-22f7efee41d4.webp',NULL,NULL,78,'2026-12-27 06:11:39','2026-12-27 06:11:39'),(150,16,'albums/16/thumb/f237d862-7d72-4c58-b1bb-217b6977254d.webp','albums/16/large/f237d862-7d72-4c58-b1bb-217b6977254d.webp',NULL,NULL,79,'2026-12-27 06:11:45','2026-12-27 06:11:45'),(151,16,'albums/16/thumb/190f258d-c350-42f8-bb4d-b3018b103e14.webp','albums/16/large/190f258d-c350-42f8-bb4d-b3018b103e14.webp',NULL,NULL,80,'2026-12-27 06:11:50','2026-12-27 06:11:50'),(152,16,'albums/16/thumb/20c2ebe9-9140-4083-a508-898fd8cdbaf7.webp','albums/16/large/20c2ebe9-9140-4083-a508-898fd8cdbaf7.webp',NULL,NULL,81,'2026-12-27 06:11:56','2026-12-27 06:11:56'),(153,16,'albums/16/thumb/46209dfd-b666-4e43-bde4-97bbc05f6cb9.webp','albums/16/large/46209dfd-b666-4e43-bde4-97bbc05f6cb9.webp',NULL,NULL,82,'2026-12-27 06:12:05','2026-12-27 06:12:05'),(154,16,'albums/16/thumb/14abc24e-12cb-4cb5-8148-7ed5cd80e223.webp','albums/16/large/14abc24e-12cb-4cb5-8148-7ed5cd80e223.webp',NULL,NULL,83,'2026-12-27 06:12:11','2026-12-27 06:12:11'),(155,16,'albums/16/thumb/8decb2ed-80c2-46e4-b322-a256b1253918.webp','albums/16/large/8decb2ed-80c2-46e4-b322-a256b1253918.webp',NULL,NULL,84,'2026-12-27 06:12:20','2026-12-27 06:12:20'),(156,16,'albums/16/thumb/0ddc109b-3870-441f-855a-b14e29f7523a.webp','albums/16/large/0ddc109b-3870-441f-855a-b14e29f7523a.webp',NULL,NULL,85,'2026-12-27 06:12:25','2026-12-27 06:12:25'),(157,16,'albums/16/thumb/12fd0c07-da62-41f7-b6a7-e811832d9d1c.webp','albums/16/large/12fd0c07-da62-41f7-b6a7-e811832d9d1c.webp',NULL,NULL,86,'2026-12-27 06:12:29','2026-12-27 06:12:29'),(158,16,'albums/16/thumb/2268d76f-ed98-4baf-b367-56c477ab9061.webp','albums/16/large/2268d76f-ed98-4baf-b367-56c477ab9061.webp',NULL,NULL,87,'2026-12-27 06:12:38','2026-12-27 06:12:38'),(159,16,'albums/16/thumb/7f9105d3-7e35-4adc-8f91-3b38acd15416.webp','albums/16/large/7f9105d3-7e35-4adc-8f91-3b38acd15416.webp',NULL,NULL,88,'2026-12-27 06:12:44','2026-12-27 06:12:44'),(160,16,'albums/16/thumb/8157a6cb-6daa-4a64-89de-4ddce11a2e90.webp','albums/16/large/8157a6cb-6daa-4a64-89de-4ddce11a2e90.webp',NULL,NULL,89,'2026-12-27 06:12:49','2026-12-27 06:12:49'),(161,16,'albums/16/thumb/b8882d43-25ed-4a2a-9748-c318db31a1a1.webp','albums/16/large/b8882d43-25ed-4a2a-9748-c318db31a1a1.webp',NULL,NULL,90,'2026-12-27 06:12:58','2026-12-27 06:12:58'),(162,16,'albums/16/thumb/6bded21d-2e46-4518-a7c1-5ffbcba96338.webp','albums/16/large/6bded21d-2e46-4518-a7c1-5ffbcba96338.webp',NULL,NULL,91,'2026-12-27 06:13:07','2026-12-27 06:13:07'),(163,16,'albums/16/thumb/931fc04d-69c0-4617-9d3d-094fdc3df6f6.webp','albums/16/large/931fc04d-69c0-4617-9d3d-094fdc3df6f6.webp',NULL,NULL,92,'2026-12-27 06:13:12','2026-12-27 06:13:12'),(164,16,'albums/16/thumb/7f44aa0c-3e45-43aa-a6a4-08568ecf78f7.webp','albums/16/large/7f44aa0c-3e45-43aa-a6a4-08568ecf78f7.webp',NULL,NULL,93,'2026-12-27 06:13:16','2026-12-27 06:13:16'),(165,16,'albums/16/thumb/ad3dac11-8b22-495d-8d6d-a660056c67d2.webp','albums/16/large/ad3dac11-8b22-495d-8d6d-a660056c67d2.webp',NULL,NULL,94,'2026-12-27 06:13:21','2026-12-27 06:13:21'),(166,16,'albums/16/thumb/c1699246-5d26-41da-808a-f37bfcc53d37.webp','albums/16/large/c1699246-5d26-41da-808a-f37bfcc53d37.webp',NULL,NULL,95,'2026-12-27 06:13:31','2026-12-27 06:13:31'),(167,16,'albums/16/thumb/de0e7734-7e08-42a5-b77a-1fdf3d11289d.webp','albums/16/large/de0e7734-7e08-42a5-b77a-1fdf3d11289d.webp',NULL,NULL,96,'2026-12-27 06:13:41','2026-12-27 06:13:41'),(168,16,'albums/16/thumb/5005b31c-b971-4e1b-b965-8c44aae6727c.webp','albums/16/large/5005b31c-b971-4e1b-b965-8c44aae6727c.webp',NULL,NULL,97,'2026-12-27 06:13:45','2026-12-27 06:13:45'),(169,16,'albums/16/thumb/d8fb4cf0-a702-4ef6-a7bf-e7ffed2f9b49.webp','albums/16/large/d8fb4cf0-a702-4ef6-a7bf-e7ffed2f9b49.webp',NULL,NULL,98,'2026-12-27 06:13:56','2026-12-27 06:13:56'),(170,16,'albums/16/thumb/a7d2c7a4-8947-473b-a6e4-ae9cb6af6915.webp','albums/16/large/a7d2c7a4-8947-473b-a6e4-ae9cb6af6915.webp',NULL,NULL,99,'2026-12-27 06:14:03','2026-12-27 06:14:03'),(171,16,'albums/16/thumb/9b5f3b72-9096-4389-bb30-f9426cc7b755.webp','albums/16/large/9b5f3b72-9096-4389-bb30-f9426cc7b755.webp',NULL,NULL,100,'2026-12-27 06:14:09','2026-12-27 06:14:09'),(172,16,'albums/16/thumb/48439cab-6804-429b-88d1-f21c094c0734.webp','albums/16/large/48439cab-6804-429b-88d1-f21c094c0734.webp',NULL,NULL,101,'2026-12-27 06:14:20','2026-12-27 06:14:20'),(173,16,'albums/16/thumb/fb8be7b6-0abc-4cad-80cb-ef3ebade945b.webp','albums/16/large/fb8be7b6-0abc-4cad-80cb-ef3ebade945b.webp',NULL,NULL,102,'2026-12-27 06:14:26','2026-12-27 06:14:26'),(174,16,'albums/16/thumb/2939f796-00b4-4372-829a-5bd51233cf03.webp','albums/16/large/2939f796-00b4-4372-829a-5bd51233cf03.webp',NULL,NULL,103,'2026-12-27 06:14:37','2026-12-27 06:14:37'),(175,17,'albums/17/thumb/1fca0cce-6398-4152-b603-2dde957b049f.webp','albums/17/large/1fca0cce-6398-4152-b603-2dde957b049f.webp',NULL,NULL,2,'2026-12-27 06:28:05','2026-12-27 06:28:05'),(176,17,'albums/17/thumb/0573b6b7-ef90-43cb-a4ac-2d9ef18e11f2.webp','albums/17/large/0573b6b7-ef90-43cb-a4ac-2d9ef18e11f2.webp',NULL,NULL,3,'2026-12-27 06:28:11','2026-12-27 06:28:11'),(177,17,'albums/17/thumb/56a71220-7ca7-4537-b664-3c11e736ad5b.webp','albums/17/large/56a71220-7ca7-4537-b664-3c11e736ad5b.webp',NULL,NULL,4,'2026-12-27 06:28:14','2026-12-27 06:28:14'),(178,17,'albums/17/thumb/2c9d5c37-f020-4bff-91bc-8d30d8941df2.webp','albums/17/large/2c9d5c37-f020-4bff-91bc-8d30d8941df2.webp',NULL,NULL,5,'2026-12-27 06:28:18','2026-12-27 06:28:18'),(179,17,'albums/17/thumb/533bc32d-64e4-42ae-856a-bc655938fe5c.webp','albums/17/large/533bc32d-64e4-42ae-856a-bc655938fe5c.webp',NULL,NULL,6,'2026-12-27 06:28:22','2026-12-27 06:28:22'),(180,17,'albums/17/thumb/6d2e828f-50dd-4c42-986a-d6c74c177934.webp','albums/17/large/6d2e828f-50dd-4c42-986a-d6c74c177934.webp',NULL,NULL,7,'2026-12-27 06:28:26','2026-12-27 06:28:26'),(181,17,'albums/17/thumb/f25fffe2-d505-41e6-8047-c20281c8deaf.webp','albums/17/large/f25fffe2-d505-41e6-8047-c20281c8deaf.webp',NULL,NULL,8,'2026-12-27 06:28:30','2026-12-27 06:28:30'),(182,17,'albums/17/thumb/40853612-20f0-4669-9bdf-158984707b99.webp','albums/17/large/40853612-20f0-4669-9bdf-158984707b99.webp',NULL,NULL,9,'2026-12-27 06:28:40','2026-12-27 06:28:40'),(183,17,'albums/17/thumb/f6ded800-1e81-46b5-9f65-187ef3a6a4d4.webp','albums/17/large/f6ded800-1e81-46b5-9f65-187ef3a6a4d4.webp',NULL,NULL,10,'2026-12-27 06:28:44','2026-12-27 06:28:44'),(184,17,'albums/17/thumb/2110b04c-4191-43a6-ae97-f9dbcae2b9a2.webp','albums/17/large/2110b04c-4191-43a6-ae97-f9dbcae2b9a2.webp',NULL,NULL,11,'2026-12-27 06:28:48','2026-12-27 06:28:48'),(185,17,'albums/17/thumb/c6590ec5-b35e-42be-b6f4-e73191579282.webp','albums/17/large/c6590ec5-b35e-42be-b6f4-e73191579282.webp',NULL,NULL,12,'2026-12-27 06:28:52','2026-12-27 06:28:52'),(186,17,'albums/17/thumb/0c5409e2-cf5b-46f6-b124-0bae4d25e188.webp','albums/17/large/0c5409e2-cf5b-46f6-b124-0bae4d25e188.webp',NULL,NULL,13,'2026-12-27 06:28:57','2026-12-27 06:28:57'),(187,17,'albums/17/thumb/b0b4f32e-18aa-4a76-9a86-f95474cc0a85.webp','albums/17/large/b0b4f32e-18aa-4a76-9a86-f95474cc0a85.webp',NULL,NULL,14,'2026-12-27 06:29:00','2026-12-27 06:29:00'),(188,17,'albums/17/thumb/90ed9b71-27da-455e-9d31-cfbc6b3e20dd.webp','albums/17/large/90ed9b71-27da-455e-9d31-cfbc6b3e20dd.webp',NULL,NULL,1,'2026-12-27 06:29:05','2026-12-27 06:29:05'),(189,17,'albums/17/thumb/95ac80de-470e-4c66-9fa3-a02193fbaf4e.webp','albums/17/large/95ac80de-470e-4c66-9fa3-a02193fbaf4e.webp',NULL,NULL,15,'2026-12-27 06:29:09','2026-12-27 06:29:09'),(190,17,'albums/17/thumb/b67824aa-f2b5-4850-a22c-d7d328e6263d.webp','albums/17/large/b67824aa-f2b5-4850-a22c-d7d328e6263d.webp',NULL,NULL,16,'2026-12-27 06:29:13','2026-12-27 06:29:13'),(191,17,'albums/17/thumb/f3cb66ba-4b12-4ebb-9318-738ac453f874.webp','albums/17/large/f3cb66ba-4b12-4ebb-9318-738ac453f874.webp',NULL,NULL,17,'2026-12-27 06:29:21','2026-12-27 06:29:21'),(192,17,'albums/17/thumb/4c4d541d-0028-48e3-be46-fe8418ff3089.webp','albums/17/large/4c4d541d-0028-48e3-be46-fe8418ff3089.webp',NULL,NULL,18,'2026-12-27 06:29:25','2026-12-27 06:29:25'),(193,17,'albums/17/thumb/f75b5015-1e2b-47ec-9ddd-c4a50217347f.webp','albums/17/large/f75b5015-1e2b-47ec-9ddd-c4a50217347f.webp',NULL,NULL,19,'2026-12-27 06:29:34','2026-12-27 06:29:34'),(194,17,'albums/17/thumb/704e46ef-8c3f-46ba-9ba1-fd6b903f6d09.webp','albums/17/large/704e46ef-8c3f-46ba-9ba1-fd6b903f6d09.webp',NULL,NULL,20,'2026-12-27 06:29:42','2026-12-27 06:29:42'),(195,17,'albums/17/thumb/0e83784a-2cb4-4ce2-9176-b6408006290a.webp','albums/17/large/0e83784a-2cb4-4ce2-9176-b6408006290a.webp',NULL,NULL,21,'2026-12-27 06:29:50','2026-12-27 06:29:50'),(196,17,'albums/17/thumb/9ba4b831-54b9-44c1-b958-21d8c2b3f1fc.webp','albums/17/large/9ba4b831-54b9-44c1-b958-21d8c2b3f1fc.webp',NULL,NULL,22,'2026-12-27 06:29:54','2026-12-27 06:29:54'),(197,17,'albums/17/thumb/12ee8cdf-1c5a-4591-a31a-9866cfcd3d0e.webp','albums/17/large/12ee8cdf-1c5a-4591-a31a-9866cfcd3d0e.webp',NULL,NULL,23,'2026-12-27 06:29:57','2026-12-27 06:29:57'),(198,17,'albums/17/thumb/f3c694be-b581-4541-9dfb-61d8c7003596.webp','albums/17/large/f3c694be-b581-4541-9dfb-61d8c7003596.webp',NULL,NULL,24,'2026-12-27 06:30:01','2026-12-27 06:30:01'),(199,17,'albums/17/thumb/64844ddb-534e-4da3-bbe6-926630292dc3.webp','albums/17/large/64844ddb-534e-4da3-bbe6-926630292dc3.webp',NULL,NULL,25,'2026-12-27 06:30:05','2026-12-27 06:30:05'),(200,17,'albums/17/thumb/6c469f56-a71d-4b75-ade5-ac5149aa57d7.webp','albums/17/large/6c469f56-a71d-4b75-ade5-ac5149aa57d7.webp',NULL,NULL,26,'2026-12-27 06:30:08','2026-12-27 06:30:08'),(201,17,'albums/17/thumb/ed00dfe7-8f53-4258-ad71-638a51845351.webp','albums/17/large/ed00dfe7-8f53-4258-ad71-638a51845351.webp',NULL,NULL,27,'2026-12-27 06:30:11','2026-12-27 06:30:11'),(202,17,'albums/17/thumb/6596b307-2848-46ef-9077-476d41d0db40.webp','albums/17/large/6596b307-2848-46ef-9077-476d41d0db40.webp',NULL,NULL,28,'2026-12-27 06:30:15','2026-12-27 06:30:15'),(203,17,'albums/17/thumb/2161d2b7-2131-4436-aabe-cf301abc35d6.webp','albums/17/large/2161d2b7-2131-4436-aabe-cf301abc35d6.webp',NULL,NULL,29,'2026-12-27 06:30:18','2026-12-27 06:30:18'),(204,17,'albums/17/thumb/35169507-b3b0-45d5-9d43-42381e87fcc2.webp','albums/17/large/35169507-b3b0-45d5-9d43-42381e87fcc2.webp',NULL,NULL,30,'2026-12-27 06:30:21','2026-12-27 06:30:21'),(205,17,'albums/17/thumb/143e55c1-cb8a-499b-9a30-4b708960a78d.webp','albums/17/large/143e55c1-cb8a-499b-9a30-4b708960a78d.webp',NULL,NULL,31,'2026-12-27 06:30:24','2026-12-27 06:30:24'),(206,17,'albums/17/thumb/e3707215-f9f5-436f-a558-f9e3e4865f98.webp','albums/17/large/e3707215-f9f5-436f-a558-f9e3e4865f98.webp',NULL,NULL,32,'2026-12-27 06:30:27','2026-12-27 06:30:27'),(207,17,'albums/17/thumb/1454b362-4def-448f-8997-0b1af5455905.webp','albums/17/large/1454b362-4def-448f-8997-0b1af5455905.webp',NULL,NULL,33,'2026-12-27 06:30:31','2026-12-27 06:30:31'),(208,17,'albums/17/thumb/c26b034d-e481-4d36-881f-f2249d833fef.webp','albums/17/large/c26b034d-e481-4d36-881f-f2249d833fef.webp',NULL,NULL,34,'2026-12-27 06:30:39','2026-12-27 06:30:39'),(209,17,'albums/17/thumb/0f902d7c-3186-4c2b-851a-96be81ae1dec.webp','albums/17/large/0f902d7c-3186-4c2b-851a-96be81ae1dec.webp',NULL,NULL,35,'2026-12-27 06:30:42','2026-12-27 06:30:42'),(210,17,'albums/17/thumb/e56f1524-e523-4589-9e53-37749b675d37.webp','albums/17/large/e56f1524-e523-4589-9e53-37749b675d37.webp',NULL,NULL,36,'2026-12-27 06:30:45','2026-12-27 06:30:45'),(211,17,'albums/17/thumb/8d73489e-e91c-4a6b-b344-b087896fb3ed.webp','albums/17/large/8d73489e-e91c-4a6b-b344-b087896fb3ed.webp',NULL,NULL,37,'2026-12-27 06:30:49','2026-12-27 06:30:49'),(212,17,'albums/17/thumb/831c67ca-b3c3-4b29-8171-f9ad5268c46f.webp','albums/17/large/831c67ca-b3c3-4b29-8171-f9ad5268c46f.webp',NULL,NULL,38,'2026-12-27 06:30:53','2026-12-27 06:30:53'),(213,17,'albums/17/thumb/80fc7617-2335-4ca7-ba39-a7d89ba98b13.webp','albums/17/large/80fc7617-2335-4ca7-ba39-a7d89ba98b13.webp',NULL,NULL,39,'2026-12-27 06:30:56','2026-12-27 06:30:56'),(214,17,'albums/17/thumb/4ab707ce-238d-4c7c-826f-e2a97e01fd83.webp','albums/17/large/4ab707ce-238d-4c7c-826f-e2a97e01fd83.webp',NULL,NULL,40,'2026-12-27 06:31:00','2026-12-27 06:31:00'),(215,17,'albums/17/thumb/2a767dcc-9e88-4f4a-ad36-19500694acfe.webp','albums/17/large/2a767dcc-9e88-4f4a-ad36-19500694acfe.webp',NULL,NULL,41,'2026-12-27 06:31:04','2026-12-27 06:31:04'),(216,17,'albums/17/thumb/0e1a77e3-4447-4c74-8e6b-7317671ef813.webp','albums/17/large/0e1a77e3-4447-4c74-8e6b-7317671ef813.webp',NULL,NULL,42,'2026-12-27 06:31:08','2026-12-27 06:31:08'),(217,17,'albums/17/thumb/d5c271af-c52f-42f6-a52f-042d8adcd538.webp','albums/17/large/d5c271af-c52f-42f6-a52f-042d8adcd538.webp',NULL,NULL,43,'2026-12-27 06:31:11','2026-12-27 06:31:11'),(218,17,'albums/17/thumb/d161aa83-8e2d-4660-93cd-1bb74b71e35d.webp','albums/17/large/d161aa83-8e2d-4660-93cd-1bb74b71e35d.webp',NULL,NULL,44,'2026-12-27 06:31:16','2026-12-27 06:31:16'),(219,17,'albums/17/thumb/ea978dd6-9e17-4e3a-abe8-47ecab2d13cd.webp','albums/17/large/ea978dd6-9e17-4e3a-abe8-47ecab2d13cd.webp',NULL,NULL,45,'2026-12-27 06:31:20','2026-12-27 06:31:20'),(220,17,'albums/17/thumb/1624ed76-282e-46b3-af7b-77f2d97e89ec.webp','albums/17/large/1624ed76-282e-46b3-af7b-77f2d97e89ec.webp',NULL,NULL,46,'2026-12-27 06:31:24','2026-12-27 06:31:24'),(221,17,'albums/17/thumb/31f1db4d-2868-4581-8a63-56f566e354c5.webp','albums/17/large/31f1db4d-2868-4581-8a63-56f566e354c5.webp',NULL,NULL,47,'2026-12-27 06:31:27','2026-12-27 06:31:27'),(222,17,'albums/17/thumb/4d3efbd3-f5e8-4de2-a503-59f315b0505f.webp','albums/17/large/4d3efbd3-f5e8-4de2-a503-59f315b0505f.webp',NULL,NULL,48,'2026-12-27 06:31:32','2026-12-27 06:31:32'),(223,17,'albums/17/thumb/ddb67428-08df-467e-a3e4-7db0378ca2fe.webp','albums/17/large/ddb67428-08df-467e-a3e4-7db0378ca2fe.webp',NULL,NULL,49,'2026-12-27 06:31:36','2026-12-27 06:31:36'),(224,17,'albums/17/thumb/83ffe79d-10e9-42f7-9633-85a97f8e6a5d.webp','albums/17/large/83ffe79d-10e9-42f7-9633-85a97f8e6a5d.webp',NULL,NULL,50,'2026-12-27 06:31:41','2026-12-27 06:31:41'),(225,17,'albums/17/thumb/60b69d18-8c5b-4480-9615-daf9c0dc080c.webp','albums/17/large/60b69d18-8c5b-4480-9615-daf9c0dc080c.webp',NULL,NULL,51,'2026-12-27 06:31:45','2026-12-27 06:31:45'),(226,17,'albums/17/thumb/35be69ef-b79a-4cfa-a6fb-922b52612e61.webp','albums/17/large/35be69ef-b79a-4cfa-a6fb-922b52612e61.webp',NULL,NULL,52,'2026-12-27 06:31:48','2026-12-27 06:31:48'),(227,17,'albums/17/thumb/35892b84-cfa3-4ab2-b1d9-17748af3b707.webp','albums/17/large/35892b84-cfa3-4ab2-b1d9-17748af3b707.webp',NULL,NULL,53,'2026-12-27 06:31:52','2026-12-27 06:31:52'),(228,17,'albums/17/thumb/c35046e3-fcd5-47f4-bd88-a7d550e1fafa.webp','albums/17/large/c35046e3-fcd5-47f4-bd88-a7d550e1fafa.webp',NULL,NULL,54,'2026-12-27 06:31:57','2026-12-27 06:31:57'),(229,17,'albums/17/thumb/b2baec78-080d-41f4-a4a4-1bf6d760411e.webp','albums/17/large/b2baec78-080d-41f4-a4a4-1bf6d760411e.webp',NULL,NULL,55,'2026-12-27 06:32:01','2026-12-27 06:32:01'),(230,17,'albums/17/thumb/cde97269-6fbc-47a1-81fb-bc93ba89af66.webp','albums/17/large/cde97269-6fbc-47a1-81fb-bc93ba89af66.webp',NULL,NULL,56,'2026-12-27 06:32:04','2026-12-27 06:32:04'),(231,17,'albums/17/thumb/cbcac157-cd43-46f2-8686-54ba323cc492.webp','albums/17/large/cbcac157-cd43-46f2-8686-54ba323cc492.webp',NULL,NULL,57,'2026-12-27 06:32:08','2026-12-27 06:32:08'),(232,17,'albums/17/thumb/7c252f9c-2ee6-459f-b911-4b8e913edf44.webp','albums/17/large/7c252f9c-2ee6-459f-b911-4b8e913edf44.webp',NULL,NULL,58,'2026-12-27 06:32:12','2026-12-27 06:32:12'),(233,17,'albums/17/thumb/423f2bbf-a57e-4011-a64f-5b8536a0cc48.webp','albums/17/large/423f2bbf-a57e-4011-a64f-5b8536a0cc48.webp',NULL,NULL,59,'2026-12-27 06:32:16','2026-12-27 06:32:16'),(234,17,'albums/17/thumb/70cac3fe-7a3e-403f-98e8-0abb83bc27bd.webp','albums/17/large/70cac3fe-7a3e-403f-98e8-0abb83bc27bd.webp',NULL,NULL,60,'2026-12-27 06:32:22','2026-12-27 06:32:22'),(235,17,'albums/17/thumb/6b1b0976-ca24-4078-9da4-c2953b48c45f.webp','albums/17/large/6b1b0976-ca24-4078-9da4-c2953b48c45f.webp',NULL,NULL,61,'2026-12-27 06:32:29','2026-12-27 06:32:29'),(236,17,'albums/17/thumb/ec354eec-5ffd-40cb-9fed-05451042c3fb.webp','albums/17/large/ec354eec-5ffd-40cb-9fed-05451042c3fb.webp',NULL,NULL,62,'2026-12-27 06:32:33','2026-12-27 06:32:33'),(237,17,'albums/17/thumb/0a89fb78-ab01-42ab-8883-9ed3fd380ac5.webp','albums/17/large/0a89fb78-ab01-42ab-8883-9ed3fd380ac5.webp',NULL,NULL,63,'2026-12-27 06:32:44','2026-12-27 06:32:44'),(238,17,'albums/17/thumb/b09341e7-12ff-4e02-bf68-c1b71920efcc.webp','albums/17/large/b09341e7-12ff-4e02-bf68-c1b71920efcc.webp',NULL,NULL,64,'2026-12-27 06:32:52','2026-12-27 06:32:52'),(239,17,'albums/17/thumb/63706a26-61ad-41c8-b10f-f43a018f26e3.webp','albums/17/large/63706a26-61ad-41c8-b10f-f43a018f26e3.webp',NULL,NULL,65,'2026-12-27 06:32:59','2026-12-27 06:32:59'),(240,17,'albums/17/thumb/1f725d6a-e4fb-4369-829b-2921e33bd3cc.webp','albums/17/large/1f725d6a-e4fb-4369-829b-2921e33bd3cc.webp',NULL,NULL,66,'2026-12-27 06:33:04','2026-12-27 06:33:04'),(241,17,'albums/17/thumb/7b5f4b3d-eb1f-4b9e-9d98-129716477835.webp','albums/17/large/7b5f4b3d-eb1f-4b9e-9d98-129716477835.webp',NULL,NULL,67,'2026-12-27 06:33:08','2026-12-27 06:33:08'),(242,17,'albums/17/thumb/537cd196-fe8f-4a8b-bba3-bc9a09214a4e.webp','albums/17/large/537cd196-fe8f-4a8b-bba3-bc9a09214a4e.webp',NULL,NULL,68,'2026-12-27 06:33:15','2026-12-27 06:33:15'),(243,17,'albums/17/thumb/07f06d83-0811-49f6-a8cc-f0f09732a807.webp','albums/17/large/07f06d83-0811-49f6-a8cc-f0f09732a807.webp',NULL,NULL,69,'2026-12-27 06:33:25','2026-12-27 06:33:25'),(244,17,'albums/17/thumb/e0a87766-6440-4981-8225-68293801493f.webp','albums/17/large/e0a87766-6440-4981-8225-68293801493f.webp',NULL,NULL,70,'2026-12-27 06:33:29','2026-12-27 06:33:29'),(245,17,'albums/17/thumb/9784e388-b627-42f2-8151-26cfa0622193.webp','albums/17/large/9784e388-b627-42f2-8151-26cfa0622193.webp',NULL,NULL,71,'2026-12-27 06:33:33','2026-12-27 06:33:33'),(246,17,'albums/17/thumb/45243ea6-d771-45c4-bd48-fbaa0a3265da.webp','albums/17/large/45243ea6-d771-45c4-bd48-fbaa0a3265da.webp',NULL,NULL,72,'2026-12-27 06:33:38','2026-12-27 06:33:38'),(247,17,'albums/17/thumb/44872c08-2589-4adb-89ab-2b9f701fe9f9.webp','albums/17/large/44872c08-2589-4adb-89ab-2b9f701fe9f9.webp',NULL,NULL,73,'2026-12-27 06:33:43','2026-12-27 06:33:43'),(248,17,'albums/17/thumb/a5a9abc5-7bdf-4100-901f-38b6a2bf3427.webp','albums/17/large/a5a9abc5-7bdf-4100-901f-38b6a2bf3427.webp',NULL,NULL,74,'2026-12-27 06:33:48','2026-12-27 06:33:48'),(249,17,'albums/17/thumb/1b157c6d-a435-4b7d-8046-1f06eb100d28.webp','albums/17/large/1b157c6d-a435-4b7d-8046-1f06eb100d28.webp',NULL,NULL,75,'2026-12-27 06:33:54','2026-12-27 06:33:54'),(250,17,'albums/17/thumb/0604f476-fbbd-4826-8f2f-2da15a4f2e92.webp','albums/17/large/0604f476-fbbd-4826-8f2f-2da15a4f2e92.webp',NULL,NULL,76,'2026-12-27 06:33:58','2026-12-27 06:33:58'),(251,17,'albums/17/thumb/02bdbfbd-bf86-4d99-bf8d-4fb5a1bdb15d.webp','albums/17/large/02bdbfbd-bf86-4d99-bf8d-4fb5a1bdb15d.webp',NULL,NULL,77,'2026-12-27 06:34:09','2026-12-27 06:34:09'),(252,17,'albums/17/thumb/db5bf15e-04fa-4f58-a0fa-5d2abba476f9.webp','albums/17/large/db5bf15e-04fa-4f58-a0fa-5d2abba476f9.webp',NULL,NULL,78,'2026-12-27 06:34:13','2026-12-27 06:34:13'),(253,17,'albums/17/thumb/3b485648-3aa6-4a1c-83d1-78e648427dd4.webp','albums/17/large/3b485648-3aa6-4a1c-83d1-78e648427dd4.webp',NULL,NULL,79,'2026-12-27 06:34:18','2026-12-27 06:34:18'),(254,17,'albums/17/thumb/b8fa940f-5e1d-408c-a534-772bf325e4f0.webp','albums/17/large/b8fa940f-5e1d-408c-a534-772bf325e4f0.webp',NULL,NULL,80,'2026-12-27 06:34:28','2026-12-27 06:34:28'),(255,17,'albums/17/thumb/d894c8a4-a27a-44e3-a213-fc95057ae02b.webp','albums/17/large/d894c8a4-a27a-44e3-a213-fc95057ae02b.webp',NULL,NULL,81,'2026-12-27 06:34:34','2026-12-27 06:34:34'),(256,17,'albums/17/thumb/4ecadc07-75e1-4835-bff8-704c03ef6160.webp','albums/17/large/4ecadc07-75e1-4835-bff8-704c03ef6160.webp',NULL,NULL,82,'2026-12-27 06:34:40','2026-12-27 06:34:40'),(257,17,'albums/17/thumb/8bf78457-61fa-4f3e-abf2-015c812a7e21.webp','albums/17/large/8bf78457-61fa-4f3e-abf2-015c812a7e21.webp',NULL,NULL,83,'2026-12-27 06:34:45','2026-12-27 06:34:45'),(258,17,'albums/17/thumb/78c87199-500f-4691-9d17-8201ae109dd5.webp','albums/17/large/78c87199-500f-4691-9d17-8201ae109dd5.webp',NULL,NULL,84,'2026-12-27 06:34:54','2026-12-27 06:34:54'),(259,17,'albums/17/thumb/13d06f2f-2272-4b71-bcab-13df2a746dde.webp','albums/17/large/13d06f2f-2272-4b71-bcab-13df2a746dde.webp',NULL,NULL,85,'2026-12-27 06:34:58','2026-12-27 06:34:58'),(260,17,'albums/17/thumb/37fb21e9-37fa-43a8-98a2-5351bfc47d37.webp','albums/17/large/37fb21e9-37fa-43a8-98a2-5351bfc47d37.webp',NULL,NULL,86,'2026-12-27 06:35:02','2026-12-27 06:35:02'),(261,17,'albums/17/thumb/fdb2dda5-8bc3-49ad-9600-6c55619e5336.webp','albums/17/large/fdb2dda5-8bc3-49ad-9600-6c55619e5336.webp',NULL,NULL,87,'2026-12-27 06:35:11','2026-12-27 06:35:11'),(262,17,'albums/17/thumb/9cc46587-4cbe-4f07-8d51-bb6afeadac26.webp','albums/17/large/9cc46587-4cbe-4f07-8d51-bb6afeadac26.webp',NULL,NULL,88,'2026-12-27 06:35:18','2026-12-27 06:35:18'),(263,17,'albums/17/thumb/73e240fb-16ce-48bc-a7c5-65dcd29aa083.webp','albums/17/large/73e240fb-16ce-48bc-a7c5-65dcd29aa083.webp',NULL,NULL,89,'2026-12-27 06:35:23','2026-12-27 06:35:23'),(264,17,'albums/17/thumb/18d155dc-5868-49c9-8fcb-df173ce54c6e.webp','albums/17/large/18d155dc-5868-49c9-8fcb-df173ce54c6e.webp',NULL,NULL,90,'2026-12-27 06:35:34','2026-12-27 06:35:34'),(265,17,'albums/17/thumb/6d32f9c3-13b4-473f-8aa3-2255262584e8.webp','albums/17/large/6d32f9c3-13b4-473f-8aa3-2255262584e8.webp',NULL,NULL,91,'2026-12-27 06:35:44','2026-12-27 06:35:44'),(266,17,'albums/17/thumb/d22067be-c144-467a-8d54-10c0fec39e3b.webp','albums/17/large/d22067be-c144-467a-8d54-10c0fec39e3b.webp',NULL,NULL,92,'2026-12-27 06:35:49','2026-12-27 06:35:49'),(267,17,'albums/17/thumb/b9cc1a06-4078-4947-b2d1-bb6906d48650.webp','albums/17/large/b9cc1a06-4078-4947-b2d1-bb6906d48650.webp',NULL,NULL,93,'2026-12-27 06:35:55','2026-12-27 06:35:55'),(268,17,'albums/17/thumb/17940551-0b95-4ad3-a1a3-0d59dcaa0ea4.webp','albums/17/large/17940551-0b95-4ad3-a1a3-0d59dcaa0ea4.webp',NULL,NULL,94,'2026-12-27 06:36:01','2026-12-27 06:36:01'),(269,17,'albums/17/thumb/dae34eb8-6627-49d3-acf5-c3d4277d0312.webp','albums/17/large/dae34eb8-6627-49d3-acf5-c3d4277d0312.webp',NULL,NULL,95,'2026-12-27 06:36:06','2026-12-27 06:36:06'),(270,17,'albums/17/thumb/6ed638e5-6fdd-4b32-95c8-1a61750b5824.webp','albums/17/large/6ed638e5-6fdd-4b32-95c8-1a61750b5824.webp',NULL,NULL,96,'2026-12-27 06:36:12','2026-12-27 06:36:12'),(271,17,'albums/17/thumb/a909b588-44a4-443f-b8f6-ef3c34cf47b7.webp','albums/17/large/a909b588-44a4-443f-b8f6-ef3c34cf47b7.webp',NULL,NULL,97,'2026-12-27 06:36:21','2026-12-27 06:36:21');
/*!40000 ALTER TABLE `photos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `site_settings`
--

DROP TABLE IF EXISTS `site_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `site_settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(120) NOT NULL,
  `value` longtext DEFAULT NULL,
  `group` varchar(64) NOT NULL DEFAULT 'general',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `site_settings_key_unique` (`key`),
  KEY `site_settings_group_index` (`group`),
  KEY `site_settings_group_updated_idx` (`group`,`updated_at`)
) ENGINE=InnoDB AUTO_INCREMENT=41 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `site_settings`
--

LOCK TABLES `site_settings` WRITE;
/*!40000 ALTER TABLE `site_settings` DISABLE KEYS */;
INSERT INTO `site_settings` VALUES (1,'site_name','Portal LPP Semarang','hero','2026-12-17 02:56:40','2026-12-19 04:37:44'),(2,'site_tagline','Publikasi Online, Rekam Terpadu, & Arsip Lapas Perempuan Semarang','hero','2026-12-17 02:56:40','2026-12-19 04:37:44'),(3,'hero_title','Portal LPP Semarang','hero','2026-12-17 02:56:40','2026-12-19 04:37:44'),(4,'hero_subtitle','Akses dokumentasi publikasi resmi Lapas Perempuan Semarang dan seluruh rangkaian kegiatan di dalam Lapas Perempuan Semarang','hero','2026-12-17 02:56:40','2026-12-19 04:37:44'),(5,'hero_cta_primary_label','Lihat Dokumentasi Foto','hero','2026-12-17 02:56:40','2026-12-19 04:37:44'),(6,'hero_cta_secondary_label','Tonton Video','hero','2026-12-17 02:56:40','2026-12-19 04:37:44'),(7,'hero_image_path','settings/hero/826e05c6-043e-4f62-befc-42b92bedde37.webp','hero','2026-12-17 02:56:40','2026-12-19 04:37:44'),(8,'hero_collage_image_2_path','settings/hero/c1a5409b-100f-41d9-9bb8-c5e7632cef5d.webp','hero','2026-12-17 02:56:40','2026-12-19 04:37:44'),(9,'hero_collage_image_3_path','settings/hero/d3c9fe50-10f7-4819-8692-8f28cea7fe18.webp','hero','2026-12-17 02:56:40','2026-12-19 04:37:44'),(10,'gallery_section_title','Dokumentasi Lapas Perempuan Semarang','hero','2026-12-17 02:56:40','2026-12-19 04:37:44'),(11,'gallery_section_subtitle','Kumpulan arsip foto kegiatan pembinaan, layanan publik, dan agenda resmi yang tersusun rapi dan terbuka untuk masyarakat.','hero','2026-12-17 02:56:40','2026-12-19 04:37:44'),(12,'video_section_title','Video Lapas Perempuan Semarang','hero','2026-12-17 02:56:40','2026-12-19 04:37:44'),(13,'video_section_subtitle','Liputan kegiatan, profil pembinaan, dan karya audio visual pilihan.','hero','2026-12-17 02:56:40','2026-12-19 04:37:44'),(14,'stats_mode','auto','stats','2026-12-17 02:56:40','2026-12-19 04:37:44'),(15,'stats_albums_label','Dokumentasi','stats','2026-12-17 02:56:40','2026-12-19 04:37:44'),(16,'stats_albums_manual','0','stats','2026-12-17 02:56:40','2026-12-19 04:37:44'),(17,'stats_photos_label','Berita','stats','2026-12-17 02:56:40','2026-12-19 04:37:44'),(18,'stats_photos_manual','0','stats','2026-12-17 02:56:40','2026-12-19 04:37:44'),(19,'stats_videos_label','Video','stats','2026-12-17 02:56:40','2026-12-19 04:37:44'),(20,'stats_videos_manual','0','stats','2026-12-17 02:56:40','2026-12-19 04:37:44'),(21,'about_title','Tentang Humas LPP Semarang','about','2026-12-17 02:56:40','2026-12-19 04:37:44'),(22,'about_description','Humas Lapas Perempuan Kelas Semarang berperan mengelola komunikasi publik, dokumentasi visual, serta penyebaran informasi resmi mengenai seluruh kegiatan di dalam Lapas Perempuan Semarang','about','2026-12-17 02:56:40','2026-12-19 04:37:44'),(23,'about_credit','Dikelola oleh Tim Dokumentasi & Humas Lapas Perempuan Semarang','about','2026-12-17 02:56:40','2026-12-19 04:37:44'),(24,'about_publication_notice','Seluruh foto dan video yang ditayangkan telah melalui persetujuan izin publikasi dengan tetap menghormati privasi Warga Binaan Pemasyarakatan (WBP) serta menjaga keamanan informasi fasilitas pemasyarakatan.','about','2026-12-17 02:56:40','2026-12-19 04:37:44'),(25,'about_image_path',NULL,'about','2026-12-17 02:56:40','2026-12-17 02:56:40'),(26,'instagram_handle','@lapasperempuansemarang','social','2026-12-17 02:56:40','2026-12-19 04:37:44'),(27,'instagram_url','https://www.instagram.com/lapasperempuansemarang/','social','2026-12-17 02:56:41','2026-12-19 04:37:44'),(28,'instagram_section_title','Berita Lapas Perempuan Semarang','social','2026-12-17 02:56:41','2026-12-19 04:37:44'),(29,'instagram_section_description','','social','2026-12-17 02:56:41','2026-12-19 04:37:44'),(30,'instagram_profile_clicks','2','social','2026-12-17 02:56:41','2026-12-27 05:40:13'),(31,'contact_email','humaslppsemarang@gmail.com','contact','2026-12-17 02:56:41','2026-12-19 04:37:44'),(32,'contact_whatsapp','','contact','2026-12-17 02:56:41','2026-12-19 04:37:44'),(33,'contact_address','Jl. Mgr. Sugiyopranoto No. 59, Bulustalan, Semarang Selatan, Kota Semarang, Jawa Tengah','contact','2026-12-17 02:56:41','2026-12-19 04:37:44'),(34,'footer_disclaimer','Akses dokumentasi publikasi resmi Lapas Perempuan Semarang dan seluruh rangkaian kegiatan di dalam Lapas Perempuan Semarang','contact','2026-12-17 02:56:41','2026-12-19 04:37:44'),(35,'footer_copyright','© 2026 Portal Dokumentasi Lapas Perempuan Semarang. Seluruh hak cipta dilindungi.','contact','2026-12-17 02:56:41','2026-12-19 04:37:44'),(36,'seo_meta_title','Dokumentasi Lapas Perempuan Semarang','seo','2026-12-17 02:56:41','2026-12-21 00:33:23'),(37,'seo_meta_description','Arsip dokumentasi foto acara, sorotan Instagram @lapasperempuansemarang, dan galeri karya video kegiatan pembinaan Lapas Perempuan Semarang.','seo','2026-12-17 02:56:41','2026-12-19 04:37:44'),(38,'seo_og_image_path',NULL,'seo','2026-12-17 02:56:41','2026-12-17 02:56:41'),(39,'watermark_enabled','0','media','2026-12-17 02:56:41','2026-12-19 04:37:44'),(40,'watermark_text','Dokumentasi © Lapas Perempuan Semarang','media','2026-12-17 02:56:41','2026-12-19 04:37:44');
/*!40000 ALTER TABLE `site_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Administrator Humas','phermansah101@gmail.com','2026-12-17 02:56:40','$2y$12$qoLcvHlw6mkHiKy.o9.LIOwaqKy46F3TB4BtNg4r153Cyveye73dq','ULw1Tuw3SBARwpFXLCeuyTTQ28VXqxkkgRTAw29HNZo9M4X1wfNrR8JvgpTw','2026-12-17 02:56:40','2026-12-21 00:36:34');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `videos`
--

DROP TABLE IF EXISTS `videos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `videos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `slug` varchar(191) NOT NULL,
  `category_id` bigint(20) unsigned DEFAULT NULL,
  `category_label` varchar(80) DEFAULT NULL,
  `embed_url` varchar(500) DEFAULT NULL,
  `video_path` varchar(255) DEFAULT NULL,
  `thumbnail_path` varchar(255) DEFAULT NULL,
  `video_date` date DEFAULT NULL,
  `synopsis` text DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `is_cleared_for_public` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `videos_slug_unique` (`slug`),
  KEY `videos_status_is_featured_index` (`status`,`is_featured`),
  KEY `videos_status_sort_order_index` (`status`,`sort_order`),
  KEY `videos_public_ordered_idx` (`status`,`is_cleared_for_public`,`is_featured`,`sort_order`),
  KEY `videos_category_label_index` (`category_label`),
  KEY `videos_public_category_idx` (`status`,`is_cleared_for_public`,`category_label`),
  KEY `videos_public_created_idx` (`status`,`is_cleared_for_public`,`created_at`),
  KEY `videos_updated_at_idx` (`updated_at`),
  KEY `videos_category_id_foreign` (`category_id`),
  KEY `videos_public_video_date_idx` (`status`,`is_cleared_for_public`,`video_date`),
  KEY `videos_video_date_id_idx` (`video_date`,`id`),
  CONSTRAINT `videos_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `videos`
--

LOCK TABLES `videos` WRITE;
/*!40000 ALTER TABLE `videos` DISABLE KEYS */;
INSERT INTO `videos` VALUES (1,'Dari Lapas Siap Jadi Berista  Kalcer','dari-lapas-siap-jadi-berista-kalcer',21,'Reels','https://www.instagram.com/reel/DgcPzWSRdSU/embed/','videos/media/cec810b7-6680-46b8-aa75-a04d5d677173.mp4','videos/7bada668-98f4-4be8-9250-5d064dadbc94.webp','2026-12-17','Dari Lapas siap jadi barista kalcer merintis di coffeeshop kecil 🫡\r\n\r\nWarga Binaan Lapas Perempuan Semarang lagi upgrade skill lewat pelatihan barista!\r\n\r\nPenasaran sama keseruannya? Gas, tonton sampai habis!\r\n\r\n@ditjenpas @kemenimipas @bbpvp_semarang\r\n\r\n#lppsemarang\r\n#ditjenpas\r\n#pemasyarakatan\r\n#bbpvpsemarang\r\n#barista',1,'published',1,1,'2026-12-17 02:57:06','2026-12-27 05:47:56'),(15,'Tetap Menjadi Seorang Ibu','tetap-menjadi-seorang-ibu',21,'Reels','https://www.instagram.com/reel/DhPYki9xTiz/embed/','videos/media/e2b2c15e-103a-46d7-8b6c-6c5b1c1acff2.mp4','videos/2f15445f-da05-4b03-93aa-57c4d8242900.webp','2026-12-19','Selamat Hari Ibu untuk seluruh Ibu Hebat di mana pun berada\r\n\r\n-Lapas Perempuan Semarang\r\n@ditjenpas @kemenimipas\r\n\r\n#lppsemarang\r\n#ditjenpas\r\n#pemasyarakatan\r\n#hariibu',0,'published',1,14,'2026-12-19 05:15:52','2026-12-27 05:48:18'),(16,'Akhir Tahun Ceria Dapat SHU','akhir-tahun-ceria-dapat-shu',NULL,'Profil','https://www.instagram.com/reel/DhSj7kNRndU/embed/','videos/media/5a0637ac-5d09-4a98-bb6b-d985ff722e88.mp4','videos/215e45ef-2860-44f2-ab29-83bc80dbf44b.webp','2026-12-19','Melalui INKOPASINDO (Induk Koperasi Pemasyarakatan Indonesia), seluruh anggota Lapas Perempuab Semarang menerima pembagian Sisa Hasil Usaha (SHU), yaitu bagian hasil usaha koperasi yang dibagikan kepada anggota sesuai ketentuan yang berlaku.\r\n\r\nBukan sekadar menerima hasil, tetapi juga merayakan kebersamaan dan manfaat dari berkoperasindo.\r\n\r\n@ditjenpas @kemenimipas\r\n#inkopasindo\r\n#lppsemarang\r\n#lapas',0,'published',1,15,'2026-12-19 05:15:52','2026-12-27 03:47:17'),(17,'Day 1 Kunjungan Natal','day-1-kunjungan-natal',NULL,NULL,'https://www.instagram.com/reel/DhXfEGSxtjB/embed/','videos/media/f19f2183-f294-44ec-b10f-70f8ac374246.mp4','videos/9148617f-7c1e-4dfb-8915-72b87860cbae.webp','2026-12-27','Sukacita Natal terasa hangat di Lapas Perempuan Kelas IIA Semarang melalui layanan kunjungan khusus bagi keluarga warga binaan. Dengan mengutamakan keamanan dan ketertiban, setiap pengunjung mengikuti tahapan registrasi, pemeriksaan barang bawaan, hingga penitipan alas kaki sebelum memasuki area kunjungan. Lebih dari sekadar pertemuan, momen ini menjadi kesempatan bagi warga binaan untuk melepas rindu, berbagi kebahagiaan, dan merasakan kembali hangatnya kasih keluarga. Karena Natal adalah tentang kasih, kebersamaan, dan harapan.\r\n\r\n#lppsemarang\r\n#pemasyarakatan\r\n#natal2026\r\n#kunjungannatal',0,'published',1,16,'2026-12-27 03:43:39','2026-12-27 03:43:39'),(18,'Outfit Check Batik Lapas','outfit-check-batik-lapas',NULL,'Reels','https://www.instagram.com/reel/DhHld2lPqHY/embed/','videos/media/130bc31c-9650-4312-8668-2aff1a2349f2.mp4','videos/f0837ff7-28d9-400f-943b-f3573dfd7e1d.webp','2026-12-27','Keindahan batik bukan hanya terletak pada motif dan warnanya, tetapi juga pada cerita dan proses di balik pembuatannya. Inilah kain batik hasil karya warga binaan Lapas Perempuan Kelas IIA Semarang yang dibuat dengan penuh kreativitas, ketekunan, dan keterampilan melalui program pembinaan kemandirian. Setiap helai kain menjadi bukti bahwa warga binaan mampu terus berkarya, mengembangkan potensi, dan menghasilkan produk yang bernilai.\r\n\r\n#lapas\r\n#pemasyarakatan\r\n#kainbatik\r\n#outfitcheck',0,'published',1,17,'2026-12-27 03:57:45','2026-12-27 03:57:45'),(19,'Coffeeshop di Lapas?','coffeeshop-di-lapas',NULL,NULL,'https://www.instagram.com/reel/Dg6ULoSx9mt/embed/','videos/media/37182450-60cd-4b46-82a5-154bdba081a8.mp4','videos/55918533-212b-4094-ad6a-1c634d9127b0.webp','2026-12-27','Suasana penuh keseruan dan kehangatan hadir di Coffeeshop Sekar Maheswari Lapas Perempuan Kelas IIA Semarang. Di balik secangkir kopi yang tersaji, ada semangat dan keterampilan warga binaan yang turut mewarnai aktivitas hari ini. Ada yang sibuk meracik dan menyiapkan kopi, ada yang sigap bertugas sebagai kasir mencatat setiap pesanan, hingga ada yang dengan ramah mengantarkan pesanan kepada para pegawai dan pengunjung lapas.\r\n\r\nBukan sekadar menikmati kopi, Coffeeshop Sekar Maheswari juga menjadi ruang bagi warga binaan untuk belajar, berlatih, dan mengembangkan keterampilan di bidang pelayanan dan kewirausahaan. Dari meracik hingga menyajikan, setiap proses menjadi pengalaman berharga untuk membangun kepercayaan diri dan mempersiapkan bekal kemandirian. Karena di sini, setiap cangkir kopi punya cerita tentang semangat, kreativitas, dan kesempatan untuk menjadi lebih baik\r\n\r\n#pemasyarakatan\r\n#kemandirian\r\n#coffeeshop\r\n#barista',0,'published',1,18,'2026-12-27 04:01:47','2026-12-27 04:01:47'),(21,'Buat Minuman Es Bunga Telang','buat-minuman-es-bunga-telang',NULL,'Reels','https://www.instagram.com/reel/DgZTlQ-RuBt/embed/','videos/media/80900b0c-3ad1-4d6e-bc98-89dad1d0c849.mp4','videos/92a3d8a2-dbe1-4a92-9ebc-c2399382f540.webp','2026-12-27','Segarkan harimu dengan sensasi manis dan cantik alami dari Es Bunga Telang Nata de Coco, kreasi kuliner spesial hasil tangan terampil warga binaan Lapas Perempuan Kelas IIA Semarang.\r\n\r\nDipetik langsung dari Greenhouse Lapas, ekstrak bunga telang biru keunguan yang kaya antioksidan berpadu sempurna dengan kenyalnya potongan nata de coco, kesegaran perasan jeruk nipis yang memunculkan gradasi warna memikat, serta manisnya gula murni tanpa pemanis buatan menjadikannya pilihan minuman pelepas dahaga yang tidak hanya menyegarkan, tetapi juga menyehatkan.\r\n\r\n#pemasyarakatan\r\n#lppsemarang\r\n#esbungatelang\r\n#kemandirian',0,'published',1,19,'2026-12-27 04:06:03','2026-12-27 04:06:03');
/*!40000 ALTER TABLE `videos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'lapas_humas'
--

--
-- Dumping routines for database 'lapas_humas'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-27 13:59:25
