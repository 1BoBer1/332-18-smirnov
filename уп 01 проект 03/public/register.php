<?php
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/test_runner.php';

use App\Auth\AuthService;
use App\Auth\UserRepository;
use App\TestReportParser;

$errors = [];
$success = false;
$reportHtml = '';
$testsRun = false;

// === ЕСЛИ ФОРМА ОТПРАВЛЕНА ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1. Запуск тестов
    $phpunit = run_phpunit();
    $testsRun = true;

    $parsed = TestReportParser::parse($phpunit['output']);
    $reportHtml = TestReportParser::toHtml($parsed);

    $allGreen = ($parsed['failed'] === 0 && $phpunit['exitCode'] === 0);

    // 2. Создаем аккаунт, только если всё зелёное
    if ($allGreen) {

        $phone = $_POST['phone'] ?? '';
        $password = $_POST['password'] ?? '';

        $repo = new UserRepository();
        $auth = new AuthService($repo);

        $res = $auth->register($phone, $password);

        if ($res['success']) {
            $success = true;
        } else {
            $errors = $res['errors'];
        }

    } else {
        $errors[] = 'Некоторые тесты не прошли — аккаунт не создан.';
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">

    <!-- 🔥 ОБЯЗАТЕЛЬНО: Отключаем восстановление старой страницы -->
    <meta http-equiv="Cache-Control" content="no-store, no-cache, must-revalidate, max-age=0">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">

    <title>Регистрация с тестами</title>

    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 40px auto; }
        label { display:block; margin-top:12px; margin-bottom:4px; }
        input {
            width:100%; padding:10px;
            border-radius:6px; border:1px solid #aac;
            background:#eef6ff; box-sizing:border-box;
        }
        button {
            margin-top:15px; padding:10px 18px;
            background:#5a46ff; color:white;
            border:none; border-radius:6px;
            cursor:pointer; font-size:14px;
        }
        button:hover { background:#4335d6; }

        .msg-success { background:#d4ffd4; padding:12px; border-radius:8px; margin-top:20px; }
        .msg-error { background:#ffd4d4; padding:12px; border-radius:8px; margin-top:20px; }
    </style>
</head>

<body>

<h1>Регистрация</h1>
<p>После нажатия сначала выполняются тесты. Если все тесты зелёные — аккаунт создаётся.</p>

<!-- ===== ФОРМА ВСЕГДА ПУСТАЯ ===== -->
<form method="post" autocomplete="off">
    <label>Телефон</label>
    <input type="text" name="phone" value="" placeholder="+7 999 123 45 67" autocomplete="off" required>

    <label>Пароль</label>
    <input type="password" name="password" value="" autocomplete="new-password" required>

    <button type="submit">Пройти тесты и создать аккаунт</button>
</form>

<!-- ===== БЛОКИ ПОЯВЛЯЮТСЯ ТОЛЬКО ПОСЛЕ POST ===== -->
<?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>

    <?php if ($success): ?>
        <div class="msg-success">Аккаунт успешно создан!</div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="msg-error">
            <ul>
                <?php foreach ($errors as $e): ?>
                    <li><?= htmlspecialchars($e) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?= $testsRun ? $reportHtml : '' ?>

<?php endif; ?>

</body>
</html>
