<?php
/** Configuración central. Los valores reales vienen del archivo .env */
return [
    'app_url' => $_ENV['APP_URL'] ?? 'http://localhost:8000',
    'db' => [
        'host' => $_ENV['DB_HOST'] ?? '127.0.0.1',
        'port' => $_ENV['DB_PORT'] ?? '3306',
        'name' => $_ENV['DB_NAME'] ?? '',
        'user' => $_ENV['DB_USER'] ?? '',
        'pass' => $_ENV['DB_PASS'] ?? '',
    ],
];
