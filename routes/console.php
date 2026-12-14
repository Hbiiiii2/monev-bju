<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;
use Laravel\Telescope\TelescopeApplicationServiceProvider;

if (class_exists(TelescopeApplicationServiceProvider::class)) {
    // Keep the Telescope table from ballooning: retain only the last 48 hours.
    Schedule::command('telescope:prune', ['--hours' => 48])->daily();
}

// Drop failed queue jobs older than a week.
Schedule::command('queue:prune-failed', ['--hours' => 168])->daily();

// Clear expired password reset tokens daily.
Schedule::command('auth:clear-resets')->daily();
