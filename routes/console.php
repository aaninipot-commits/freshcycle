<?php

use Illuminate\Support\Facades\Schedule;

// Optional: run "php artisan schedule:work" (or a Windows Task Scheduler job) to create daily alerts and summaries.
Schedule::command('freshcycle:send-reports')->dailyAt('07:00');
