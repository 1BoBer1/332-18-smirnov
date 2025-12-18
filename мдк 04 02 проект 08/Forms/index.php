<?php
require __DIR__ . '/backend/config.php';
requireAuth();

$db = getDB();
$stmt = $db->prepare("SELECT phone, created_at FROM users WHERE id = :id");
$stmt->execute([':id' => $_SESSION['user_id']]);
$user = $stmt->fetch();

$messages = getFlashMessages();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Портфолио — Смирнов Никита</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
<div class="container portfolio">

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

    <div class="portfolio-header">
        <h1>Смирнов Никита Александрович</h1>
        <p><strong>Дата рождения:</strong> 25.07.2007</p>
        <p><strong>Телефон:</strong> <?php echo htmlspecialchars($user['phone']); ?></p>
        <p><strong>Email:</strong> nsmirnov862@gmail.com</p>
        <p><strong>Дата регистрации на сайте:</strong> <?php echo htmlspecialchars($user['created_at']); ?></p>
        <br>
        <p>Разработчик игр и дизайнер интерфейсов. Имею опыт работы в игровой студии Aurora Enchers 
           (<strong>1 год</strong>), занимаюсь созданием уровней, механик, интерфейсов, тестированием игр и исправлением ошибок.</p>
    </div>

    <div class="portfolio-grid">

        <!-- ОПЫТ -->
        <div class="card">
            <h3>Опыт работы</h3>
            <p><strong>Aurora Enchers — Разработчик игр, дизайнер (1 год)</strong></p>
            <ul>
                <li>Разработка игр на Lua;</li>
                <li>Создание уровней, игровых элементов и интерфейсов;</li>
                <li>Тестирование проектов, исправление багов;</li>
                <li>Работа в команде, участие в релизе игр;</li>
                <li>Подготовка проектов к финальному выпуску.</li>
            </ul>
        </div>

        <!-- НАВЫКИ -->
        <div class="card">
            <h3>Навыки</h3>
            <ul>
                <li><strong>Языки:</strong> Lua, изучаю C++, Java, Kotlin;</li>
                <li>Разработка и тестирование игр на Lua;</li>
                <li>Работа с Figma (UI-дизайн, прототипирование);</li>
                <li>Опыт использования Jira;</li>
                <li>Создание веб-сайтов;</li>
                <li>Быстрое обучение, адаптивность, стремление к росту.</li>
            </ul>
        </div>

        <!-- ПРОЕКТЫ -->
        <div class="card">
            <h3>Проекты</h3>
            <ul>
                <li>Разработка игровой механики и интерфейса на Lua;</li>
                <li>Тестирование и подготовка игр к выпуску;</li>
                <li>Создание веб-сайтов;</li>
                <li>Незавершённая игра (проект на финальной стадии);</li>
            </ul>
            <h4>Игры, над которыми работал:</h4>
            <ul>
                <li>[UPD 🎂] Тортик Офф!</li>
                <li>[UPD 🚪] ЭПИЧЕСКИЙ ПОБЕГ ИЗ ТЮРЬМЫ ХХ! [OBBY]</li>
                <li>Ijul Часть 2</li>
                <li>[НОВЫЙ 🧨] Хаос выживания</li>
            </ul>
        </div>

        <!-- ЛИЧНЫЕ КАЧЕСТВА -->
        <div class="card">
            <h3>Личные качества</h3>
            <ul>
                <li>Большое желание развиваться в IT;</li>
                <li>Ответственность, умение работать в команде;</li>
                <li>Умение презентовать работы и принимать критику;</li>
                <li>Открытость новому, стремление совершенствоваться;</li>
                <li>Предпочтение удалённой работы и возможностям роста.</li>
            </ul>
        </div>

        <!-- ОБРАЗОВАНИЕ -->
        <div class="card">
            <h3>Образование</h3>
            <p><strong>Ижорский колледж</strong></p>
            <p>Специальность: Информационные системы и программирование</p>
            <p>Курс: 3</p>
        </div>

    </div>

    <!-- Logout -->
    <form method="post" action="logout.php">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(getCsrfToken()); ?>">
        <button type="submit" class="logout-btn">Выйти</button>
    </form>

</div>
</body>
</html>
