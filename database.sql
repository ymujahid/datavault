CREATE DATABASE IF NOT EXISTS datavault2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE datavault2;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE admins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE subscriptions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  plan_id VARCHAR(60) NOT NULL,
  city VARCHAR(40) NOT NULL,
  data_types VARCHAR(20) NOT NULL,
  price_cents INT UNSIGNED NOT NULL,
  start_month CHAR(7) NOT NULL,
  status ENUM('active', 'canceled', 'past_due') NOT NULL DEFAULT 'active',
  stripe_subscription_id VARCHAR(190) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_user_status (user_id, status),
  INDEX idx_access (city, data_types, start_month),
  CONSTRAINT fk_subscriptions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE uploaded_files (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  city VARCHAR(40) NOT NULL,
  data_type ENUM('A', 'B') NOT NULL,
  file_month CHAR(7) NOT NULL,
  display_name VARCHAR(255) NOT NULL,
  file_url VARCHAR(500) NULL,
  storage_path VARCHAR(500) NULL,
  original_name VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_file_slot (city, data_type, file_month),
  INDEX idx_file_access (city, data_type, file_month)
);

CREATE TABLE password_resets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  token CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_token (token),
  CONSTRAINT fk_password_resets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
