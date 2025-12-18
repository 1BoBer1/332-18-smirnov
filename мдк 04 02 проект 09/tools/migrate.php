<?php
require __DIR__ . '/../vendor/autoload.php';

use App\Database;

$pdo = Database::getConnection();

$schema = file_get_contents(__DIR__ . '/../config/schema.sql');
$pdo->exec($schema);

echo "Схема успешно применена.\n";
