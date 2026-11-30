<?php
$container->set('config_bd', function () {
    // Lee la contraseña desde Docker secret (DB_PASSWORD_FILE) si existe; respaldo en .env
    $passFile = $_ENV['DB_PASSWORD_FILE'] ?? (getenv('DB_PASSWORD_FILE') ?: '');
    $password = ($passFile !== '' && is_readable($passFile))
        ? trim((string) file_get_contents($passFile))
        : (string) ($_ENV['DB_PASSW'] ?? '');

    return (object) [
        'host' => $_ENV['DB_HOST'],
        'username' => $_ENV['DB_USER'],
        'password' => $password,
        'database' => $_ENV['DB_NAME'],
        'charset' => 'utf8mb4'
    ];
});

