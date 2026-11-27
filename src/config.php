<?php
/** Configuración central. Los valores reales vienen del archivo .env */
return [
    'app_url' => $_ENV['APP_URL'] ?? 'http://localhost:8000',
    'db' => [
        'host' => $_ENV['DB_HOST'] ?? '127.0.0.1',
        'port' => $_ENV['DB_PORT'] ?? '3307',
        'name' => $_ENV['DB_NAME'] ?? '',
        'user' => $_ENV['DB_USER'] ?? '',
        'pass' => $_ENV['DB_PASS'] ?? '',
    ],
    'uploads' => dirname(__DIR__) . '/storage/uploads',
    'max_bytes' => 5 * 1024 * 1024,
    'mail' => [
        'host' => $_ENV['MAIL_HOST'] ?? '',
        'port' => (int) ($_ENV['MAIL_PORT'] ?? 587),
        'username' => $_ENV['MAIL_USERNAME'] ?? '',
        'password' => $_ENV['MAIL_PASSWORD'] ?? '',
        'encryption' => strtolower($_ENV['MAIL_ENCRYPTION'] ?? 'tls'),
        'from_address' => $_ENV['MAIL_FROM_ADDRESS'] ?? '',
        'from_name' => $_ENV['MAIL_FROM_NAME'] ?? 'Plataforma de Tareas Liga',
        'bcc' => $_ENV['MAIL_BCC'] ?? '', // copia oculta de cada correo (opcional)
    ],
];
