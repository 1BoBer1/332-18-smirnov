<?php
require __DIR__ . '/backend/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!checkCsrfToken($csrf_token)) {
        setFlash('error', 'Неверный CSRF-токен.');
        redirect('index.php');
    }

    // Очистка всех сессионных данных
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();

    setFlash('success', 'Вы успешно вышли из системы.');
    redirect('login.php');
} else {
    redirect('index.php');
}
