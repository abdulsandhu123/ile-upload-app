-- Run this once to set up the database
CREATE DATABASE IF NOT EXISTS file_upload_app
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE file_upload_app;

CREATE TABLE IF NOT EXISTS uploaded_files (
    id INT AUTO_INCREMENT PRIMARY KEY,
    original_name VARCHAR(255) NOT NULL,
    stored_name   VARCHAR(255) NOT NULL,
    file_path     VARCHAR(500) NOT NULL,
    file_type     VARCHAR(100) NOT NULL,
    file_size     INT NOT NULL,           -- size in bytes
    uploaded_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
