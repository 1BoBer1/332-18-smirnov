<?php
// backend/config.php

// ------------------------
// Настройки сессий
// ------------------------
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'domain' => '',
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on', // true на HTTPS
    'httponly' => true,
    'samesite' => 'Strict',
]);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ------------------------
// Конфигурация базы данных
// ------------------------
define('DB_PATH', __DIR__ . '/database.db');

/**
 * Подключение к БД (PDO, SQLite)
 * @return PDO
 */
function getDB(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'sqlite:' . DB_PATH;
        $pdo = new PDO($dsn);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }

    return $pdo;
}

/**
 * Инициализация базы данных и таблицы users
 * Создаёт файл database.db и таблицу users при первом запуске.
 */
function initDatabase(): void
{
    $db = getDB();

    $db->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            phone TEXT UNIQUE NOT NULL,
            password TEXT NOT NULL,
            secret_question TEXT NOT NULL,
            secret_answer TEXT NOT NULL,
            created_at DATETIME NOT NULL
        );
    ");
}

// Вызов инициализации при каждом подключении config.php
initDatabase();

// ------------------------
// Вспомогательные функции
// ------------------------

/**
 * Перенаправление на другую страницу и завершение скрипта
 */
function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

/**
 * Проверка авторизации
 */
function checkAuth(): bool
{
    if (!isset($_SESSION['user_id'])) {
        return false;
    }

    // Доп. защита от hijacking: проверяем user agent
    if (!isset($_SESSION['user_agent']) || $_SESSION['user_agent'] !== ($_SERVER['HTTP_USER_AGENT'] ?? '')) {
        return false;
    }

    return true;
}

/**
 * Требовать авторизацию, иначе редирект на логин
 */
function requireAuth(): void
{
    if (!checkAuth()) {
        redirect('login.php');
    }
}

// ------------------------
// CSRF защита
// ------------------------

/**
 * Получить CSRF-токен (создаёт, если нет)
 */
function getCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Проверить CSRF-токен из формы
 */
function checkCsrfToken(?string $token): bool
{
    return isset($_SESSION['csrf_token']) &&
           is_string($token) &&
           hash_equals($_SESSION['csrf_token'], $token);
}

// ------------------------
// Валидация данных
// ------------------------

/**
 * Валидация номера телефона в формате +7-XXX-XXX-XX-XX
 */
function validatePhone(string $phone): bool
{
    // Формат: +7-XXX-XXX-XX-XX
    if (!preg_match('/^\+7-\d{3}-\d{3}-\d{2}-\d{2}$/', $phone)) {
        return false;
    }

    // Дополнительно: проверить, что после +7 ровно 10 цифр
    $digits = preg_replace('/\D/', '', $phone); // оставим только цифры
    // Ожидаем: 7 + 10 цифр = 11 цифр
    if (strlen($digits) !== 11 || strpos($digits, '7') !== 0) {
        return false;
    }

    return true;
}

/**
 * Валидация пароля:
 * - только английские буквы, цифры, символы
 * - длина от 6 до 10 символов
 */
function validatePassword(string $password): bool
{
    $len = strlen($password);
    if ($len < 6 || $len > 10) {
        return false;
    }

    // Разрешим: A-Z, a-z, 0-9 и базовые символы
    if (!preg_match('/^[A-Za-z0-9!@#$%^&*()_\-+=\[\]{};:\'",.<>\/?\\|`~]+$/', $password)) {
        return false;
    }

    return true;
}

/**
 * Установить флеш-сообщение в сессии
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'][$type][] = $message;
}

/**
 * Получить и очистить флеш-сообщения
 */
function getFlashMessages(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}
