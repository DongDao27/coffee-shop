<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class VercelCronTest extends TestCase
{
    public function test_cron_requires_a_secret_and_processes_a_bounded_batch(): void
    {
        Artisan::shouldReceive('call')->once()->with('schedule:run')->andReturn(0);
        Artisan::shouldReceive('call')->once()->with('queue:work', [
            '--stop-when-empty' => true,
            '--max-jobs' => 3,
            '--max-time' => 20,
            '--timeout' => 10,
            '--sleep' => 0,
        ])->andReturn(0);

        $this->get('/internal/vercel-cron')->assertNotFound();
        config(['services.vercel.cron_secret' => 'test-secret']);
        $this->withToken('incorrect')->get('/internal/vercel-cron')->assertUnauthorized();
        $this->withToken('test-secret')->get('/internal/vercel-cron')->assertNoContent();
    }
}
