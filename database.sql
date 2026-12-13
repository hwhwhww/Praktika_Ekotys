-- Схема бази даних для MySQL (OpenServer / phpMyAdmin).
-- Її можна імпортувати вручну, але сервер також створює базу й таблицю сам при запуску.

CREATE DATABASE IF NOT EXISTS ecotys
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE ecotys;

CREATE TABLE IF NOT EXISTS requests (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(100) NOT NULL,
  phone      VARCHAR(30)  NOT NULL,
  message    TEXT NULL,
  status     ENUM('new', 'in_progress', 'done') NOT NULL DEFAULT 'new',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
