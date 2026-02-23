<?php

require dirname(__DIR__).'/vendor/autoload.php';

// Ensure the Symfony test environment is used even if the container sets APP_ENV=dev.
$_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = $_SERVER['APP_ENV'] ?? $_ENV['APP_ENV'] ?? 'test';
$_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = 'test';
$_SERVER['APP_DEBUG'] = $_ENV['APP_DEBUG'] = '1';
$_SERVER['KERNEL_CLASS'] = $_ENV['KERNEL_CLASS'] = 'App\\Kernel';
$_SERVER['DATABASE_URL'] = $_ENV['DATABASE_URL']
    = $_SERVER['DATABASE_URL'] ?? $_ENV['DATABASE_URL']
    ?? 'mysql://symfony:symfony@mysql:3306/fund_transfer_test?serverVersion=8.0&charset=utf8mb4';
$_SERVER['REDIS_URL'] = $_ENV['REDIS_URL']
    = $_SERVER['REDIS_URL'] ?? $_ENV['REDIS_URL']
    ?? 'redis://redis:6379';

// Don't load `.env` in tests (it commonly sets APP_ENV=dev and will break test container wiring).


