<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => $this->checkDatabase(),
            'redis' => $this->checkRedis(),
        ];

        $healthy = collect($checks)->every(fn (array $check) => $check['status'] === 'ok' || $check['status'] === 'skipped');

        return response()->json([
            'data' => [
                'status' => $healthy ? 'ok' : 'degraded',
                'checks' => $checks,
            ],
            'message' => $healthy ? 'Service is healthy.' : 'Service is degraded.',
        ], $healthy ? 200 : 503);
    }

    protected function checkDatabase(): array
    {
        try {
            DB::connection()->getPdo();

            return ['status' => 'ok'];
        } catch (\Throwable $e) {
            return ['status' => 'failed', 'message' => $e->getMessage()];
        }
    }

    protected function checkRedis(): array
    {
        if (! in_array(config('cache.default'), ['redis'], true)
            && config('queue.default') !== 'redis'
            && config('session.driver') !== 'redis') {
            return ['status' => 'skipped', 'message' => 'Redis not configured.'];
        }

        try {
            Redis::connection()->ping();

            return ['status' => 'ok'];
        } catch (\Throwable $e) {
            return ['status' => 'failed', 'message' => $e->getMessage()];
        }
    }
}
