<?php
// public/test_results.php

// Путь к корню проекта
$projectRoot = dirname(__DIR__);

require $projectRoot . '/vendor/autoload.php';

use PHPUnit\TextUI\Command;

putenv('APP_ENV=testing');

function runPhpUnit(): array
{
    $outputBuffer = fopen('php://temp', 'w+');

    // Перехватываем вывод
    $originalStdout = fopen('php://stdout', 'w');
    $originalStderr = fopen('php://stderr', 'w');

    // PHPUnit 9: запускаем через Command
    $command = new Command();

    $resultCode = $command->run(
        [
            'phpunit',
            '--configuration',
            $projectRoot = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'phpunit.xml',
            '--colors=never', // убираем ANSI-коды для HTML
            '--testdox'
        ],
        false
    );

    // К сожалению, Command напрямую выводит в stdout,
    // поэтому проще использовать shell_exec для курсового проекта:
    return [
        'exitCode' => $resultCode,
        'output'   => 'Рекомендуется запускать тесты через CLI: vendor/bin/phpunit',
    ];
}

// Версия проще и надежнее для курсовой — через shell_exec, если доступно:
function runPhpUnitShell(): array
{
    $projectRoot = dirname(__DIR__);
    $cmd = 'cd "' . $projectRoot . '" && vendor\\bin\\phpunit --configuration phpunit.xml --testdox --colors=never';

    $output = [];
    $exitCode = 0;

    exec($cmd . ' 2>&1', $output, $exitCode);

    return [
        'exitCode' => $exitCode,
        'output'   => implode("\n", $output),
    ];
}

$results = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $results = runPhpUnitShell();
}

?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Результаты тестов</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .test-container {
            max-width: 960px;
            margin: 40px auto;
            font-family: Arial, sans-serif;
        }
        .test-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .test-summary {
            margin-top: 20px;
            padding: 15px;
            border-radius: 4px;
        }
        .test-summary.success {
            background-color: #e0f7e9;
            color: #155724;
        }
        .test-summary.fail {
            background-color: #f8d7da;
            color: #721c24;
        }
        .test-output {
            margin-top: 20px;
            background: #1e1e1e;
            color: #f8f8f2;
            padding: 15px;
            border-radius: 4px;
            white-space: pre-wrap;
            font-family: Consolas, monospace;
            max-height: 500px;
            overflow-y: auto;
        }
        .test-info {
            margin-top: 10px;
            font-size: 0.9em;
            color: #555;
        }
        button {
            padding: 10px 20px;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            background: #007bff;
            color: #fff;
            font-size: 14px;
        }
        button:hover {
            background: #0056b3;
        }
    </style>
</head>
<body>
<div class="test-container">
    <div class="test-header">
        <h1>Тесты проекта</h1>
        <form method="post">
            <button type="submit">Запустить тесты</button>
        </form>
    </div>

    <p class="test-info">
        На этой странице запускаются PHPUnit-тесты (юнит и интеграционные).<br>
        Каждый тест изолирован: перед запуском тестов тестовая БД очищается и пересоздаётся схема.
    </p>

    <?php if ($results !== null): ?>
        <?php
        $success = $results['exitCode'] === 0;
        ?>
        <div class="test-summary <?= $success ? 'success' : 'fail' ?>">
            <strong>
                <?= $success ? 'Все тесты пройдены успешно.' : 'Некоторые тесты упали.' ?>
            </strong><br>
            Код выхода PHPUnit: <?= (int)$results['exitCode'] ?>
        </div>

        <div class="test-output">
            <?= htmlspecialchars($results['output'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
        </div>

        <div class="test-info">
            <strong>Информация по каждому тесту:</strong> формат TestDox показывает имена тестов в виде человеко-читаемых фраз.<br>
            Ограничение по времени: каждый тест должен выполняться не более 1 секунды (см. настройку <code>defaultTimeLimit</code> в <code>phpunit.xml</code>).<br>
            Медленные тесты помечаются и могут быть оптимизированы или исключены.
        </div>
    <?php else: ?>
        <div class="test-info">
            Нажмите кнопку «Запустить тесты», чтобы увидеть подробный отчёт о выполнении.
        </div>
    <?php endif; ?>
</div>
</body>
</html>
