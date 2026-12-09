<?php

return [
    'host' => getenv('DB_HOST') ?: ($_ENV['DB_HOST'] ?? 'localhost'),
    'dbname' => getenv('DB_NAME') ?: ($_ENV['DB_NAME'] ?? 'pilkington_vistoria'),
    'user' => getenv('DB_USER') ?: ($_ENV['DB_USER'] ?? ''),
    'password' => getenv('DB_PASS') ?: ($_ENV['DB_PASS'] ?? ''),
    'charset' => getenv('DB_CHARSET') ?: ($_ENV['DB_CHARSET'] ?? 'utf8mb4')
];
