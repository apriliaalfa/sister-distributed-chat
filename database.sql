-- =======================================================
-- SCHEMA DATABASE SISTEM TERDISTRIBUSI (SIMULASI WHATSAPP)
-- Jalankan skrip ini di Cloud Database (Aiven / Clever Cloud / phpMyAdmin)
-- =======================================================

CREATE DATABASE IF NOT EXISTS `distributed_chat`;
USE `distributed_chat`;

-- 1. TABEL USERS
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(100) NOT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. TABEL MESSAGES (PESAN)
-- Waktu mengikuti waktu server cloud (CURRENT_TIMESTAMP)
CREATE TABLE IF NOT EXISTS `messages` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `sender_id` INT NOT NULL,
    `receiver_id` INT NOT NULL,
    `message_text` TEXT NOT NULL,
    `sent_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `is_read` TINYINT(1) DEFAULT 0,
    FOREIGN KEY (`sender_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`receiver_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. DATA DUMMY ANGGOTA (Password default: 'password123' di-hash dengan password_hash BCRYPT)
-- Hash untuk 'password123': $2y$10$4n9/Ytq7fQx3gYFwY3oWDe8bLw1O3Kqg2yI1R6Q1m8QcZ4fR5T9yS
INSERT INTO `users` (`id`, `username`, `email`, `password`, `full_name`) VALUES
(1, 'user1', 'user1@univ.ac.id', '$2y$10$e0MYzXy34KqZ4u0lI8ZlTez64W1N8h7n5tQzM6q4d9g6QpI9cZ6n.', 'Anggota 1'),
(2, 'user2', 'user2@univ.ac.id', '$2y$10$e0MYzXy34KqZ4u0lI8ZlTez64W1N8h7n5tQzM6q4d9g6QpI9cZ6n.', 'Anggota 2'),
(3, 'user3', 'user3@univ.ac.id', '$2y$10$e0MYzXy34KqZ4u0lI8ZlTez64W1N8h7n5tQzM6q4d9g6QpI9cZ6n.', 'Anggota 3'),
(4, 'user4', 'user4@univ.ac.id', '$2y$10$e0MYzXy34KqZ4u0lI8ZlTez64W1N8h7n5tQzM6q4d9g6QpI9cZ6n.', 'Anggota 4'),
(5, 'admin_cloud', 'cloud_admin@univ.ac.id', '$2y$10$e0MYzXy34KqZ4u0lI8ZlTez64W1N8h7n5tQzM6q4d9g6QpI9cZ6n.', 'Admin Cloud DB'),
(6, 'admin_backup', 'backup_admin@univ.ac.id', '$2y$10$e0MYzXy34KqZ4u0lI8ZlTez64W1N8h7n5tQzM6q4d9g6QpI9cZ6n.', 'Pengelola Backup')
ON DUPLICATE KEY UPDATE `username`=VALUES(`username`);

-- Data pesan awal contoh
INSERT INTO `messages` (`sender_id`, `receiver_id`, `message_text`) VALUES
(1, 2, 'Halo Anggota 2, ini tes sistem terdistribusi dari laptop 1!'),
(2, 1, 'Halo Anggota 1! Pesan diterima dengan sukses.');
