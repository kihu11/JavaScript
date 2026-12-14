<?php
// Подключение к SQLite, создание таблиц и начальные данные
require_once __DIR__ . '/catalog.php';

$pdo = new PDO('sqlite:' . __DIR__ . '/shop.db');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

// Версия схемы: если файл shop.db остался от старой версии программы, таблицы пересоздаются
if ((int)$pdo->query('PRAGMA user_version')->fetch()['user_version'] !== 3) {
    $pdo->exec('DROP TABLE IF EXISTS mechanics; DROP TABLE IF EXISTS orders; DROP TABLE IF EXISTS garages; DROP TABLE IF EXISTS log;');
    $pdo->exec('PRAGMA user_version = 3');
}

$pdo->exec("
CREATE TABLE IF NOT EXISTS mechanics (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, exp INTEGER NOT NULL, order_id INTEGER);
CREATE TABLE IF NOT EXISTS orders (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title TEXT NOT NULL,
    car_brand TEXT NOT NULL,
    car_model TEXT NOT NULL,
    car_year INTEGER NOT NULL,
    date TEXT NOT NULL,
    price REAL NOT NULL,
    hours REAL NOT NULL,
    status TEXT NOT NULL DEFAULT 'active',
    garage_id INTEGER NOT NULL,
    mechanic_id INTEGER
);
CREATE TABLE IF NOT EXISTS garages (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, places INTEGER NOT NULL);
CREATE TABLE IF NOT EXISTS log (id INTEGER PRIMARY KEY AUTOINCREMENT, time TEXT NOT NULL, text TEXT NOT NULL);
");

function seed(PDO $pdo): void {
    $m = $pdo->prepare('INSERT INTO mechanics (name, exp, order_id) VALUES (?, ?, ?)');
    foreach ([['Иван Петров', 8, 1], ['Сергей Козлов', 5, 2], ['Алексей Громов', 3, null],
              ['Дмитрий Орлов', 12, null], ['Павел Седов', 1, null], ['Олег Новиков', 6, null]] as $r) $m->execute($r);

    $g = $pdo->prepare('INSERT INTO garages (name, places) VALUES (?, ?)');
    $g->execute(['Гараж А', 4]);
    $g->execute(['Гараж Б', 3]);

    $o = $pdo->prepare('INSERT INTO orders (title, car_brand, car_model, car_year, date, price, hours, garage_id, mechanic_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $today = date('Y-m-d');
    $e1 = estimate('Замена масла и фильтра', 'Toyota', 2018);
    $o->execute(['Замена масла и фильтра', 'Toyota', 'Camry', 2018, $today, $e1['price'], $e1['hours'], 1, 1]);
    $e2 = estimate('Ремонт подвески', 'Lada', 2019);
    $o->execute(['Ремонт подвески', 'Lada', 'Vesta', 2019, $today, $e2['price'], $e2['hours'], 1, 2]);
}

if ($pdo->query('SELECT COUNT(*) c FROM mechanics')->fetch()['c'] == 0
    && $pdo->query('SELECT COUNT(*) c FROM garages')->fetch()['c'] == 0) seed($pdo);
