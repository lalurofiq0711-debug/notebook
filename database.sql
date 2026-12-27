-- =====================================================
-- MyNotebook - Personal Digital Notebook (Notion-Inspired)
-- Database Schema & Initial Seed Data
-- =====================================================

CREATE DATABASE IF NOT EXISTS `mynotebook_db` 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE `mynotebook_db`;

-- 1. Table: categories
DROP TABLE IF EXISTS `attachments`;
DROP TABLE IF EXISTS `notes`;
DROP TABLE IF EXISTS `categories`;

CREATE TABLE `categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL UNIQUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Table: notes
CREATE TABLE `notes` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `category_id` INT NULL,
    `title` VARCHAR(255) NOT NULL,
    `content` MEDIUMTEXT NULL,
    `is_favorite` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_notes_category` 
        FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) 
        ON DELETE SET NULL 
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Table: attachments
CREATE TABLE `attachments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `note_id` INT NOT NULL,
    `original_name` VARCHAR(255) NOT NULL,
    `stored_name` VARCHAR(255) NOT NULL,
    `file_path` VARCHAR(255) NOT NULL,
    `file_type` VARCHAR(100) NOT NULL,
    `file_size` INT UNSIGNED NOT NULL DEFAULT 0,
    `uploaded_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_attachments_note` 
        FOREIGN KEY (`note_id`) REFERENCES `notes` (`id`) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Seed Data: Categories
-- =====================================================
INSERT INTO `categories` (`id`, `name`) VALUES
(1, 'Personal'),
(2, 'College'),
(3, 'Ideas'),
(4, 'Projects'),
(5, 'Important');

-- =====================================================
-- Seed Data: Sample Notes
-- =====================================================
INSERT INTO `notes` (`id`, `category_id`, `title`, `content`, `is_favorite`, `created_at`, `updated_at`) VALUES
(1, 1, 'Selamat Datang di MyNotebook 🚀', 'MyNotebook adalah personal digital notebook minimalis yang terinspirasi oleh Notion.\n\nFitur-fitur utama:\n- Manajemen Catatan (CRUD lengkap)\n- Pengelompokan Kategori dinamis\n- Lampiran File (PDF, DOCX, PNG, JPG)\n- Pencarian instan berdasarkan judul dan isi\n- Penanda Catatan Favorit (Starred)\n\nSilakan edit catatan ini atau klik tombol \"+ Catatan Baru\" di sidebar untuk memulai!', 1, NOW(), NOW()),
(2, 4, 'Roadmap Pengembangan Web App', 'Daftar checklist pengembangan:\n- [x] Konfigurasi Database PDO MySQL\n- [x] Antarmuka Sidebar Notion-style\n- [x] Sistem Upload & Validasi Dokumen\n- [ ] Eksplorasi Rich Text Editor & Export Markdown', 1, NOW(), NOW()),
(3, 3, 'Ide Inovasi UI/UX Modern', 'Eksplorasi palet warna lembut:\n- Warna primer: #37352f (Charcoal Notion)\n- Latar belakang: #fbfbfa\n- Aksen highlight kuning lembut dan badge pastel', 0, NOW(), NOW());
