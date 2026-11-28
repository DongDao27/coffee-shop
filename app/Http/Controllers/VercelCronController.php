<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

class VercelCronController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $secret = config('services.vercel.cron_secret');
        abort_unless(is_string($secret) && $secret !== '', 404);
        abort_unless(hash_equals($secret, $request->bearerToken() ?? ''), 401);

        $ran = Cache::lock('vercel-cron', 60)->get(function (): bool {
            $schedule = Artisan::call('schedule:run');
            $queue = Artisan::call('queue:work', [
                '--stop-when-empty' => true,
                '--max-jobs' => 3,
                '--max-time' => 20,
                '--timeout' => 10,
                '--sleep' => 0,
            ]);

            return $schedule === 0 && $queue === 0;
        });

        abort_if($ran === false, 503);

        return response()->noContent();
    }
}
