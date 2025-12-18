<?php

function run_phpunit(): array
{
    // Запускаем PHPUnit в режиме TestDox, без цветов
    $cmd = 'vendor' . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'phpunit --testdox --colors=never';

    $descriptor = [
        1 => ['pipe', 'w'], // STDOUT
        2 => ['pipe', 'w'], // STDERR
    ];

    $process = proc_open($cmd, $descriptor, $pipes, dirname(__DIR__));

    if (!is_resource($process)) {
        return [
            'output'   => '',
            'errors'   => 'Не удалось запустить PHPUnit (proc_open)',
            'exitCode' => 1,
        ];
    }

    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);

    fclose($pipes[1]);
    fclose($pipes[2]);

    $code = proc_close($process);

    return [
        'output'   => $stdout,
        'errors'   => $stderr,
        'exitCode' => $code,
    ];
}



/**
 * Превращает ANSI-цветной вывод PHPUnit в HTML с цветами.
 */
function phpunit_output_to_html($text)
{
    // Убираем управляющие ANSI-коды
    $text = preg_replace('/\x1b\[[0-9;]*m/', '', $text);

    $lines = explode("\n", $text);
    $html  = "<div class='test-report'>";

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '') continue;

        // ✔ Успешный тест
        if (preg_match('/^✔\s+(.*)\s+\(([\d\.]+)\s*ms\)$/u', $line, $m)) {
            $html .= "<div class='test ok'>✔ {$m[1]} <span class='time'>({$m[2]} ms)</span></div>";
            continue;
        }

        // ✘ Провал
        if (preg_match('/^✘\s+(.*)$/u', $line, $m)) {
            $html .= "<div class='test fail'>✘ {$m[1]}</div>";
            continue;
        }

        // Строки заголовков
        if (preg_match('/^([A-Za-z].*Tests?)$/', $line)) {
            $html .= "<div class='suite'><b>{$line}</b></div>";
            continue;
        }
    }

    $html .= "</div>";
    return $html;
}
