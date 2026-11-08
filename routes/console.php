<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('freshcycle:send-reports')->dailyAt('07:00');
