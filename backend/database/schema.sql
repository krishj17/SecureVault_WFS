CREATE DATABASE IF NOT EXISTS secure_vault_wfs
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE secure_vault_wfs;

CREATE TABLE IF NOT EXISTS users (
  id CHAR(36) PRIMARY KEY,
  email VARCHAR(254) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS vaults (
  id CHAR(36) PRIMARY KEY,
  owner_id CHAR(36) NOT NULL,
  name VARCHAR(150) NOT NULL,
  check_in_interval INT UNSIGNED NOT NULL,
  grace_period INT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('active', 'in_grace_period', 'released') NOT NULL DEFAULT 'active',
  last_active_at DATETIME NOT NULL,
  next_check_at DATETIME NOT NULL,
  grace_period_ends_at DATETIME NULL,
  token_hash VARCHAR(255) NULL,
  released_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  CONSTRAINT fk_vault_owner FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_vault_owner (owner_id),
  INDEX idx_vault_schedule (status, next_check_at, grace_period_ends_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS vault_recipients (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  vault_id CHAR(36) NOT NULL,
  email VARCHAR(254) NOT NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_recipient_vault FOREIGN KEY (vault_id) REFERENCES vaults(id) ON DELETE CASCADE,
  UNIQUE KEY uq_vault_recipient (vault_id, email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS vault_items (
  id CHAR(36) PRIMARY KEY,
  vault_id CHAR(36) NOT NULL,
  title VARCHAR(200) NOT NULL,
  content TEXT NOT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  CONSTRAINT fk_item_vault FOREIGN KEY (vault_id) REFERENCES vaults(id) ON DELETE CASCADE,
  INDEX idx_item_vault (vault_id)
) ENGINE=InnoDB;
