<?php
require __DIR__ . '/backend/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone      = trim($_POST['phone'] ?? '');
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!checkCsrfToken($csrf_token)) {
        setFlash('error', 'Неверный CSRF-токен. Обновите страницу и попробуйте снова.');
        redirect('recover.php');
    }

    if (!validatePhone($phone)) {
        setFlash('error', 'Неверный формат телефона.');
        redirect('recover.php');
    }

    $db = getDB();
    $stmt = $db->prepare("SELECT id FROM users WHERE phone = :phone");
    $stmt->execute([':phone' => $phone]);
    $user = $stmt->fetch();

    if (!$user) {
        setFlash('error', 'Пользователь с таким номером не найден.');
        redirect('recover.php');
    }

    // Сохраняем телефон для следующего шага
    $_SESSION['password_reset_phone'] = $phone;

    redirect('reset-password.php');
}

$csrfToken = getCsrfToken();
$messages = getFlashMessages();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Восстановление пароля</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
<div class="container">
    <h1>Восстановление пароля</h1>

    <?php
    if (!empty($messages)) {
        foreach ($messages as $type => $list) {
            foreach ($list as $msg) {
                $class = $type === 'success' ? 'alert-success' : 'alert-error';
                echo "<div class='alert {$class}'>" . htmlspecialchars($msg) . "</div>";
            }
        }
    }
    ?>

    <form method="post" action="recover.php">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">

        <div>
            <label for="phone">Введите номер телефона:</label>
            <input type="text" id="phone" name="phone" required placeholder="+7-900-123-45-67">
        </div>

        <button type="submit">Продолжить</button>
    </form>

    <div class="links">
        <a href="login.php">Назад к входу</a>
    </div>
</div>
</body>
</html>
