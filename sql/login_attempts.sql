-- Выполнить в phpMyAdmin: база codeeyum → вкладка SQL
USE codeeyum;

CREATE TABLE IF NOT EXISTS login_attempts (
  id    INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  ip    VARCHAR(45)  NOT NULL,
  login VARCHAR(64)  NOT NULL,
  at    INT UNSIGNED NOT NULL,          -- unix-время неудачной попытки
  INDEX idx_ip_at (ip, at),
  INDEX idx_ip_login_at (ip, login, at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
