-- Выполнить в phpMyAdmin: база codeeyum → вкладка SQL
USE codeeyum;

CREATE TABLE IF NOT EXISTS tasks (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  track          ENUM('sql','php') NOT NULL,
  title          VARCHAR(120) NOT NULL,
  difficulty     ENUM('easy','medium','hard') NOT NULL DEFAULT 'easy',
  description    TEXT NOT NULL,
  expected_query TEXT NULL,                 -- эталонный запрос (для track = sql)
  points         INT UNSIGNED NOT NULL DEFAULT 10,
  sort_order     INT NOT NULL DEFAULT 0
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

-- Начальные задания. Эталонные запросы работают на песочнице (она будет на следующем шаге).
INSERT INTO tasks (track, title, difficulty, description, expected_query, points, sort_order) VALUES
('sql','SELECT и WHERE','easy',
 'Выведи имена всех клиентов из города Москва.',
 'SELECT name FROM customers WHERE city = ''Москва''', 10, 1),
('sql','Сортировка и LIMIT','easy',
 'Выведи три самых дорогих заказа: id и сумму, от большей к меньшей.',
 'SELECT id, total FROM orders ORDER BY total DESC LIMIT 3', 10, 2),
('sql','JOIN и GROUP BY','medium',
 'Покажи клиентов с суммой заказов больше 1000: имя и общая сумма (sum_total).',
 'SELECT c.name, SUM(o.total) AS sum_total FROM customers c JOIN orders o ON o.customer_id = c.id GROUP BY c.id HAVING sum_total > 1000', 20, 3),
('php','Переменные и типы','easy','Скоро.',NULL,10,1),
('php','Условия и циклы','easy','Скоро.',NULL,10,2),
('php','Функции и массивы','medium','Скоро.',NULL,20,3);
