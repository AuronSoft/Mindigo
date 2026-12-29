<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class OperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_worker_raises_operational_alert(): void
    {
        Cache::put('ops.scheduler', time());
        Cache::put('ops.worker', time() - 300);
        $this->artisan('ops:check')->expectsOutputToContain('worker')->assertFailed();
        Cache::put('ops.worker', time());
        $this->artisan('ops:check')->assertSuccessful();
    }
}
