<?php

// Isolate the test process from the local website and its cached configuration.
$environment = [
    'APP_ENV' => 'testing',
    'APP_CONFIG_CACHE' => __DIR__.'/../bootstrap/cache/config-testing-disabled.php',
    'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => ':memory:',
    'DB_URL' => '',
];

foreach ($environment as $key => $value) {
    putenv($key.'='.$value);
    $_ENV[$key] = $_SERVER[$key] = $value;
}

if (is_file($environment['APP_CONFIG_CACHE'])) {
    throw new RuntimeException('La configuración de pruebas no puede usar una caché existente.');
}

require __DIR__.'/../vendor/autoload.php';
