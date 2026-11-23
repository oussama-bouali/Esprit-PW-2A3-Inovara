CREATE DATABASE IF NOT EXISTS agrigreen CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE agrigreen;
CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('agriculteur','admin') NOT NULL DEFAULT 'agriculteur',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB;
