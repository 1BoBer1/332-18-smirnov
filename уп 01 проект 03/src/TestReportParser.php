<?php

namespace App;

class TestReportParser
{
    public static function parse(string $output): array
    {
        // На всякий случай убираем ANSI-коды, если вдруг появятся
        $clean = preg_replace('/\x1b\[[0-9;]*m/', '', $output);

        $lines = preg_split('/\r\n|\n|\r/', $clean);

        $tests = [];
        $total = 0;
        $failed = 0;
        $totalMs = 0.0;

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            // ✔ / ✓ успешный тест, с возможным временем
            if (preg_match('/^[✔✓]\s+(.*?)\s*(?:[\[\(]([\d\.]+)\s*ms[\]\)])?$/u', $line, $m)) {
                $name = $m[1];
                $timeMs = isset($m[2]) ? (float)$m[2] : null;

                $tests[] = [
                    'name'   => $name,
                    'timeMs' => $timeMs,
                    'status' => 'passed',
                ];

                $total++;
                if ($timeMs !== null) {
                    $totalMs += $timeMs;
                }
                continue;
            }

            // ✘ упавший тест
            if (preg_match('/^✘\s+(.*)$/u', $line, $m)) {
                $name = $m[1];

                $tests[] = [
                    'name'   => $name,
                    'timeMs' => null,
                    'status' => 'failed',
                ];

                $total++;
                $failed++;
                continue;
            }
        }

        $passed = $total - $failed;
        $timeSec = $totalMs / 1000.0;

        return [
            'tests'  => $tests,
            'total'  => $total,
            'failed' => $failed,
            'passed' => $passed,
            'time'   => round($timeSec, 3), // в секундах
        ];
    }

    public static function toHtml(array $data): string
    {
        ob_start();
        ?>
        <div class="tests-card">
            <div class="tests-card-header">
                <span class="tests-title">Результаты тестов</span>
            </div>

            <?php if ($data['failed'] === 0 && $data['total'] > 0): ?>
                <div class="tests-banner success">
                    ✓ Тесты успешно выполнены!
                </div>
            <?php elseif ($data['total'] > 0): ?>
                <div class="tests-banner fail">
                    ✘ Есть проваленные тесты. Регистрация заблокирована.
                </div>
            <?php endif; ?>

            <div class="tests-summary">
                <div class="summary-box total">
                    <div class="summary-label">Всего тестов</div>
                    <div class="summary-value"><?= $data['total'] ?></div>
                </div>
                <div class="summary-box passed">
                    <div class="summary-label">Пройдено</div>
                    <div class="summary-value"><?= $data['passed'] ?></div>
                </div>
                <div class="summary-box failed">
                    <div class="summary-label">Провалено</div>
                    <div class="summary-value"><?= $data['failed'] ?></div>
                </div>
                <div class="summary-box time">
                    <div class="summary-label">Время</div>
                    <div class="summary-value"><?= $data['time'] ?> сек</div>
                </div>
            </div>

            <?php if (!empty($data['tests'])): ?>
                <div class="tests-list-header">
                    Все тесты
                </div>
                <div class="tests-list">
                    <?php foreach ($data['tests'] as $test): ?>
                        <div class="test-row <?= $test['status'] ?>">
                            <div class="test-name">
                                <?= htmlspecialchars($test['name']) ?>
                            </div>
                            <div class="test-status">
                                <?php if ($test['status'] === 'passed'): ?>
                                    <span class="badge badge-ok">✔ ПРОЙДЕН</span>
                                    <?php if ($test['timeMs'] !== null): ?>
                                        <span class="test-time"><?= $test['timeMs'] ?> ms</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="badge badge-fail">✘ ОШИБКА</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <style>
            .tests-card {
                background: #f6f5ff;
                border-radius: 16px;
                padding: 20px;
                margin-bottom: 24px;
                box-shadow: 0 8px 20px rgba(0,0,0,0.05);
            }
            .tests-card-header {
                margin-bottom: 10px;
            }
            .tests-title {
                font-size: 22px;
                font-weight: 600;
            }
            .tests-banner {
                padding: 10px 14px;
                border-radius: 10px;
                margin-bottom: 14px;
                font-weight: 500;
            }
            .tests-banner.success {
                background: #d8f8dd;
                color: #137233;
            }
            .tests-banner.fail {
                background: #ffe0e0;
                color: #b30000;
            }
            .tests-summary {
                display: flex;
                gap: 12px;
                margin-bottom: 18px;
                flex-wrap: wrap;
            }
            .summary-box {
                flex: 1 1 100px;
                padding: 10px 14px;
                border-radius: 10px;
                background: #ffffff;
                text-align: center;
            }
            .summary-box .summary-label {
                font-size: 12px;
                color: #666;
                margin-bottom: 4px;
            }
            .summary-box .summary-value {
                font-size: 20px;
                font-weight: 600;
            }
            .summary-box.total { background: #dde7ff; }
            .summary-box.passed { background: #d4ffd8; }
            .summary-box.failed { background: #ffd4d4; }
            .summary-box.time  { background: #fff2d1; }

            .tests-list-header {
                font-weight: 600;
                margin-bottom: 8px;
                margin-top: 8px;
            }

            .tests-list {
                border-radius: 10px;
                overflow: hidden;
                border: 1px solid #e0e0e0;
            }
            .test-row {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 8px 12px;
                background: #ffffff;
                border-bottom: 1px solid #eee;
                font-size: 14px;
            }
            .test-row.passed {
                border-left: 5px solid #1f8b3a;
                background: #f5fff7;
            }
            .test-row.failed {
                border-left: 5px solid #c51b1b;
                background: #fff5f5;
            }
            .test-status {
                display: flex;
                align-items: center;
                gap: 8px;
            }
            .badge {
                padding: 4px 8px;
                border-radius: 999px;
                font-size: 12px;
                font-weight: 600;
            }
            .badge-ok {
                background: #1f8b3a;
                color: #fff;
            }
            .badge-fail {
                background: #c51b1b;
                color: #fff;
            }
            .test-time {
                font-size: 12px;
                color: #666;
            }
        </style>
        <?php
        return ob_get_clean();
    }
}
