-- Выполнить в phpMyAdmin: база codeeyum → вкладка SQL.
-- 1) роль пользователя
ALTER TABLE codeeyum.users
  ADD COLUMN role ENUM('user','admin') NOT NULL DEFAULT 'user' AFTER password_hash;

-- 2) сделать админом себя: подставь СВОЙ логин
UPDATE codeeyum.users SET role = 'admin' WHERE login = 'ТВОЙ_ЛОГИН';
