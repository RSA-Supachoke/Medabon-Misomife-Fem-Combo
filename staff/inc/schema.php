<?php
return [
"CREATE TABLE IF NOT EXISTS mb_users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  pass_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','staff') NOT NULL DEFAULT 'staff',
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS mb_records (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  uid CHAR(32) NOT NULL UNIQUE,
  id_hmac CHAR(64) NOT NULL,
  phone_hmac CHAR(64) NOT NULL,
  data_enc TEXT NOT NULL,
  created_by INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  deleted_at DATETIME NULL,
  KEY k_id (id_hmac), KEY k_phone (phone_hmac)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS mb_audit (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  username VARCHAR(50) NOT NULL,
  action VARCHAR(40) NOT NULL,
  record_id INT UNSIGNED NULL,
  ip VARCHAR(45) NOT NULL,
  created_at DATETIME NOT NULL,
  KEY k_record (record_id), KEY k_time (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS mb_login_fails (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  created_at DATETIME NOT NULL,
  KEY k_time (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
// Patient intake forms. Also created on first use, see intake_tables().
'intakes' => "CREATE TABLE IF NOT EXISTS mb_intakes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  uid CHAR(32) NOT NULL UNIQUE,
  token_hash CHAR(64) NOT NULL UNIQUE,
  id_hmac CHAR(64) NOT NULL,
  data_enc MEDIUMTEXT NOT NULL,
  status ENUM('draft','submitted') NOT NULL DEFAULT 'draft',
  ver INT UNSIGNED NOT NULL DEFAULT 1,
  record_id INT UNSIGNED NULL,
  ip_hmac CHAR(64) NOT NULL,
  fails INT UNSIGNED NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  deleted_at DATETIME NULL,
  KEY k_id (id_hmac), KEY k_record (record_id), KEY k_ip (ip_hmac, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
'intake_files' => "CREATE TABLE IF NOT EXISTS mb_intake_files (
  intake_id INT UNSIGNED NOT NULL,
  slot TINYINT UNSIGNED NOT NULL,
  data_enc MEDIUMTEXT NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (intake_id, slot)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
];
