<?php
require __DIR__ . '/backend/config.php';

$phone = $_SESSION['password_reset_phone'] ?? null;

if (!$phone) {
    setFlash('error', 'Сначала укажите номер телефона для восстановления.');
    redirect('recover.php');
}

$db = getDB();
$stmt = $db->prepare("SELECT id, secret_question, secret_answer FROM users WHERE phone = :phone");
$stmt->execute([':phone' => $phone]);
$user = $stmt->fetch();

if (!$user) {
    setFlash('error', 'Пользователь не найден. Повторите попытку.');
    redirect('recover.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $secret_answer   = trim($_POST['secret_answer'] ?? '');
    $new_password    = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $csrf_token      = $_POST['csrf_token'] ?? '';

    if (!checkCsrfToken($csrf_token)) {
        setFlash('error', 'Неверный CSRF-токен. Обновите страницу и попробуйте снова.');
        redirect('reset-password.php');
    }

    $hasError = false;

    if ($secret_answer === '') {
        setFlash('error', 'Введите ответ на секретный вопрос.');
        $hasError = true;
    } else {
        // Проверка ответа
        if (!password_verify($secret_answer, $user['secret_answer'])) {
            setFlash('error', 'Неверный ответ на секретный вопрос.');
            $hasError = true;
        }
    }

    if (!validatePassword($new_password)) {
        setFlash('error', 'Новый пароль не соответствует требованиям.');
        $hasError = true;
    }

    if ($new_password !== $confirm_password) {
        setFlash('error', 'Пароль и подтверждение не совпадают.');
        $hasError = true;
    }

    if (!$hasError) {
        $newHash = password_hash($new_password, PASSWORD_DEFAULT);

        $updateStmt = $db->prepare("UPDATE users SET password = :password WHERE id = :id");
        $updateStmt->execute([
            ':password' => $newHash,
            ':id'       => $user['id'],
        ]);

        unset($_SESSION['password_reset_phone']);

        setFlash('success', 'Пароль успешно сброшен. Войдите с новым паролем.');
        redirect('login.php');
    }
}

$csrfToken = getCsrfToken();
$messages = getFlashMessages();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Сброс пароля</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
<div class="container">
    <h1>Сброс пароля</h1>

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

    <p>Секретный вопрос:</p>
    <p><strong><?php echo htmlspecialchars($user['secret_question']); ?></strong></p>

    <form method="post" action="reset-password.php">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">

        <div>
            <label for="secret_answer">Ответ на секретный вопрос:</label>
            <input type="text" id="secret_answer" name="secret_answer" required>
        </div>

        <div>
            <label for="new_password">Новый пароль:</label>
            <input type="password" id="new_password" name="new_password" required>
        </div>

        <div>
            <label for="confirm_password">Подтверждение нового пароля:</label>
            <input type="password" id="confirm_password" name="confirm_password" required>
        </div>

        <button type="submit">Сбросить пароль</button>
    </form>

    <div class="links">
        <a href="login.php">Назад к входу</a>
    </div>
</div>
</body>
</html>
