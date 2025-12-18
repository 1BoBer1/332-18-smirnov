<?php
require __DIR__ . '/backend/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone           = trim($_POST['phone'] ?? '');
    $password        = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    $secret_question = trim($_POST['secret_question'] ?? '');
    $secret_answer   = trim($_POST['secret_answer'] ?? '');
    $csrf_token      = $_POST['csrf_token'] ?? '';

    // Проверка CSRF
    if (!checkCsrfToken($csrf_token)) {
        setFlash('error', 'Неверный CSRF-токен. Обновите страницу и попробуйте снова.');
        redirect('register.php');
    }

    // Валидация
    $hasError = false;

    if (!validatePhone($phone)) {
        setFlash('error', 'Неверный формат телефона. Используйте +7-XXX-XXX-XX-XX.');
        $hasError = true;
    }

    if (!validatePassword($password)) {
        setFlash('error', 'Пароль должен быть 6–10 символов и содержать только английские буквы, цифры и допустимые символы.');
        $hasError = true;
    }

    if ($password !== $password_confirm) {
        setFlash('error', 'Пароль и подтверждение не совпадают.');
        $hasError = true;
    }

    if ($secret_question === '') {
        setFlash('error', 'Выберите секретный вопрос.');
        $hasError = true;
    }

    if ($secret_answer === '') {
        setFlash('error', 'Введите ответ на секретный вопрос.');
        $hasError = true;
    }

    if (!$hasError) {
        $db = getDB();

        // Проверка уникальности телефона
        $stmt = $db->prepare("SELECT id FROM users WHERE phone = :phone");
        $stmt->execute([':phone' => $phone]);
        if ($stmt->fetch()) {
            setFlash('error', 'Пользователь с таким номером уже зарегистрирован.');
            $hasError = true;
        } else {
            // Хэширование пароля и ответа
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $answerHash   = password_hash($secret_answer, PASSWORD_DEFAULT);

            $stmt = $db->prepare("
                INSERT INTO users (phone, password, secret_question, secret_answer, created_at)
                VALUES (:phone, :password, :secret_question, :secret_answer, :created_at)
            ");

            $stmt->execute([
                ':phone'           => $phone,
                ':password'        => $passwordHash,
                ':secret_question' => $secret_question,
                ':secret_answer'   => $answerHash,
                ':created_at'      => date('Y-m-d H:i:s'),
            ]);

            setFlash('success', 'Регистрация прошла успешно. Войдите в систему.');
            redirect('login.php');
        }
    }
}

$csrfToken = getCsrfToken();
$messages = getFlashMessages();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Регистрация</title>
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
    <h1>Регистрация</h1>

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

    <form method="post" action="register.php">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">

        <div>
            <label for="phone">Номер телефона (+7-XXX-XXX-XX-XX):</label>
            <input type="text" id="phone" name="phone" required placeholder="+7-900-123-45-67">
        </div>

        <div>
            <label for="password">Пароль (6–10 символов):</label>
            <input type="password" id="password" name="password" required>
        </div>

        <div>
            <label for="password_confirm">Подтверждение пароля:</label>
            <input type="password" id="password_confirm" name="password_confirm" required>
        </div>

        <div>
            <label for="secret_question">Секретный вопрос:</label>
            <select id="secret_question" name="secret_question" required>
                <option value="">-- выберите вопрос --</option>
                <option value="Ваш любимый школьный предмет?">Ваш любимый школьный предмет?</option>
                <option value="Девичья фамилия вашей матери?">Девичья фамилия вашей матери?</option>
                <option value="Название вашего первого питомца?">Название вашего первого питомца?</option>
            </select>
        </div>

        <div>
            <label for="secret_answer">Ответ на секретный вопрос:</label>
            <input type="text" id="secret_answer" name="secret_answer" required>
        </div>

        <button type="submit">Зарегистрироваться</button>
    </form>

    <div class="links">
        Уже есть аккаунт? <a href="login.php">Войти</a>
    </div>
</div>
</body>
</html>
