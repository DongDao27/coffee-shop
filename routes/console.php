<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::command('lab:heartbeat')->everyMinute()->withoutOverlapping();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('coffee:admin {email} {--revoke : Remove administrator access}', function () {
    $user = User::query()->where('email', trim($this->argument('email')))->first();

    if (! $user) {
        $this->error('No account matches that email address.');

        return 1;
    }

    if (! $this->option('revoke') && ! $user->hasVerifiedEmail()) {
        $this->error('Verify the account email before granting administrator access.');

        return 1;
    }

    $isAdmin = ! $this->option('revoke');
    $user->forceFill(['is_admin' => $isAdmin])->save();
    $this->info($isAdmin ? 'Administrator access granted.' : 'Administrator access removed.');

    return 0;
})->purpose('Manage catalog administrator access for an existing account');
