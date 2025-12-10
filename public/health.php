<?php

require dirname(__DIR__).'/vendor/autoload.php';

use App\Kernel;

$kernel = new Kernel($_SERVER['APP_ENV'] ?? 'prod', (bool) ($_SERVER['APP_DEBUG'] ?? false));
$kernel->boot();

$container = $kernel->getContainer();

// Quick health check
try {
    // Check database
    $connection = $container->get('doctrine.dbal.default_connection');
    $connection->executeQuery('SELECT 1')->fetchOne();
    
    // Check Redis if available
    if ($container->has('snc_redis.default')) {
        $redis = $container->get('snc_redis.default');
        $redis->ping();
    }
    
    http_response_code(200);
    echo 'OK';
} catch (Exception $e) {
    http_response_code(503);
    echo 'SERVICE UNAVAILABLE';
}