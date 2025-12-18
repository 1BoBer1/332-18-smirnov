<?php
// src/Database.php

namespace App;

use PDO;
use PDOException;

class Database
{
    private static ?PDO $connection = null;

    /**
     * Возвращает соединение с БД (SQLite).
     */
    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            $config = self::loadConfig();
            $dsn    = $config['db_dsn'];

            try {
                self::$connection = new PDO($dsn, null, null, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]);

                // Включаем внешние ключи (SQLite)
                self::$connection->exec("PRAGMA foreign_keys = ON;");

            } catch (PDOException $e) {
                die('Ошибка подключения к БД: ' . $e->getMessage());
            }
        }

        return self::$connection;
    }

    /**
     * Определяет конфигурацию: обычная или тестовая БД
     */
    private static function loadConfig(): array
    {
        $env = getenv('APP_ENV') ?: 'prod';

        if ($env === 'testing') {
            return require __DIR__ . '/../config/test_config.php';
        }

        return require __DIR__ . '/../config/config.php';
    }

    /**
     * Полный сброс соединения (используется в тестах).
     */
    public static function reset(): void
    {
        self::$connection = null;
    }

    /**
     * Применить schema.sql вручную.
     * (Можно использовать в тестах, чтобы пересоздать таблицы)
     */
    public static function applySchema(): void
    {
        $pdo = self::getConnection();

        $schemaFile = __DIR__ . '/../config/schema.sql';
        if (!file_exists($schemaFile)) {
            throw new \RuntimeException("schema.sql не найден: " . $schemaFile);
        }

        $sql = file_get_contents($schemaFile);
        $pdo->exec($sql);
    }

    /**
     * Полная очистка таблиц для тестов.
     */
    public static function clearTestData(): void
    {
        $pdo = self::getConnection();

        try {
            $pdo->exec('DELETE FROM users');
            $pdo->exec('DELETE FROM password_resets');
        } catch (\Throwable $e) {
            // если таблицы ещё не созданы — просто игнорируем
        }
    }
}
