<?php
// tests/bootstrap.php

require __DIR__ . '/../vendor/autoload.php';

use App\Database;

// Помечаем окружение как тестовое
putenv('APP_ENV=testing');

// Подключение к тестовой БД
$pdo = Database::getConnection();

// Применяем схему (на всякий случай перед запуском тестов)
$schemaSql = file_get_contents(__DIR__ . '/../config/schema.sql');
$pdo->exec($schemaSql);

// Чистим таблицы перед запуском (изоляция тестов)
$pdo->exec('DELETE FROM password_resets');
$pdo->exec('DELETE FROM users');
