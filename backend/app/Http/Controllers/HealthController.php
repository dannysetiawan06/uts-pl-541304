<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => ['status' => 'ok'],
            'cache' => ['status' => 'ok'],
        ];
        $failed = [];

        try {
            DB::connection()->getPdo();
            DB::select('SELECT 1');
        } catch (Throwable $e) {
            $checks['database'] = [
                'status' => 'error',
                'detail' => 'Database connection failed',
            ];
            $failed[] = 'database';

            Log::error('health_check_database_failed', [
                'actor' => 'system_healthcheck',
                'action' => 'check_database_connectivity',
                'reason' => $e->getMessage(),
                'component' => 'database',
            ]);
        }

        try {
            $probeKey = 'health_check_probe';
            Cache::put($probeKey, 'ok', 10);
            $val = Cache::get($probeKey);
            if ($val !== 'ok') {
                throw new \RuntimeException('Cache readback mismatch');
            }
        } catch (Throwable $e) {
            $checks['cache'] = [
                'status' => 'error',
                'detail' => 'Cache store unreachable',
            ];
            $failed[] = 'cache';

            Log::error('health_check_cache_failed', [
                'actor' => 'system_healthcheck',
                'action' => 'check_cache_connectivity',
                'reason' => $e->getMessage(),
                'component' => 'cache',
            ]);
        }

        $isHealthy = count($failed) === 0;

        return response()->json([
            'status' => $isHealthy ? 'healthy' : 'unhealthy',
            'service' => 'uts-pl-541304-backend',
            'timestamp' => now()->toIso8601String(),
            'checks' => $checks,
            'failed_components' => $failed,
        ], $isHealthy ? 200 : 503);
    }
}
