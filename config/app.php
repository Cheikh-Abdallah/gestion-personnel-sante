<?php
declare(strict_types=1);

return [
    'name'     => $_ENV['APP_NAME']     ?? 'GESTION RH SANTE',
    'env'      => $_ENV['APP_ENV']      ?? 'production',
    'debug'    => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOL),
    'url'      => rtrim($_ENV['APP_URL'] ?? 'http://localhost', '/'),
    'timezone' => $_ENV['APP_TIMEZONE'] ?? 'Africa/Dakar',
    'locale'   => $_ENV['APP_LOCALE']   ?? 'fr',
    'version'  => $_ENV['APP_VERSION']  ?? '1.0.0',

    'session'  => [
        'name'     => $_ENV['SESSION_NAME']     ?? 'GRHSESSID',
        'lifetime' => (int) ($_ENV['SESSION_LIFETIME'] ?? 1800),
        'secure'   => filter_var($_ENV['SESSION_SECURE'] ?? false, FILTER_VALIDATE_BOOL),
        'samesite' => $_ENV['SESSION_SAMESITE'] ?? 'Strict',
    ],

    'upload'   => [
        'max_size' => (int) ($_ENV['UPLOAD_MAX_SIZE'] ?? 5242880),
        'allowed'  => array_map('trim', explode(',', $_ENV['UPLOAD_ALLOWED'] ?? 'pdf,jpg,jpeg,png')),
    ],
];