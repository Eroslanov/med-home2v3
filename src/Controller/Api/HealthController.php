<?php

namespace App\Controller\Api;

use Doctrine\DBAL\Connection;
use Predis\Client as RedisClient;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/health')]
class HealthController extends AbstractController
{
    #[Route('/check', name: 'api_health_check', methods: ['GET'])]
    public function check(Connection $connection, RedisClient $redis): JsonResponse
    {
        $status = [
            'status' => 'healthy',
            'timestamp' => date('c'),
            'services' => [],
            'metrics' => [],
        ];

        try {
            // Check database
            $startTime = microtime(true);
            $connection->executeQuery('SELECT 1')->fetchOne();
            $dbTime = microtime(true) - $startTime;
            
            $status['services']['database'] = [
                'status' => 'healthy',
                'response_time' => round($dbTime * 1000, 2) . 'ms',
                'details' => [
                    'driver' => $connection->getDriver()->getName(),
                    'database' => $connection->getDatabase(),
                ],
            ];
        } catch (\Exception $e) {
            $status['services']['database'] = [
                'status' => 'unhealthy',
                'error' => $e->getMessage(),
            ];
            $status['status'] = 'degraded';
        }

        try {
            // Check Redis
            $startTime = microtime(true);
            $redis->ping();
            $redisTime = microtime(true) - $startTime;
            
            $status['services']['redis'] = [
                'status' => 'healthy',
                'response_time' => round($redisTime * 1000, 2) . 'ms',
                'details' => [
                    'used_memory' => $redis->info('memory')['used_memory_human'] ?? 'N/A',
                ],
            ];
        } catch (\Exception $e) {
            $status['services']['redis'] = [
                'status' => 'unhealthy',
                'error' => $e->getMessage(),
            ];
            $status['status'] = 'degraded';
        }

        // System metrics
        $status['metrics'] = [
            'memory_usage' => round(memory_get_usage(true) / 1024 / 1024, 2) . 'MB',
            'memory_peak' => round(memory_get_peak_usage(true) / 1024 / 1024, 2) . 'MB',
            'php_version' => PHP_VERSION,
            'symfony_version' => $this->getParameter('kernel.container_class'),
            'environment' => $this->getParameter('kernel.environment'),
            'uptime' => $this->getUptime(),
        ];

        $responseCode = $status['status'] === 'healthy' ? Response::HTTP_OK : Response::HTTP_SERVICE_UNAVAILABLE;
        
        return $this->json($status, $responseCode);
    }

    #[Route('/readiness', name: 'api_health_readiness', methods: ['GET'])]
    public function readiness(): JsonResponse
    {
        // Simple readiness check
        return $this->json([
            'status' => 'ready',
            'timestamp' => date('c'),
        ]);
    }

    #[Route('/liveness', name: 'api_health_liveness', methods: ['GET'])]
    public function liveness(): JsonResponse
    {
        // Simple liveness check
        return $this->json([
            'status' => 'alive',
            'timestamp' => date('c'),
        ]);
    }

    private function getUptime(): string
    {
        if (!file_exists('/proc/uptime')) {
            return 'N/A';
        }

        $uptime = file_get_contents('/proc/uptime');
        $uptime = explode(' ', $uptime)[0];
        
        $days = floor($uptime / 86400);
        $hours = floor(($uptime % 86400) / 3600);
        $minutes = floor(($uptime % 3600) / 60);
        $seconds = $uptime % 60;
        
        return sprintf('%d days, %02d:%02d:%02d', $days, $hours, $minutes, $seconds);
    }
}