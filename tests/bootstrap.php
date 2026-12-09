<?php

declare(strict_types=1);

// Never load deployment caches into a test application, even with config:cache active.
foreach ([
    'APP_ENV' => 'testing',
    'APP_CONFIG_CACHE' => sys_get_temp_dir().'/school-suite-tests-no-config.php',
    'APP_ROUTES_CACHE' => sys_get_temp_dir().'/school-suite-tests-no-routes.php',
    'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => ':memory:',
    'DB_URL' => '',
] as $key => $value) {
    putenv($key.'='.$value);
    $_ENV[$key] = $_SERVER[$key] = $value;
}

require dirname(__DIR__).'/vendor/autoload.php';
