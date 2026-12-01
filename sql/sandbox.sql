-- Выполнить в phpMyAdmin → вкладка SQL (под root). Создаёт песочницу для проверки заданий.

CREATE DATABASE IF NOT EXISTS codeeyum_sandbox CHARACTER SET utf8mb4;
USE codeeyum_sandbox;

DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS customers;

CREATE TABLE customers (
  id   INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL,
  city VARCHAR(60) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE orders (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  customer_id INT UNSIGNED NOT NULL,
  total       DECIMAL(10,2) NOT NULL,
  created_at  DATE NOT NULL,
  FOREIGN KEY (customer_id) REFERENCES customers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO customers (id, name, city) VALUES
(1,'Иванов','Москва'), (2,'Петрова','Москва'), (3,'Сидоров','Казань'),
(4,'Козлова','Самара'), (5,'Смирнов','Москва'), (6,'Орлова','Казань');

INSERT INTO orders (id, customer_id, total, created_at) VALUES
(1,1, 450,'2026-01-10'), (2,1,1000,'2026-02-03'), (3,2,1310,'2026-02-15'),
(4,2,1010,'2026-03-01'), (5,3, 700,'2026-03-12'), (6,4, 300,'2026-03-20'),
(7,5, 990,'2026-04-02'), (8,3, 150,'2026-04-18'), (9,6,1200,'2026-05-05');

-- Пользователь песочницы: только чтение. Пароль можно сменить (тогда поменяй и в includes/sandbox.php).
CREATE USER IF NOT EXISTS 'cy_sandbox'@'localhost' IDENTIFIED BY 'sandbox_pass';
GRANT SELECT ON codeeyum_sandbox.* TO 'cy_sandbox'@'localhost';
FLUSH PRIVILEGES;
