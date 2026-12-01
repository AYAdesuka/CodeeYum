-- Выполнить в phpMyAdmin: база codeeyum → вкладка SQL.
-- Добавляет в tasks поля для PHP-заданий и заполняет три задания.
USE codeeyum;

ALTER TABLE tasks
  ADD COLUMN starter TEXT NULL AFTER expected_query,   -- заготовка кода в редакторе
  ADD COLUMN tests   TEXT NULL AFTER starter;          -- JSON: {"function":"имя","cases":[{"args":[...],"expected":...}]}

UPDATE tasks SET
  description = 'Напиши функцию sum_strings(string $a, string $b): int. Она принимает два числа, записанных строками, и возвращает их сумму.
Пример: sum_strings("2", "3") вернёт 5.',
  starter = 'function sum_strings(string $a, string $b): int
{
    // твой код
}
',
  tests = '{"function":"sum_strings","cases":[
    {"args":["2","3"],"expected":5},
    {"args":["10","-4"],"expected":6},
    {"args":["0","0"],"expected":0},
    {"args":["100","250"],"expected":350}]}'
WHERE track = 'php' AND title = 'Переменные и типы';

UPDATE tasks SET
  description = 'Напиши функцию fizzbuzz(int $n): string. Если $n делится на 3 — верни "Fizz", на 5 — "Buzz", на 3 и на 5 сразу — "FizzBuzz", иначе верни само число в виде строки.
Пример: fizzbuzz(9) вернёт "Fizz", fizzbuzz(7) вернёт "7".',
  starter = 'function fizzbuzz(int $n): string
{
    // твой код
}
',
  tests = '{"function":"fizzbuzz","cases":[
    {"args":[9],"expected":"Fizz"},
    {"args":[7],"expected":"7"},
    {"args":[5],"expected":"Buzz"},
    {"args":[15],"expected":"FizzBuzz"},
    {"args":[30],"expected":"FizzBuzz"},
    {"args":[1],"expected":"1"}]}'
WHERE track = 'php' AND title = 'Условия и циклы';

UPDATE tasks SET
  description = 'Напиши функцию unique_sorted(array $a): array. Она возвращает значения без повторов по возрастанию; ключи результата — 0, 1, 2 и так далее.
Пример: unique_sorted([3, 1, 2, 3, 1]) вернёт [1, 2, 3].',
  starter = 'function unique_sorted(array $a): array
{
    // твой код
}
',
  tests = '{"function":"unique_sorted","cases":[
    {"args":[[3,1,2,3,1]],"expected":[1,2,3]},
    {"args":[[]],"expected":[]},
    {"args":[[5,5,5]],"expected":[5]},
    {"args":[[10,-1,10,4]],"expected":[-1,4,10]}]}'
WHERE track = 'php' AND title = 'Функции и массивы';
