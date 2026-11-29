<?php
declare(strict_types=1);

return [
    // Supported drivers: 'sqlite' (zero-config default) or 'mysql'
    'driver' => getenv('DB_DRIVER') ?: 'sqlite',

    'sqlite' => [
        'path' => getenv('DB_SQLITE_PATH') ?: dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'gym_trainers.sqlite',
    ],

    'mysql' => [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => (int) (getenv('DB_PORT') ?: 3306),
        'database' => getenv('DB_NAME') ?: 'gym_trainer_management',
        'username' => getenv('DB_USER') ?: 'root',
        'password' => getenv('DB_PASS') ?: '',
        'charset' => 'utf8mb4',
    ],
];
