-- Выполнить в phpMyAdmin: база codeeyum → вкладка SQL.
ALTER TABLE codeeyum.users
  ADD COLUMN avatar VARCHAR(40)  NULL AFTER password_hash,   -- NULL | c:N | e:эмодзи | u (своё фото)
  ADD COLUMN bio    VARCHAR(200) NULL AFTER avatar;          -- «о себе»
