<?php

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

if (file_exists(dirname(__DIR__).'/config/bootstrap.php')) {
    require dirname(__DIR__).'/config/bootstrap.php';
} elseif (method_exists(Dotenv::class, 'bootEnv')) {
    (new Dotenv())->bootEnv(dirname(__DIR__).'/.env');
}

if ($_SERVER['APP_DEBUG']) {
    umask(0000);
}

// Clear cache for tests
$cacheDir = __DIR__.'/../var/cache/test';
if (is_dir($cacheDir)) {
    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($cacheDir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );

    foreach ($files as $fileinfo) {
        $todo = ($fileinfo->isDir() ? 'rmdir' : 'unlink');
        $todo($fileinfo->getRealPath());
    }

    rmdir($cacheDir);
}

// Ensure test database exists and is clean
if (isset($_SERVER['DATABASE_URL']) && $_SERVER['APP_ENV'] === 'test') {
    $dbName = parse_url($_SERVER['DATABASE_URL'], PHP_URL_PATH);
    $dbName = ltrim($dbName, '/');
    
    $conn = new PDO(
        str_replace($dbName, '', $_SERVER['DATABASE_URL']),
        parse_url($_SERVER['DATABASE_URL'], PHP_URL_USER),
        parse_url($_SERVER['DATABASE_URL'], PHP_URL_PASS)
    );
    
    $conn->exec("DROP DATABASE IF EXISTS `$dbName`");
    $conn->exec("CREATE DATABASE `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
}