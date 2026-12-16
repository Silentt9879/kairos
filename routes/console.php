<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Bill reminder emails, every morning in the app's timezone (Asia/Kuala_Lumpur).
Schedule::command('bills:send-reminders')->dailyAt('08:00');

// Delete demo accounts older than a day (see User::prunable()).
Schedule::command('model:prune', ['--model' => [User::class]])->daily();
