<?php
require __DIR__ . '/backend/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone      = trim($_POST['phone'] ?? '');
    $password   = $_POST['password'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!checkCsrfToken($csrf_token)) {
        setFlash('error', 'Неверный CSRF-токен. Обновите страницу и попробуйте снова.');
        redirect('login.php');
    }

    if ($phone === '' || $password === '') {
        setFlash('error', 'Заполните все поля.');
        redirect('login.php');
    }

    $db = getDB();
    $stmt = $db->prepare("SELECT id, password FROM users WHERE phone = :phone");
    $stmt->execute([':phone' => $phone]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        setFlash('error', 'Неверный номер телефона или пароль.');
        redirect('login.php');
    }

    // Успешная аутентификация
    session_regenerate_id(true);
    $_SESSION['user_id']    = $user['id'];
    $_SESSION['user_phone'] = $phone;
    $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';

    setFlash('success', 'Вы успешно вошли в систему.');
    redirect('index.php');
}

$csrfToken = getCsrfToken();
$messages = getFlashMessages();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Вход</title>
    <link rel="stylesheet" href="styles.css">
</head>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const phoneInput = document.getElementById('phone');

    phoneInput.addEventListener('input', () => {
        let digits = phoneInput.value.replace(/\D/g, ''); // оставить только цифры

        // Удаляем лишние цифры (должно быть максимум 11: 7 + 10)
        if (digits.startsWith('8')) {
            digits = '7' + digits.slice(1); // заменяем 8 на 7
        }

        if (!digits.startsWith('7')) {
            digits = '7' + digits; // добавляем код страны
        }

        digits = digits.substring(0, 11);

        // Форматируем в +7-XXX-XXX-XX-XX
        let formatted = '+7';

        if (digits.length > 1) formatted += '-' + digits.substring(1, 4);
        if (digits.length > 4) formatted += '-' + digits.substring(4, 7);
        if (digits.length > 7) formatted += '-' + digits.substring(7, 9);
        if (digits.length > 9) formatted += '-' + digits.substring(9, 11);

        phoneInput.value = formatted;
    });
});
</script>

<body>
<div class="container">
    <h1>Вход</h1>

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

    <form method="post" action="login.php">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">

        <div>
            <label for="phone">Номер телефона:</label>
            <input type="text" id="phone" name="phone" required placeholder="+7-900-123-45-67">
        </div>

        <div>
            <label for="password">Пароль:</label>
            <input type="password" id="password" name="password" required>
        </div>

        <button type="submit">Войти</button>
    </form>

    <div class="links">
        <a href="register.php">Регистрация</a> |
        <a href="recover.php">Забыли пароль?</a>
    </div>
</div>
</body>
</html>
