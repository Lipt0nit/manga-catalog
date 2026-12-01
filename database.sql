-- ============================================================
-- File: database.sql
-- Purpose: Create the database and tables for the project.
-- Run this in phpMyAdmin from the SQL tab.
-- WARNING: it drops and recreates the tables (existing data is lost).
-- ============================================================

CREATE DATABASE IF NOT EXISTS manga_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE manga_db;

DROP TABLE IF EXISTS bookmarks;
DROP TABLE IF EXISTS manga;
DROP TABLE IF EXISTS users;

-- ============================================================
-- Table: users
-- Stores site users and admins.
-- ============================================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    login VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    is_admin TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: manga
-- Stores manga imported from MangaDex.
-- ============================================================
CREATE TABLE manga (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mangadex_id VARCHAR(36) NOT NULL UNIQUE,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    image_url VARCHAR(500)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: bookmarks
-- Stores the user's single reading bookmark list.
-- ============================================================
CREATE TABLE bookmarks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    manga_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_manga (user_id, manga_id),
    CONSTRAINT fk_bookmarks_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_bookmarks_manga
        FOREIGN KEY (manga_id) REFERENCES manga(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Optional index for faster catalog lookups.
CREATE INDEX idx_manga_title ON manga (title);
CREATE INDEX idx_manga_mangadex_id ON manga (mangadex_id);

-- ============================================================
-- No default administrator account is created on purpose.
-- To get admin rights: register on the site, then run this in
-- phpMyAdmin (SQL tab), replacing your_login with your login:
--
--   UPDATE users SET is_admin = 1 WHERE login = 'your_login';
-- ============================================================
