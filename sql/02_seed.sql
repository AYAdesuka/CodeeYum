    -- CodeeYum — файл 2 из 2: начальные данные. Запускать ПОСЛЕ 01_schema.sql. Можно запускать повторно: дубликатов не будет.
    -- phpMyAdmin → вкладка SQL → вставить весь файл → Выполнить.

    -- ============ 1. Тестовые пользователи (по одному на роль) ============
    -- Логин / пароль:  admin / Admin#2026   teacher / Teacher#2026   student / Student#2026
    -- Это пароли для разработки. Перед публикацией сайта смени их или удали этих пользователей.
    USE codeeyum;
    INSERT INTO users (login, password_hash, role) VALUES
    ('admin',   '$2y$10$gLwErTgwlsfRzx1ngF9Re.tyJ8E.8IJQ0oz.TEPDYecdZQxVKSmzO',   'admin'),
    ('teacher', '$2y$10$vxp.h9wP8A.Cma8/F5d.DuV9gQmEmPLwfLEWDYeneL81a6DkUhpP6', 'teacher'),
    ('student', '$2y$10$1o68l44f3zPzHjjBo/UBfOUlOJ77g7oFOCIVVFNGFg9FcDS1vZnn2', 'student')
    ON DUPLICATE KEY UPDATE role = VALUES(role);

    -- ============ 2. Задания: 24 штуки (SQL и PHP, по возрастанию сложности) ============
    USE codeeyum;
    INSERT IGNORE INTO tasks (track, title, difficulty, description, expected_query, starter, tests, points, sort_order) VALUES
    ('sql','SELECT и WHERE','easy','Выведи имена всех клиентов из города Москва.','SELECT name FROM customers WHERE city = ''Москва''',NULL,NULL,10,1),
    ('sql','Сортировка и LIMIT','easy','Выведи три самых дорогих заказа: id и сумму, от большей к меньшей.','SELECT id, total FROM orders ORDER BY total DESC LIMIT 3',NULL,NULL,10,2),
    ('sql','JOIN и GROUP BY','medium','Покажи клиентов с суммой заказов больше 1000: имя и общая сумма (sum_total).','SELECT c.name, SUM(o.total) AS sum_total FROM customers c JOIN orders o ON o.customer_id = c.id GROUP BY c.id HAVING sum_total > 1000',NULL,NULL,20,3),
    ('php','Переменные и типы','easy','Напиши функцию sum_strings(string $a, string $b): int. Она принимает два числа, записанных строками, и возвращает их сумму.
    Пример: sum_strings("2", "3") вернёт 5.',NULL,'function sum_strings(string $a, string $b): int
    {
        // твой код
    }
    ','{"function":"sum_strings","cases":[
        {"args":["2","3"],"expected":5},
        {"args":["10","-4"],"expected":6},
        {"args":["0","0"],"expected":0},
        {"args":["100","250"],"expected":350}]}',10,1),
    ('php','Условия и циклы','easy','Напиши функцию fizzbuzz(int $n): string. Если $n делится на 3 — верни "Fizz", на 5 — "Buzz", на 3 и на 5 сразу — "FizzBuzz", иначе верни само число в виде строки.
    Пример: fizzbuzz(9) вернёт "Fizz", fizzbuzz(7) вернёт "7".',NULL,'function fizzbuzz(int $n): string
    {
        // твой код
    }
    ','{"function":"fizzbuzz","cases":[
        {"args":[9],"expected":"Fizz"},
        {"args":[7],"expected":"7"},
        {"args":[5],"expected":"Buzz"},
        {"args":[15],"expected":"FizzBuzz"},
        {"args":[30],"expected":"FizzBuzz"},
        {"args":[1],"expected":"1"}]}',10,2),
    ('php','Функции и массивы','medium','Напиши функцию unique_sorted(array $a): array. Она возвращает значения без повторов по возрастанию; ключи результата — 0, 1, 2 и так далее.
    Пример: unique_sorted([3, 1, 2, 3, 1]) вернёт [1, 2, 3].',NULL,'function unique_sorted(array $a): array
    {
        // твой код
    }
    ','{"function":"unique_sorted","cases":[
        {"args":[[3,1,2,3,1]],"expected":[1,2,3]},
        {"args":[[]],"expected":[]},
        {"args":[[5,5,5]],"expected":[5]},
        {"args":[[10,-1,10,4]],"expected":[-1,4,10]}]}',20,3),
    ('sql','Фильтр по сумме','easy','Выведи id и сумму (total) всех заказов, где сумма больше 1000.','SELECT id, total FROM orders WHERE total > 1000',NULL,NULL,10,101),
    ('sql','Уникальные города','easy','Выведи список городов клиентов без повторов (столбец city).','SELECT DISTINCT city FROM customers',NULL,NULL,10,102),
    ('sql','Диапазон дат','easy','Выведи id и дату (created_at) заказов, оформленных в марте 2026 года.','SELECT id, created_at FROM orders WHERE created_at BETWEEN ''2026-03-01'' AND ''2026-03-31''',NULL,NULL,10,103),
    ('sql','Поиск по шаблону','easy','Выведи имена клиентов, которые заканчиваются на «ова» (используй LIKE). Результат отсортируй по имени.','SELECT name FROM customers WHERE name LIKE ''%ова'' ORDER BY name',NULL,NULL,10,104),
    ('sql','Агрегаты','easy','Одним запросом выведи количество заказов (cnt) и среднюю сумму заказа (avg_total).','SELECT COUNT(*) AS cnt, AVG(total) AS avg_total FROM orders',NULL,NULL,10,105),
    ('sql','Клиенты по городам','medium','Для каждого города выведи city и количество клиентов (cnt). Отсортируй по cnt по убыванию, затем по city.','SELECT city, COUNT(*) AS cnt FROM customers GROUP BY city ORDER BY cnt DESC, city',NULL,NULL,20,106),
    ('sql','Клиенты и заказы','medium','Выведи имя клиента (name) и id его заказа (order_id) для всех заказов. Отсортируй по order_id.','SELECT c.name, o.id AS order_id FROM customers c JOIN orders o ON o.customer_id = c.id ORDER BY o.id',NULL,NULL,20,107),
    ('sql','Заказы каждого клиента','medium','Для каждого клиента выведи name и количество его заказов orders_cnt (LEFT JOIN, чтобы клиенты без заказов тоже попали в список). Отсортируй по name.','SELECT c.name, COUNT(o.id) AS orders_cnt FROM customers c LEFT JOIN orders o ON o.customer_id = c.id GROUP BY c.id, c.name ORDER BY c.name',NULL,NULL,20,108),
    ('sql','Выручка по месяцам','medium','Для каждого месяца выведи month (в формате 2026-01) и сумму заказов revenue. Отсортируй по month.','SELECT DATE_FORMAT(created_at, ''%Y-%m'') AS month, SUM(total) AS revenue FROM orders GROUP BY month ORDER BY month',NULL,NULL,20,109),
    ('sql','Заказы выше среднего','hard','Выведи id и сумму заказов, которые больше средней суммы по всем заказам (используй подзапрос). Отсортируй по id.','SELECT id, total FROM orders WHERE total > (SELECT AVG(total) FROM orders) ORDER BY id',NULL,NULL,30,110),
    ('sql','Самый крупный заказ города','hard','Для каждого города выведи city и максимальную сумму заказа max_total (учитывай только клиентов с заказами). Отсортируй по city.','SELECT c.city, MAX(o.total) AS max_total FROM customers c JOIN orders o ON o.customer_id = c.id GROUP BY c.city ORDER BY c.city',NULL,NULL,30,111),
    ('php','Чётное или нет','easy','Напиши функцию is_even(int $n): bool — вернуть true для чётного числа.',NULL,'function is_even(int $n): bool
    {
        // твой код
    }
    ','{"function": "is_even", "cases": [{"args": [4], "expected": true}, {"args": [7], "expected": false}, {"args": [0], "expected": true}, {"args": [-2], "expected": true}, {"args": [-3], "expected": false}]}',10,112),
    ('php','Разворот строки','easy','Напиши функцию reverse_str(string $s): string — вернуть строку задом наперёд. Встроенный strrev использовать нельзя.',NULL,'function reverse_str(string $s): string
    {
        // твой код
    }
    ','{"function": "reverse_str", "cases": [{"args": ["abc"], "expected": "cba"}, {"args": [""], "expected": ""}, {"args": ["a"], "expected": "a"}, {"args": ["hello world"], "expected": "dlrow olleh"}]}',10,113),
    ('php','Сумма массива','easy','Напиши функцию sum_array(array $a): int — сумма всех элементов. Для пустого массива — 0.',NULL,'function sum_array(array $a): int
    {
        // твой код
    }
    ','{"function": "sum_array", "cases": [{"args": [[1, 2, 3]], "expected": 6}, {"args": [[]], "expected": 0}, {"args": [[-5, 5]], "expected": 0}, {"args": [[10]], "expected": 10}]}',10,114),
    ('php','Максимум в массиве','medium','Напиши функцию max_of(array $a): int — наибольший элемент непустого массива, без встроенного max().',NULL,'function max_of(array $a): int
    {
        // твой код
    }
    ','{"function": "max_of", "cases": [{"args": [[1, 5, 3]], "expected": 5}, {"args": [[-1, -7]], "expected": -1}, {"args": [[42]], "expected": 42}, {"args": [[2, 2, 9, 9]], "expected": 9}]}',20,115),
    ('php','Палиндром','medium','Напиши функцию is_palindrome(string $s): bool. Регистр и пробелы не учитываются: «А роза упала на лапу Азора» — палиндром.',NULL,'function is_palindrome(string $s): bool
    {
        // твой код
    }
    ','{"function": "is_palindrome", "cases": [{"args": ["abba"], "expected": true}, {"args": ["abc"], "expected": false}, {"args": ["А роза упала на лапу Азора"], "expected": true}, {"args": [""], "expected": true}, {"args": ["Aa"], "expected": true}]}',20,116),
    ('php','Подсчёт слов','medium','Напиши функцию word_count(string $s): array — вернуть ассоциативный массив «слово => сколько раз встречается». Слова разделены пробелами, регистр не учитывается, порядок — по первому появлению.',NULL,'function word_count(string $s): array
    {
        // твой код
    }
    ','{"function": "word_count", "cases": [{"args": ["a b a"], "expected": {"a": 2, "b": 1}}, {"args": ["Hello hello HELLO"], "expected": {"hello": 3}}, {"args": [""], "expected": []}, {"args": ["x y z"], "expected": {"x": 1, "y": 1, "z": 1}}]}',20,117),
    ('php','Числа Фибоначчи','hard','Напиши функцию fib(int $n): int — n-е число Фибоначчи (fib(0)=0, fib(1)=1). Проверяется n до 40, наивная рекурсия может не уложиться во время.',NULL,'function fib(int $n): int
    {
        // твой код
    }
    ','{"function": "fib", "cases": [{"args": [0], "expected": 0}, {"args": [1], "expected": 1}, {"args": [2], "expected": 1}, {"args": [10], "expected": 55}, {"args": [40], "expected": 102334155}]}',30,118);

    -- ============ 3. Данные песочницы ============
    USE codeeyum_sandbox;
    INSERT IGNORE INTO customers (id, name, city) VALUES
    (1,'Иванов','Москва'), (2,'Петрова','Москва'), (3,'Сидоров','Казань'),
    (4,'Козлова','Самара'), (5,'Смирнов','Москва'), (6,'Орлова','Казань');

    INSERT IGNORE INTO orders (id, customer_id, total, created_at) VALUES
    (1,1, 450,'2026-01-10'), (2,1,1000,'2026-02-03'), (3,2,1310,'2026-02-15'),
    (4,2,1010,'2026-03-01'), (5,3, 700,'2026-03-12'), (6,4, 300,'2026-03-20'),
    (7,5, 990,'2026-04-02'), (8,3, 150,'2026-04-18'), (9,6,1200,'2026-05-05');
