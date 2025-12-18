<?php
// config/config.php

return [
    'db_dsn'      => 'sqlite:' . __DIR__ . '/../storage/database.sqlite',
    'db_user'     => null,
    'db_password' => null,
    'password_reset_lifetime' => 900,
];
