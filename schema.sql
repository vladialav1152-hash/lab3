CREATE DATABASE IF NOT EXISTS php_volnukhin CHARACTER SET utf8mb4;
USE php_volnukhin;

CREATE TABLE users (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    login VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    bg_color CHAR(7) NOT NULL DEFAULT '#ffffff',
    font_color CHAR(7) NOT NULL DEFAULT '#000000',
    token_hash CHAR(64) NULL
) ENGINE=InnoDB;
