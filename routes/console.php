<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule daily automated deactivation for users with expired active_until dates
Schedule::command('app:deactivate-expired-users')->daily();

// Auto-purge soft-deleted athletes older than 7 days
Schedule::call(function () {
    $athletes = \App\Models\Athlete::onlyTrashed()
        ->where('deleted_at', '<=', now()->subDays(7))
        ->get();
    foreach ($athletes as $athlete) {
        if ($athlete->photo_path) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($athlete->photo_path);
        }
        $athlete->forceDelete();
    }
})->daily()->name('purge-trashed-athletes');
