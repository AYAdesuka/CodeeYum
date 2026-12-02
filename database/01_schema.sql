-- CodeeYum — файл 1 из 2: структура баз данных.
-- Как запускать: phpMyAdmin → вкладка SQL (под root) → вставить весь файл → Выполнить. Потом выполнить 02_seed.sql.
-- Чтобы начать с нуля, раскомментируй две строки ниже (ВСЕ данные будут удалены!):
-- DROP DATABASE IF EXISTS codeeyum;
-- DROP DATABASE IF EXISTS codeeyum_sandbox;

-- ============ 1. Основная база ============
CREATE DATABASE IF NOT EXISTS codeeyum CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE codeeyum;

-- Роли: student — ученик, teacher — преподаватель (проверяет решения учеников), admin — администратор (задания и всё остальное).
CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  login         VARCHAR(32)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('student','teacher','admin') NOT NULL DEFAULT 'student',
  avatar        VARCHAR(40)  NULL,              -- NULL | c:N | e:эмодзи | u (своё фото)
  bio           VARCHAR(200) NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tasks (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  track          ENUM('sql','php') NOT NULL,
  title          VARCHAR(120) NOT NULL,
  difficulty     ENUM('easy','medium','hard') NOT NULL DEFAULT 'easy',
  description    TEXT NOT NULL,
  expected_query TEXT NULL,                     -- эталонный запрос (track = sql)
  starter        TEXT NULL,                     -- заготовка кода (track = php)
  tests          TEXT NULL,                     -- JSON: {"function":"имя","cases":[{"args":[...],"expected":...}]}
  points         INT UNSIGNED NOT NULL DEFAULT 10,
  sort_order     INT NOT NULL DEFAULT 0,
  UNIQUE KEY uq_track_title (track, title)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS attempts (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  task_id     INT UNSIGNED NOT NULL,
  query       TEXT NOT NULL,
  is_correct  TINYINT(1) NOT NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_user_task (user_id, task_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS login_attempts (
  id    INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  ip    VARCHAR(45)  NOT NULL,
  login VARCHAR(64)  NOT NULL,
  at    INT UNSIGNED NOT NULL,                  -- unix-время неудачной попытки
  INDEX idx_ip_at (ip, at),
  INDEX idx_ip_login_at (ip, login, at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============ 2. Песочница для SQL-заданий (учебные таблицы) ============
CREATE DATABASE IF NOT EXISTS codeeyum_sandbox CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS codeeyum_sandbox.customers (
  id   INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL,
  city VARCHAR(60) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS codeeyum_sandbox.orders (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  customer_id INT UNSIGNED NOT NULL,
  total       DECIMAL(10,2) NOT NULL,
  created_at  DATE NOT NULL,
  FOREIGN KEY (customer_id) REFERENCES codeeyum_sandbox.customers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Пользователь песочницы: только чтение. Пароль можно сменить (тогда поменяй и в includes/sandbox.php).
CREATE USER IF NOT EXISTS 'cy_sandbox'@'localhost' IDENTIFIED BY 'sandbox_pass';
GRANT SELECT ON codeeyum_sandbox.* TO 'cy_sandbox'@'localhost';
FLUSH PRIVILEGES;
